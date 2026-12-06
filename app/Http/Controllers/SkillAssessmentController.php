<?php

namespace App\Http\Controllers;

use App\Exceptions\AIServiceUnavailableException;
use App\Models\SkillAssessment;
use App\Models\UserStats;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SkillAssessmentController extends Controller
{
    public function __construct(protected GeminiService $geminiService)
    {
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'skills' => 'required|array|min:1|max:4',
            'skills.*' => 'required|string|max:100|distinct',
            'target_role' => 'required|string|max:255',
            'industry' => 'nullable|string|max:160',
            'experience_level' => 'nullable|string|max:120',
            'language' => 'nullable|string|max:80',
        ]);

        try {
            $skillGroups = $this->geminiService->generateSkillAssessment(
                array_values($validated['skills']),
                $validated['target_role'],
                $validated['industry'] ?? '',
                $validated['experience_level'] ?? '',
                $validated['language'] ?? 'English'
            );

            $skills = [];
            $questions = [];
            foreach ($skillGroups as $group) {
                $skills[] = [
                    'skill_name' => $group['skill_name'],
                    'market_usage_percent' => $group['market_usage_percent'],
                    'interview_importance' => $group['interview_importance'],
                    'importance_reason' => $group['importance_reason'],
                ];

                foreach ($group['questions'] as $question) {
                    $questions[] = [
                        'id' => (string) Str::uuid(),
                        'skill_name' => $group['skill_name'],
                        'question' => $question['question'],
                        'options' => $question['options'],
                        'correct_answer' => $question['correct_answer'],
                        'explanation' => $question['explanation'],
                        'difficulty' => $question['difficulty'],
                    ];
                }
            }

            $assessment = SkillAssessment::create([
                'user_id' => (string) $request->user()->_id,
                'target_role' => $validated['target_role'],
                'industry' => $validated['industry'] ?? '',
                'experience_level' => $validated['experience_level'] ?? '',
                'language' => $validated['language'] ?? 'English',
                'skills' => $skills,
                'questions' => $questions,
                'status' => 'in_progress',
            ]);

            return response()->json([
                'id' => (string) $assessment->_id,
                'skills' => $skills,
                'questions' => array_map(fn ($question) => [
                    'id' => $question['id'],
                    'skill_name' => $question['skill_name'],
                    'question' => $question['question'],
                    'options' => $question['options'],
                    'difficulty' => $question['difficulty'],
                ], $questions),
                'question_count' => count($questions),
            ], 201);
        } catch (AIServiceUnavailableException $exception) {
            return response()->json([
                'message' => 'The AI assessment service is temporarily unavailable. Please try again shortly.',
            ], 503);
        } catch (\Throwable $exception) {
            Log::error('Skill assessment generation failed', [
                'user_id' => (string) $request->user()->_id,
                'exception_class' => get_class($exception),
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Could not generate the skills assessment. Please try again.'], 500);
        }
    }

    public function submit(Request $request, string $id)
    {
        $validated = $request->validate([
            'answers' => 'required|array|min:1|max:20',
            'answers.*' => 'required|string|max:1000',
        ]);

        $assessment = SkillAssessment::where('_id', $id)
            ->where('user_id', (string) $request->user()->_id)
            ->first();

        if (!$assessment) {
            return response()->json(['message' => 'Assessment not found'], 404);
        }

        if ($assessment->status === 'completed') {
            return response()->json(['message' => 'This assessment has already been submitted'], 409);
        }

        $questions = $assessment->questions ?? [];
        $answers = $validated['answers'];
        if (count($answers) !== count($questions)) {
            return response()->json(['message' => 'Please answer every question before submitting'], 422);
        }

        $skillScores = [];
        $results = [];
        $score = 0;
        foreach ($questions as $question) {
            $questionId = $question['id'] ?? '';
            $answer = $answers[$questionId] ?? null;
            if (!is_string($answer) || !in_array($answer, $question['options'] ?? [], true)) {
                return response()->json(['message' => 'One or more answers are invalid'], 422);
            }

            $correct = $answer === ($question['correct_answer'] ?? null);
            if ($correct) {
                $score++;
            }

            $skillName = $question['skill_name'];
            $skillScores[$skillName] ??= ['score' => 0, 'total' => 0];
            $skillScores[$skillName]['total']++;
            if ($correct) {
                $skillScores[$skillName]['score']++;
            }

            $results[] = [
                'id' => $questionId,
                'skill_name' => $skillName,
                'question' => $question['question'],
                'selected_answer' => $answer,
                'correct_answer' => $question['correct_answer'],
                'explanation' => $question['explanation'],
                'difficulty' => $question['difficulty'] ?? 'Intermediate',
                'is_correct' => $correct,
            ];
        }

        $skillDetails = collect($assessment->skills ?? [])->keyBy('skill_name');
        $skillResults = [];
        foreach ($skillScores as $skillName => $skillScore) {
            $percentage = (int) round(($skillScore['score'] / $skillScore['total']) * 100);
            $details = $skillDetails->get($skillName, []);
            $skillResults[] = [
                'skill_name' => $skillName,
                'score' => $skillScore['score'],
                'total' => $skillScore['total'],
                'percentage' => $percentage,
                'level' => $percentage >= 80 ? 'Professional' : ($percentage >= 60 ? 'Developing' : 'Needs practice'),
                'market_usage_percent' => $details['market_usage_percent'] ?? null,
                'interview_importance' => $details['interview_importance'] ?? 'Helpful',
                'importance_reason' => $details['importance_reason'] ?? '',
            ];
        }

        $total = count($questions);
        $percentage = (int) round(($score / $total) * 100);
        $result = [
            'score' => $score,
            'total' => $total,
            'percentage' => $percentage,
            'passed' => $percentage >= 70,
            'skills' => $skillResults,
            'questions' => $results,
            'xp_awarded' => 25,
        ];

        $assessment->update([
            'status' => 'completed',
            'result' => $result,
            'completed_at' => now(),
        ]);

        UserStats::forUser((string) $request->user()->_id)->addXp(25);

        return response()->json(['result' => $result]);
    }
}
