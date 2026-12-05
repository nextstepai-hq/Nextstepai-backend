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
}
