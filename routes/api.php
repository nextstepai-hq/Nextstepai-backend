<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SkillGapController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\SkillAssessmentController;
use App\Http\Controllers\CareerCatalogController;
use App\Http\Controllers\RoadmapTemplateController;
use App\Http\Controllers\AdminMediaController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\PlatformSettingsController;
use App\Http\Controllers\CopilotController;

// ============================================================
// PUBLIC Routes (no authentication required)
// ============================================================

// Health check
Route::get('/health', function () {
    return response()->json([
        'status'    => 'ok',
        'timestamp' => now(),
        'database'  => 'mongodb',
        'message'   => 'Backend API is running with MongoDB',
    ]);
});

// Auth - Public
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get('/google',          [AuthController::class, 'googleRedirect']);
    Route::get('/google/callback', [AuthController::class, 'googleCallback']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
});

// Public certificate verification
Route::get('/certificates/verify/{id}', [CertificateController::class, 'verify']);
Route::get('/social-links', [PlatformSettingsController::class, 'socialLinks']);

// Courses - Public read access
Route::prefix('courses')->group(function () {
    Route::get('/',      [CourseController::class, 'index']);
    Route::get('/{id}',  [CourseController::class, 'show']);
});

// ============================================================
// PROTECTED Routes (Sanctum token required)
// ============================================================
Route::middleware(['auth:sanctum', 'account.active'])->group(function () {

    // Auth - Protected
    Route::prefix('auth')->group(function () {
        Route::get('/me',       [AuthController::class, 'me']);
        Route::post('/logout',  [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });

    // Skill Gap Analysis
    Route::post('/skill-gap/analyze', [SkillGapController::class, 'analyze']);
    Route::post('/skill-assessments', [SkillAssessmentController::class, 'generate']);
    Route::post('/skill-assessments/{id}/submit', [SkillAssessmentController::class, 'submit']);
    Route::get('/announcements', [AnnouncementController::class, 'learnerIndex']);
    Route::get('/roadmap-templates', [RoadmapTemplateController::class, 'learnerIndex']);

    // NextStep AI Career Copilot (Gemini). The user always comes from the token.
    Route::prefix('ai')->group(function () {
        Route::middleware('copilot.rate:90,1,read')->group(function () {
            Route::get('/summary', [CopilotController::class, 'summary']);
            Route::get('/conversations', [CopilotController::class, 'index']);
            Route::get('/conversations/{id}', [CopilotController::class, 'show']);
            Route::delete('/conversations/{id}', [CopilotController::class, 'destroy']);
        });
        Route::middleware('copilot.rate:15,1,chat')->group(function () {
            Route::post('/chat', [CopilotController::class, 'chat']);
            Route::post('/chat/stream', [CopilotController::class, 'stream']);
        });
    });

    // Profile Management
    Route::prefix('profile')->group(function () {
        Route::put('/', [ProfileController::class, 'update']);
        Route::post('/avatar', [ProfileController::class, 'uploadAvatar']);
        Route::delete('/avatar', [ProfileController::class, 'deleteAvatar']);
        Route::post('/location', [ProfileController::class, 'saveLocation']);
    });

    // Roadmaps
    Route::prefix('roadmaps')->group(function () {
        Route::get('/',           [RoadmapController::class, 'index']);
        Route::post('/generate',  [RoadmapController::class, 'generate']);
        Route::get('/{id}',       [RoadmapController::class, 'show']);
        Route::delete('/{id}',    [RoadmapController::class, 'destroy']);
        Route::get('/{id}/videos',[RoadmapController::class, 'getVideos']);
    });

    // Resume Builder
    Route::prefix('resumes')->group(function () {
        Route::get('/', [ResumeController::class, 'index']);
        Route::post('/generate', [ResumeController::class, 'generate']);
        Route::post('/improve-existing', [ResumeController::class, 'improveExisting']);
        Route::get('/{id}', [ResumeController::class, 'show']);
        Route::get('/{id}/download', [ResumeController::class, 'download']);
        Route::put('/{id}', [ResumeController::class, 'update']);
        Route::post('/{id}/photo', [ResumeController::class, 'uploadPhoto']);
    });

    // Progress Tracking
    Route::prefix('progress')->group(function () {
        Route::post('/start',              [ProgressController::class, 'start']);
        Route::post('/{id}/complete',      [ProgressController::class, 'complete']);
        Route::post('/{id}/track-video',   [ProgressController::class, 'trackVideo']);
        Route::post('/{id}/practice-task', [ProgressController::class, 'updatePracticeTask']);
        Route::post('/{id}/practice-submission', [ProgressController::class, 'uploadPracticeSubmission']);
        Route::get('/roadmap/{roadmapId}', [ProgressController::class, 'getRoadmapProgress']);
        Route::get('/weekly-insights',     [ProgressController::class, 'getWeeklyInsights']);
    });

    // Certificates
    Route::prefix('certificates')->group(function () {
        Route::get('/',                   [CertificateController::class, 'index']);
        Route::post('/generate/{roadmapId}', [CertificateController::class, 'generate']);
        Route::get('/{id}/download',      [CertificateController::class, 'download']);
    });

    // Gamification
    Route::prefix('gamification')->group(function () {
        Route::get('/leaderboard', [GamificationController::class, 'getLeaderboard']);
        Route::get('/badges',      [GamificationController::class, 'getBadges']);
        Route::get('/stats',       [GamificationController::class, 'getStats']);
    });

    // Admin
    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('/users', [AdminController::class, 'getUsers']);
        Route::get('/users/export', [AdminController::class, 'exportUsers']);
        Route::get('/users/{id}', [AdminController::class, 'getUser']);
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser']);
        Route::patch('/users/{id}/role', [AdminController::class, 'updateRole']);
        Route::patch('/users/{id}/status', [AdminController::class, 'updateUserStatus']);
        Route::post('/users/{id}/password-reset', [AdminController::class, 'sendPasswordReset'])->middleware('throttle:5,1');
        Route::get('/stats', [AdminController::class, 'getStats']);
        Route::get('/reports', [AdminController::class, 'getReports'])->middleware('admin:reports');
        Route::get('/audit-logs', [AdminController::class, 'getAuditLogs'])->middleware('admin:audit');
        Route::get('/resume-analyses', [AdminController::class, 'getResumeAnalyses'])->middleware('admin:analysis');
        Route::get('/practice-reviews', [AdminController::class, 'getPracticeReviews']);
        Route::post('/practice-reviews/{progressId}', [AdminController::class, 'reviewPracticeTask']);
        Route::delete('/certificates/{id}', [AdminController::class, 'deleteCertificate']);
        Route::get('/certificates', [AdminController::class, 'getCertificates']);
        Route::get('/quizzes', [QuizController::class, 'adminIndex']);
        Route::post('/quizzes', [QuizController::class, 'adminStore']);
        Route::put('/quizzes/{id}', [QuizController::class, 'adminUpdate']);
        Route::get('/quiz-attempts', [QuizController::class, 'adminAttempts'])->middleware('admin:reports');

        Route::get('/career-roles', [CareerCatalogController::class, 'roles'])->middleware('admin:careers');
        Route::post('/career-roles', [CareerCatalogController::class, 'storeRole'])->middleware('admin:careers');
        Route::put('/career-roles/{id}', [CareerCatalogController::class, 'updateRole'])->middleware('admin:careers');
        Route::delete('/career-roles/{id}', [CareerCatalogController::class, 'archiveRole'])->middleware('admin:careers');
        Route::get('/skills', [CareerCatalogController::class, 'skills'])->middleware('admin:careers');
        Route::post('/skills', [CareerCatalogController::class, 'storeSkill'])->middleware('admin:careers');
        Route::put('/skills/{id}', [CareerCatalogController::class, 'updateSkill'])->middleware('admin:careers');
        Route::delete('/skills/{id}', [CareerCatalogController::class, 'archiveSkill'])->middleware('admin:careers');

        Route::get('/roadmap-templates', [RoadmapTemplateController::class, 'index'])->middleware('admin:roadmaps');
        Route::post('/roadmap-templates', [RoadmapTemplateController::class, 'store'])->middleware('admin:roadmaps');
        Route::put('/roadmap-templates/{id}', [RoadmapTemplateController::class, 'update'])->middleware('admin:roadmaps');
        Route::delete('/roadmap-templates/{id}', [RoadmapTemplateController::class, 'archive'])->middleware('admin:roadmaps');

        Route::get('/media', [AdminMediaController::class, 'index'])->middleware('admin:media');
        Route::post('/media', [AdminMediaController::class, 'store'])->middleware('admin:media');
        Route::get('/media/{id}/download', [AdminMediaController::class, 'download'])->middleware('admin:media');
        Route::delete('/media/{id}', [AdminMediaController::class, 'destroy'])->middleware('admin:media');

        Route::get('/notification-templates', [AnnouncementController::class, 'templates'])->middleware('admin:communications');
        Route::post('/notification-templates', [AnnouncementController::class, 'storeTemplate'])->middleware('admin:communications');
        Route::put('/notification-templates/{id}', [AnnouncementController::class, 'updateTemplate'])->middleware('admin:communications');
        Route::post('/announcements', [AnnouncementController::class, 'send'])->middleware('admin:communications');
        Route::get('/settings', [PlatformSettingsController::class, 'index'])->middleware('admin:settings');
        Route::put('/settings', [PlatformSettingsController::class, 'update'])->middleware('admin:settings');
        
        // Admin Course Management
        Route::get('/courses', [CourseController::class, 'adminIndex']);
        Route::get('/courses/{id}', [CourseController::class, 'adminShow']);
        Route::post('/courses',     [CourseController::class, 'store']);
        Route::put('/courses/{id}',  [CourseController::class, 'update']);
        Route::delete('/courses/{id}', [CourseController::class, 'destroy']);
        
        // Admin Lesson Management
        Route::post('/courses/{courseId}/lessons', [LessonController::class, 'store']);
        Route::put('/lessons/{id}',  [LessonController::class, 'update']);
        Route::delete('/lessons/{id}', [LessonController::class, 'destroy']);
    });

    // ============ QUIZ ROUTES ============
    Route::get('/quiz', [QuizController::class, 'getQuiz']);
    Route::post('/quiz/submit', [QuizController::class, 'submitQuiz']);
});
