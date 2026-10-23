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
                'resume'          => 'nullable|file|mimes:pdf|max:10240',
            ]);

            $targetRole  = $request->input('target_role');
            $description = $request->input('job_description') ?: $request->input('description');
            $language    = $request->input('language') ?: 'English';
            $resumeText  = "";

            if (empty($description)) {
                return response()->json(['message' => 'Job description or goal is required'], 400);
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
                $language
            );

            if (empty($analysis)) {
                throw new \Exception("AI analysis failed to provide a valid response.");
            }

            $analysisRecord->update([
                'status' => 'completed',
                'current_skills' => $analysis['current_skills'] ?? [],
                'required_skills' => $analysis['required_skills'] ?? [],
                'skill_gaps' => $analysis['skill_gaps'] ?? [],
                'completed_at' => now(),
            ]);

            return response()->json([
                'success'        => true,
                'target_role'    => $targetRole,
                'language'       => $language,
                'current_skills' => $analysis['current_skills']  ?? [],
                'required_skills'=> $analysis['required_skills'] ?? [],
                'skill_gaps'     => $analysis['skill_gaps']     ?? [],
                'gap_count'      => count($analysis['skill_gaps'] ?? []),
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
