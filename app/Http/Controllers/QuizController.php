<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\Progress;
use App\Models\UserStats;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\GeminiService;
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

            // Remove correct answers before sending to frontend
            $safeQuestions = array_map(function($q) {
                unset($q['correct_answer']);
                unset($q['explanation']);
                return $q;
            }, $quiz->questions);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $quiz->_id,
                    'questions' => $safeQuestions
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Quiz Controler error: ' . $e->getMessage());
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
                'progress_id' => 'required|string',
                'node_id'     => 'required'
            ]);

            $quizId     = $request->input('quiz_id');
            $answers    = $request->input('answers');
            $progressId = $request->input('progress_id');
            $nodeId     = $request->input('node_id');

            $quiz = Quiz::find($quizId);
            if (!$quiz) {
                return response()->json(['message' => 'Quiz not found'], 404);
            }
            $progress = Progress::where('_id', $progressId)
                ->where('user_id', (string) $request->user()->_id)
                ->first();
            if (!$progress) {
                return response()->json(['message' => 'Progress record not found'], 404);
            }

            $results = [];
            $score   = 0;
            $total   = count($quiz->questions);
            if ($total === 0) {
                return response()->json(['message' => 'This quiz has no questions.'], 422);
            }

            foreach ($quiz->questions as $index => $q) {
                $userAnswer = $answers[$index] ?? '';
                $isCorrect  = ($userAnswer === $q['correct_answer']);
                
                if ($isCorrect) $score++;

                $results[] = [
                    'question'       => $q['question'],
                    'user_answer'    => $userAnswer,
                    'correct_answer' => $q['correct_answer'],
                    'explanation'    => $q['explanation'],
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

            if ($passed) {
                $passedQuizzes = $progress->passed_quizzes ?? [];
                if (!in_array($quiz->video_id, $passedQuizzes)) {
                    $passedQuizzes[] = $quiz->video_id;
                    $progress->passed_quizzes = $passedQuizzes;
                    $progress->save();

                    // Award XP for passing quiz
                    $stats = UserStats::forUser((string) $request->user()->_id);
                    $stats->addXp(30);
                }
            }

            return response()->json([
                'success'    => true,
                'data' => [
                    'score'      => $score,
                    'total'      => $total,
                    'percentage' => $percentage,
                    'passed'     => $passed,
                    'results'    => $results
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Quiz Submission error: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to submit quiz'], 500);
        }
    }
}
