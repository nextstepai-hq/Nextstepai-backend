<?php

namespace Tests\Unit;

use App\Exceptions\AIServiceUnavailableException;
use App\Services\GeminiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiServiceTest extends TestCase
{
    public function test_skill_gap_analysis_sends_the_api_key_in_a_header(): void
    {
        config(['services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => '{"current_skills":["PHP"],"required_skills":["PHP"],"skill_gaps":[]}',
                        ]],
                    ],
                ]],
            ]),
        ]);

        $analysis = (new GeminiService())->analyzeSkillGap(
            'PHP developer',
            'Backend Developer',
            'Build web applications'
        );

        $this->assertSame(['PHP'], $analysis['current_skills']);
        Http::assertSent(fn (Request $request) =>
            $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
        );
    }

    public function test_provider_errors_are_reported_as_ai_service_unavailable(): void
    {
        config(['services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['message' => 'Access denied'],
            ], 403),
        ]);

        $this->expectException(AIServiceUnavailableException::class);

        (new GeminiService())->analyzeSkillGap(
            'PHP developer',
            'Backend Developer',
            'Build web applications'
        );
    }

    public function test_connection_failures_are_reported_as_ai_service_unavailable(): void
    {
        config(['services.gemini.key' => 'test-gemini-key']);
        Http::fake(fn () => throw new ConnectionException('Connection timed out.'));

        $this->expectException(AIServiceUnavailableException::class);

        (new GeminiService())->analyzeSkillGap(
            'PHP developer',
            'Backend Developer',
            'Build web applications'
        );
    }

    public function test_skill_assessment_returns_valid_questions_and_role_relevance(): void
    {
        config(['services.gemini.key' => 'test-gemini-key']);
        $questions = array_map(fn ($number) => [
            'question' => "PHP scenario {$number}?",
            'options' => ['One', 'Two', 'Three', 'Four'],
            'correct_answer' => 'Two',
            'explanation' => 'Two is correct for this scenario.',
            'difficulty' => 'Intermediate',
        ], range(1, 5));

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'skills' => [[
                                    'skill_name' => 'PHP',
                                    'market_usage_percent' => 82,
                                    'interview_importance' => 'High',
                                    'importance_reason' => 'Common backend interview topic.',
                                    'questions' => $questions,
                                ]],
                            ]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $assessment = (new GeminiService())->generateSkillAssessment(
            ['PHP'],
            'Backend Developer',
            'FinTech',
            'Mid-level',
            'English'
        );

        $this->assertCount(1, $assessment);
        $this->assertSame(82, $assessment[0]['market_usage_percent']);
        $this->assertSame('High', $assessment[0]['interview_importance']);
        $this->assertCount(5, $assessment[0]['questions']);
    }

    public function test_skill_assessment_rejects_incomplete_question_sets(): void
    {
        config(['services.gemini.key' => 'test-gemini-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'skills' => [[
                                    'skill_name' => 'PHP',
                                    'market_usage_percent' => 82,
                                    'interview_importance' => 'High',
                                    'questions' => [],
                                ]],
                            ]),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $this->expectException(AIServiceUnavailableException::class);
        (new GeminiService())->generateSkillAssessment(
            ['PHP'],
            'Backend Developer',
            'FinTech',
            'Mid-level'
        );
    }
}
