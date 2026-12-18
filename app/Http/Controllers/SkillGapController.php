<?php

namespace App\Http\Controllers;

use App\Exceptions\AIServiceUnavailableException;
use App\Services\GeminiService;
use App\Models\ResumeAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;

class SkillGapController extends Controller
{
    protected GeminiService $geminiService;

    public function __construct(GeminiService $geminiService)
    {
        $this->geminiService = $geminiService;
    }

    /**
     * POST /api/skill-gap/analyze
     */
    public function analyze(Request $request)
    {
        $analysisRecord = null;
        try {
            $request->validate([
                'target_role'     => 'required|string|max:255',
                'description'     => 'nullable|string|max:10000',
                'job_description' => 'nullable|string|max:10000',
                'language'        => 'nullable|string|max:40',
                'industry'        => 'nullable|string|max:160',
                'experience_level'=> 'nullable|string|max:120',
                'resume'          => 'nullable|file|mimes:pdf|max:10240',
            ]);

            $targetRole  = $request->input('target_role');
            $description = $request->input('job_description') ?: $request->input('description');
            $language    = $request->input('language') ?: 'English';
            $resumeText  = "";

            // The job description is optional: without one, the resume is
            // compared against the standard requirements for the target role.
            if (blank($description)) {
                $description = "No job description provided. Compare the resume against the standard, current industry requirements for a {$targetRole} role.";
            }

            $analysisRecord = ResumeAnalysis::create([
                'user_id' => (string) $request->user()->_id,
                'target_role' => $targetRole,
                'language' => $language,
                'status' => 'processing',
                'has_resume' => $request->hasFile('resume'),
                'current_skills' => [],
                'required_skills' => [],
                'skill_gaps' => [],
                'started_at' => now(),
            ]);

            // Parse PDF if provided
            if ($request->hasFile('resume')) {
                $parser = new Parser();
                $pdf = $parser->parseFile($request->file('resume')->getPathname());
                $resumeText = $pdf->getText();
            }

            // Perform AI Analysis via Gemini
            $analysis = $this->geminiService->analyzeSkillGap(
                $resumeText ?: "No resume provided. Analyze based on goal: $description",
                $targetRole,
                $description,
                $language,
                $request->input('industry', ''),
                $request->input('experience_level', '')
            );

            if (empty($analysis)) {
                throw new \Exception("AI analysis failed to provide a valid response.");
            }

            $skillImportance = collect($analysis['skill_importance'] ?? [])
                ->filter(fn ($item) => is_array($item) && is_string($item['skill'] ?? null))
                ->map(fn ($item) => [
                    'skill' => $item['skill'],
                    'market_usage_percent' => is_numeric($item['market_usage_percent'] ?? null)
                        ? max(0, min(100, (int) $item['market_usage_percent']))
                        : null,
                    'interview_importance' => in_array($item['interview_importance'] ?? null, ['Critical', 'High', 'Medium', 'Helpful'], true)
                        ? $item['interview_importance']
                        : 'Medium',
                    'reason' => is_string($item['reason'] ?? null) ? $item['reason'] : '',
                ])
                ->values()
                ->all();
            $industry = is_string($analysis['industry'] ?? null)
                ? trim($analysis['industry'])
                : '';
            $industry = $industry !== '' ? $industry : ($request->input('industry', '') ?: 'Not specified');
            $experienceLevel = is_string($analysis['experience_level'] ?? null)
                ? trim($analysis['experience_level'])
                : '';
            $experienceLevel = $experienceLevel !== '' ? $experienceLevel : ($request->input('experience_level', '') ?: 'Not specified');
            $currentSkills = is_array($analysis['current_skills'] ?? null)
                ? array_values(array_unique(array_filter($analysis['current_skills'], 'is_string')))
                : [];
            $requiredSkills = is_array($analysis['required_skills'] ?? null)
                ? array_values(array_unique(array_filter($analysis['required_skills'], 'is_string')))
                : [];
            $skillGaps = is_array($analysis['skill_gaps'] ?? null)
                ? array_values(array_unique(array_filter($analysis['skill_gaps'], 'is_string')))
                : [];

            $analysisRecord->update([
                'status' => 'completed',
                'current_skills' => $currentSkills,
                'required_skills' => $requiredSkills,
                'skill_gaps' => $skillGaps,
                'industry' => $industry,
                'experience_level' => $experienceLevel,
                'skill_importance' => $skillImportance,
                'completed_at' => now(),
            ]);

            return response()->json([
                'success'        => true,
                'target_role'    => $targetRole,
                'language'       => $language,
                'current_skills' => $currentSkills,
                'required_skills'=> $requiredSkills,
                'skill_gaps'     => $skillGaps,
                'industry'       => $industry,
                'experience_level' => $experienceLevel,
                'skill_importance' => $skillImportance,
                'gap_count'      => count($skillGaps),
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            if ($analysisRecord) {
                $analysisRecord->update([
                    'status' => 'failed',
                    'failure_message' => mb_substr($e->getMessage(), 0, 500),
                    'completed_at' => now(),
                ]);
            }
            Log::error('Skill gap analysis failed', [
                'analysis_id' => $analysisRecord ? (string) $analysisRecord->_id : null,
                'exception_class' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            if ($e instanceof AIServiceUnavailableException) {
                return response()->json([
                    'message' => 'AI analysis is temporarily unavailable. Please check the backend internet connection and Gemini API configuration, then try again.',
                ], 503);
            }

            return response()->json([
                'message' => 'Analysis failed',
            ], 500);
        }
    }
}
