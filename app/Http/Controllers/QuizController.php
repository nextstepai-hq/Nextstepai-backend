<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\Progress;
use App\Models\Roadmap;
use App\Models\UserStats;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\GeminiService;
use App\Services\PracticeTaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class QuizController extends Controller
{
    protected GeminiService $geminiService;

    public function __construct(GeminiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    public function adminIndex(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Quiz::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('video_title', 'like', "%{$search}%")
                    ->orWhere('skill_name', 'like', "%{$search}%");
            });
        }
        $quizzes = $query->orderBy('video_title')->paginate($validated['per_page'] ?? 20);

        return response()->json([
            'data' => $quizzes->items(),
            'total' => $quizzes->total(),
            'page' => $quizzes->currentPage(),
            'pages' => $quizzes->lastPage(),
        ]);
    }

    public function adminAttempts(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'passed' => 'nullable|in:all,true,false',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);
        $query = QuizAttempt::query();
        if (($validated['passed'] ?? 'all') !== 'all') {
            $query->where('passed', $validated['passed'] === 'true');
        }
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $userIds = User::where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })->pluck('_id')->map(fn ($id) => (string) $id)->all();
            $quizIds = Quiz::where(function ($builder) use ($search) {
                $builder->where('video_title', 'like', "%{$search}%")
                    ->orWhere('skill_name', 'like', "%{$search}%");
            })->pluck('_id')->map(fn ($id) => (string) $id)->all();
            $query->where(function ($builder) use ($userIds, $quizIds) {
                if ($userIds) {
                    $builder->whereIn('user_id', $userIds);
                }
                if ($quizIds) {
                    $method = $userIds ? 'orWhereIn' : 'whereIn';
                    $builder->{$method}('quiz_id', $quizIds);
                }
                if (!$userIds && !$quizIds) {
                    $builder->where('_id', '__no_matching_record__');
                }
            });
        }
        $attempts = $query->orderBy('completed_at', 'desc')->paginate($validated['per_page'] ?? 20);
        $userIds = collect($attempts->items())->pluck('user_id')->unique()->values()->all();
        $quizIds = collect($attempts->items())->pluck('quiz_id')->unique()->values()->all();
        $users = User::whereIn('_id', $userIds)->get(['_id', 'name', 'email'])->keyBy(fn ($user) => (string) $user->_id);
        $quizzes = Quiz::whereIn('_id', $quizIds)->get(['_id', 'video_title', 'skill_name'])->keyBy(fn ($quiz) => (string) $quiz->_id);
        $data = collect($attempts->items())->map(function ($attempt) use ($users, $quizzes) {
            $user = $users->get((string) $attempt->user_id);
            $quiz = $quizzes->get((string) $attempt->quiz_id);
            return [
                'id' => (string) $attempt->_id,
                'user_name' => $user?->name ?? 'Deleted user',
                'user_email' => $user?->email,
                'quiz_title' => $quiz?->video_title ?? 'Quiz unavailable',
                'skill_name' => $quiz?->skill_name,
                'score' => $attempt->score,
                'total' => $attempt->total,
                'percentage' => $attempt->percentage,
                'passed' => $attempt->passed,
                'completed_at' => $attempt->completed_at,
            ];
        });
        return response()->json([
            'data' => $data,
            'total' => $attempts->total(),
            'page' => $attempts->currentPage(),
            'pages' => $attempts->lastPage(),
        ]);
    }

    public function adminStore(Request $request)
    {
        $validated = $this->validateQuiz($request, true);
        if (Quiz::where('video_id', $validated['video_id'])->exists()) {
            return response()->json(['message' => 'A quiz already exists for this video.'], 422);
        }

        $this->validateCorrectAnswers($validated['questions']);
        $quiz = Quiz::create($validated);
        AdminAuditLogger::record($request, 'quiz.created', 'quiz', (string) $quiz->_id);

        return response()->json(['data' => $quiz], 201);
    }

    public function adminUpdate(Request $request, string $id)
    {
        $quiz = Quiz::find($id);
        if (!$quiz) {
            return response()->json(['message' => 'Quiz not found'], 404);
        }

        $validated = $this->validateQuiz($request, false);
        if (isset($validated['questions'])) {
            $this->validateCorrectAnswers($validated['questions']);
        }
        if (isset($validated['video_id']) && $validated['video_id'] !== $quiz->video_id
            && Quiz::where('video_id', $validated['video_id'])->exists()) {
            return response()->json(['message' => 'A quiz already exists for this video.'], 422);
        }

        $quiz->update($validated);
        AdminAuditLogger::record($request, 'quiz.updated', 'quiz', (string) $quiz->_id, [
            'questions_changed' => isset($validated['questions']),
        ]);

        return response()->json(['data' => $quiz]);
    }

    private function validateQuiz(Request $request, bool $creating): array
    {
        $presence = $creating ? 'required' : 'sometimes|required';

        return $request->validate([
            'video_id' => "{$presence}|string|max:255",
            'video_title' => "{$presence}|string|max:255",
            'skill_name' => "{$presence}|string|max:255",
            'questions' => "{$presence}|array|min:1|max:50",
            'questions.*.question' => 'required|string|max:2000',
            'questions.*.options' => 'required|array|min:2|max:10',
            'questions.*.options.*' => 'required|string|max:1000',
            'questions.*.correct_answer' => 'required|string|max:1000',
            'questions.*.explanation' => 'nullable|string|max:3000',
        ]);
    }

    private function validateCorrectAnswers(array $questions): void
    {
        foreach ($questions as $index => $question) {
            if (!in_array($question['correct_answer'], $question['options'], true)) {
                abort(response()->json([
                    'message' => 'Each correct answer must match one of its options.',
                    'errors' => ["questions.{$index}.correct_answer" => ['Choose one of the listed options.']],
                ], 422));
            }
        }
    }

    /**
     * GET /api/quiz
     * Fetch or generate quiz for a video
     */
    public function getQuiz(Request $request)
    {
        try {
            $request->validate([
                'video_id'    => 'required|string',
                'video_title' => 'required|string',
                'skill_name'  => 'required|string',
            ]);

            $videoId    = $request->query('video_id');
            $videoTitle = $request->query('video_title');
            $skillName  = $request->query('skill_name');

            $quiz = Quiz::where('video_id', $videoId)->first();

            if (!$quiz) {
                $questions = $this->geminiService->generateQuiz($videoTitle, $skillName);
                
                if (empty($questions)) {
                    return response()->json(['message' => 'AI failed to generate quiz. Please try again.'], 500);
                }

                $quiz = Quiz::create([
                    'video_id'    => $videoId,
                    'video_title' => $videoTitle,
                    'skill_name'  => $skillName,
                    'questions'   => $questions
                ]);
            }

            // Remove correct answers before sending to frontend. Stored
            // questions can be malformed (missing keys) or use native BSON
            // shapes, so normalize before reading them.
            $storedQuestions = $this->modelArrayAttribute($quiz, 'questions');
            $safeQuestions = array_map(function ($q) {
                $question = $this->normaliseToArray($q);
                unset($question['correct_answer']);
                unset($question['explanation']);
                return $question;
            }, $storedQuestions);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $quiz->_id,
                    'questions' => $safeQuestions
                ]
            ]);

        } catch (\Throwable $e) {
            Log::error('Quiz Controler error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Failed to fetch quiz'], 500);
        }
    }

    /**
     * POST /api/quiz/submit
     */
    public function submitQuiz(Request $request)
    {
        try {
            $request->validate([
                'quiz_id'     => 'required|string',
                'answers'     => 'required|array|max:50', // index => answer string
                'answers.*'   => 'nullable|string|max:1000',
                'progress_id' => 'nullable|string',
                'roadmap_id'  => 'nullable|string',
                'node_id'     => 'required'
            ]);

            $quizId     = $request->input('quiz_id');
            $progressId = $request->input('progress_id');
            $roadmapId  = $request->input('roadmap_id');
            $nodeId     = $request->input('node_id');

            if (is_array($nodeId) || is_object($nodeId)) {
                return response()->json(['message' => 'The node id is invalid.'], 422);
            }

            $answersInput = $request->input('answers');
            $answers = [];
            foreach ((array) $answersInput as $index => $answer) {
                $answers[$index] = $answer === null ? '' : (string) $answer;
            }

            $quiz = Quiz::find($quizId);
            if (!$quiz) {
                return response()->json(['message' => 'Quiz not found'], 404);
            }

            $userId = (string) $request->user()->_id;
            $progress = null;

            if ($progressId) {
                $progress = Progress::where('_id', $progressId)
                    ->where('user_id', $userId)
                    ->first();
                if (!$progress) {
                    return response()->json(['message' => 'Progress record not found'], 404);
                }
            } elseif ($roadmapId) {
                // Frontend may open a quiz before the user pressed Unlock/Start.
                // Resolve (or create) the roadmap progress server-side instead of
                // rejecting an otherwise complete quiz submission.
                $progress = Progress::where('user_id', $userId)
                    ->where('roadmap_id', $roadmapId)
                    ->first();

                if (!$progress) {
                    $roadmap = Roadmap::where('_id', $roadmapId)
                        ->where('user_id', $userId)
                        ->first();
                    if (!$roadmap) {
                        return response()->json(['message' => 'Roadmap not found'], 404);
                    }

                    $progress = Progress::create([
                        'user_id'         => $userId,
                        'roadmap_id'      => $roadmapId,
                        'completed_nodes' => [],
                        'videos_watched'  => [],
                        'passed_quizzes'  => [],
                        'node_activity'   => [],
                        'practice_tasks'  => app(PracticeTaskService::class)->buildTasksFromRoadmap($roadmap),
                        'status'          => 'in_progress',
                        'started_at'      => now(),
                    ]);
                }
            } else {
                return response()->json([
                    'message' => 'Start the roadmap before submitting the quiz.',
                    'errors' => ['progress_id' => ['Start the roadmap before submitting the quiz.']],
                ], 422);
            }

            // Stored/generated questions are not guaranteed to be complete:
            // some records omit `explanation` (or other keys) and legacy
            // Mongo documents may use native BSON shapes. Normalize and use
            // defaults instead of direct key access, which previously turned
            // a missing key into a 500 on submit.
            $questions = $this->modelArrayAttribute($quiz, 'questions');

            $results = [];
            $score   = 0;
            $total   = count($questions);
            if ($total === 0) {
                return response()->json(['message' => 'This quiz has no questions.'], 422);
            }

            foreach ($questions as $index => $rawQuestion) {
                $q = $this->normaliseToArray($rawQuestion);
                $userAnswer = $answers[$index] ?? '';
                $correctAnswer = (string) ($q['correct_answer'] ?? '');
                $isCorrect  = ($userAnswer === $correctAnswer);

                if ($isCorrect) $score++;

                $results[] = [
                    'question'       => (string) ($q['question'] ?? ''),
                    'user_answer'    => $userAnswer,
                    'correct_answer' => $correctAnswer,
                    'explanation'    => (string) ($q['explanation'] ?? ''),
                    'is_correct'     => $isCorrect
                ];
            }

            $percentage = ($score / $total) * 100;
            $passed     = ($percentage >= 70);
            QuizAttempt::create([
                'quiz_id' => (string) $quiz->_id,
                'user_id' => (string) $request->user()->_id,
                'progress_id' => (string) $progress->_id,
                'node_id' => (string) $nodeId,
                'score' => $score,
                'total' => $total,
                'percentage' => $percentage,
                'passed' => $passed,
                'results' => $results,
                'completed_at' => now(),
            ]);

            $xpAwarded = 0;
            if ($passed) {
                $passedQuizzes = array_map(
                    fn ($value) => (string) $value,
                    $this->modelArrayAttribute($progress, 'passed_quizzes')
                );
                if (!in_array((string) $quiz->video_id, $passedQuizzes, true)) {
                    $passedQuizzes[] = (string) $quiz->video_id;
                    $progress->passed_quizzes = $passedQuizzes;
                    $progress->save();

                    // Award XP for passing quiz
                    $stats = UserStats::forUser((string) $request->user()->_id);
                    $stats->addXp(30);
                    $xpAwarded = 30;
                }
            }

            return response()->json([
                'success'    => true,
                'data' => [
                    'score'      => $score,
                    'total'      => $total,
                    'percentage' => $percentage,
                    'passed'     => $passed,
                    'results'    => $results,
                    'xp_awarded' => $xpAwarded,
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => 'Validation error', 'errors' => $e->errors()], 422);
        } catch (\Throwable $e) {
            Log::error('Quiz Submission error: ' . $e->getMessage(), [
                'exception' => $e,
                'quiz_id' => $request->input('quiz_id'),
                'progress_id' => $request->input('progress_id'),
                'node_id' => $request->input('node_id'),
                'user_id' => $request->user() ? (string) $request->user()->_id : null,
            ]);
            return response()->json(['message' => 'Failed to submit quiz'], 500);
        }
    }

    /**
     * Read an array-like model attribute from its raw stored value when
     * possible, bypassing casts that expect JSON strings. This keeps quiz
     * submission working for legacy/native BSON array documents.
     */
    private function modelArrayAttribute($model, string $key): array
    {
        $attributes = $model->getAttributes();
        if (array_key_exists($key, $attributes)) {
            return $this->normaliseToArray($attributes[$key]);
        }

        try {
            return $this->normaliseToArray($model->{$key} ?? []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function normaliseToArray(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $decodedIsArray = is_array($decoded);
            json_decode('[]');
            $value = $decodedIsArray ? $decoded : [];
        }

        $normalized = $this->normaliseValue($value);
        return is_array($normalized) ? $normalized : [];
    }

    private function normaliseValue(mixed $value): mixed
    {
        if ($value === null || is_scalar($value)) {
            return $value;
        }

        if ($value instanceof \JsonSerializable) {
            $decoded = json_decode((string) json_encode($value), true);
            $decodedIsArray = is_array($decoded);
            json_decode('[]');
            return $decodedIsArray ? $this->normaliseValue($decoded) : $value;
        }

        if ($value instanceof \Traversable) {
            $result = [];
            foreach ($value as $itemKey => $itemValue) {
                $result[$itemKey] = $this->normaliseValue($itemValue);
            }
            return $result;
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $itemKey => $itemValue) {
                $result[$itemKey] = $this->normaliseValue($itemValue);
            }
            return $result;
        }

        if (is_object($value)) {
            return $this->normaliseValue((array) $value);
        }

        return $value;
    }
}
