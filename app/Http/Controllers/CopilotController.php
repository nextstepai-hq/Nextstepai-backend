<?php

namespace App\Http\Controllers;

use App\Exceptions\AIServiceUnavailableException;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\Copilot\CopilotService;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * NextStep AI Career Copilot endpoints. Every query is scoped to the user from
 * the auth guard; conversation ids from the client are only ever looked up
 * together with that user id, so another user's conversation is a 404.
 */
class CopilotController extends Controller
{
    public function __construct(protected CopilotService $copilot)
    {
    }

    /** GET /api/ai/summary – facts for the personalised welcome screen. */
    public function summary(Request $request): JsonResponse
    {
        return response()->json([
            'configured' => $this->copilot->isConfigured(),
            'learner' => $this->copilot->welcomeSummary($request->user()),
        ]);
    }

    /** GET /api/ai/conversations */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $page = ChatConversation::where('user_id', $this->userId($request))
            ->orderBy('last_message_at', 'desc')
            ->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => collect($page->items())->map(fn ($conversation) => $this->conversationPayload($conversation))->values(),
            'total' => $page->total(),
            'page' => $page->currentPage(),
            'pages' => $page->lastPage(),
        ]);
    }

    /** GET /api/ai/conversations/{id} */
    public function show(Request $request, string $id): JsonResponse
    {
        $conversation = $this->ownedConversation($request, $id);
        if (!$conversation) {
            return response()->json(['message' => 'Conversation not found'], 404);
        }

        $messages = ChatMessage::where('conversation_id', (string) $conversation->_id)
            ->where('user_id', $this->userId($request))
            ->orderBy('created_at', 'desc')
            ->limit(200)
            ->get()
            ->reverse()
            ->values();

        return response()->json([
            'conversation' => $this->conversationPayload($conversation),
            'messages' => $messages->map(fn ($message) => $this->messagePayload($message)),
        ]);
    }

    /** DELETE /api/ai/conversations/{id} */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $conversation = $this->ownedConversation($request, $id);
        if (!$conversation) {
            return response()->json(['message' => 'Conversation not found'], 404);
        }

        ChatMessage::where('conversation_id', (string) $conversation->_id)
            ->where('user_id', $this->userId($request))
            ->delete();
        $conversation->delete();

        return response()->json(['message' => 'Conversation deleted']);
    }

    /** POST /api/ai/chat – complete reply as JSON. */
    public function chat(Request $request): JsonResponse
    {
        [$message, $conversation, $error] = $this->prepare($request);
        if ($error) {
            return $error;
        }

        $lock = $this->lock($request);
        if (!$lock) {
            return $this->busy();
        }

        try {
            $result = $this->copilot->reply($request->user(), $conversation, $message);

            return response()->json($this->resultPayload($result));
        } catch (AIServiceUnavailableException $e) {
            return $this->aiError($e);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'The copilot could not answer right now. Please try again.', 'retryable' => true], 500);
        } finally {
            $lock->release();
        }
    }

    /**
     * POST /api/ai/chat/stream – the same request, answered as server-sent
     * events: "status" (real backend stage), "delta" (text as Gemini produces
     * it), then "done" with the saved messages or "error".
     */
    public function stream(Request $request): JsonResponse|StreamedResponse
    {
        [$message, $conversation, $error] = $this->prepare($request);
        if ($error) {
            return $error;
        }

        $lock = $this->lock($request);
        if (!$lock) {
            return $this->busy();
        }

        $user = $request->user();

        return response()->stream(function () use ($lock, $user, $conversation, $message) {
            // Finish and save the reply even if the browser disconnects mid-stream,
            // so the conversation is complete when the learner reopens it.
            ignore_user_abort(true);
            @set_time_limit(150);
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            $send = function (string $event, array $data): void {
                if (connection_aborted()) {
                    return;
                }
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                flush();
            };

            try {
                $result = $this->copilot->reply(
                    $user,
                    $conversation,
                    $message,
                    fn (string $delta) => $send('delta', ['text' => $delta]),
                    fn (string $stage) => $send('status', ['stage' => $stage]),
                );
                $send('done', $this->resultPayload($result));
            } catch (AIServiceUnavailableException $e) {
                $send('error', $this->aiErrorBody($e));
            } catch (Throwable $e) {
                report($e);
                $send('error', ['message' => 'The copilot could not answer right now. Please try again.', 'retryable' => true]);
            } finally {
                $lock->release();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /** @return array{0: ?string, 1: ?ChatConversation, 2: ?JsonResponse} */
    protected function prepare(Request $request): array
    {
        $validated = $request->validate([
            'message' => 'required|string|max:' . CopilotService::MAX_MESSAGE_CHARS,
            'conversation_id' => 'nullable|string|max:64',
        ]);

        $message = trim(str_replace("\0", '', $validated['message']));
        if ($message === '') {
            return [null, null, response()->json([
                'message' => 'Please type a message.',
                'errors' => ['message' => ['Please type a message.']],
            ], 422)];
        }

        if (!$this->copilot->isConfigured()) {
            return [null, null, response()->json([
                'message' => 'The Career Copilot is not configured on the server yet.',
                'code' => 'ai_not_configured',
                'retryable' => false,
            ], 503)];
        }

        $conversation = null;
        if (!empty($validated['conversation_id'])) {
            $conversation = $this->ownedConversation($request, $validated['conversation_id']);
            if (!$conversation) {
                return [null, null, response()->json(['message' => 'Conversation not found'], 404)];
            }
        }

        return [$message, $conversation, null];
    }

    /** One reply at a time per learner: stops double submits and parallel spam. */
    protected function lock(Request $request): ?Lock
    {
        $lock = Cache::store(config('services.copilot.cache_store', 'file'))
            ->lock('copilot:reply:' . $this->userId($request), 150);

        return $lock->get() ? $lock : null;
    }

    protected function busy(): JsonResponse
    {
        return response()->json([
            'message' => 'The copilot is still answering your previous message.',
            'code' => 'reply_in_progress',
            'retryable' => true,
        ], 409);
    }

    protected function aiError(AIServiceUnavailableException $e): JsonResponse
    {
        $status = $e->getCode() === 429 ? 429 : 503;

        return response()->json($this->aiErrorBody($e), $status);
    }

    protected function aiErrorBody(AIServiceUnavailableException $e): array
    {
        Log::warning('Career Copilot reply failed', ['reason' => $e->getMessage()]);

        return match (true) {
            $e->getCode() === 429 => ['message' => 'The AI service is busy right now. Please wait a moment and try again.', 'code' => 'ai_rate_limited', 'retryable' => true],
            str_contains($e->getMessage(), 'not configured') => ['message' => 'The Career Copilot is not configured on the server yet.', 'code' => 'ai_not_configured', 'retryable' => false],
            str_contains($e->getMessage(), 'declined') => ['message' => 'The AI could not answer that message. Try rephrasing it.', 'code' => 'ai_declined', 'retryable' => true],
            default => ['message' => 'The AI service is unavailable right now. Please try again.', 'code' => 'ai_unavailable', 'retryable' => true],
        };
    }

    protected function ownedConversation(Request $request, string $id): ?ChatConversation
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
            return null;
        }

        return ChatConversation::where('_id', $id)
            ->where('user_id', $this->userId($request))
            ->first();
    }

    protected function userId(Request $request): string
    {
        return (string) $request->user()->_id;
    }

    protected function resultPayload(array $result): array
    {
        return [
            'conversation' => $this->conversationPayload($result['conversation']),
            'user_message' => $this->messagePayload($result['user_message']),
            'message' => $this->messagePayload($result['message']),
        ];
    }

    protected function conversationPayload(ChatConversation $conversation): array
    {
        return [
            'id' => (string) $conversation->_id,
            'title' => $conversation->title,
            'message_count' => (int) ($conversation->message_count ?? 0),
            'last_message_at' => optional($conversation->last_message_at)->toIso8601String(),
            'created_at' => optional($conversation->created_at)->toIso8601String(),
        ];
    }

    protected function messagePayload(ChatMessage $message): array
    {
        return [
            'id' => (string) $message->_id,
            'role' => $message->role,
            'content' => $message->content,
            'created_at' => optional($message->created_at)->toIso8601String(),
        ];
    }
}
