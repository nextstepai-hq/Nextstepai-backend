<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Roadmap;
use App\Models\Certificate;
use App\Models\Progress;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\UserStats;
use App\Models\ResumeAnalysis;
use App\Models\AdminAuditLog;
use App\Models\QuizAttempt;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    /**
     * GET /api/admin/users
     */
    public function getUsers(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,active,suspended',
            'role' => 'nullable|in:all,user,admin,super_admin,content_manager,instructor,support_agent',
        ]);

        $query = User::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (($validated['status'] ?? 'all') === 'active') {
            $query->where(function ($builder) {
                $builder->where('status', 'active')->orWhereNull('status');
            });
        } elseif (($validated['status'] ?? 'all') === 'suspended') {
            $query->where('status', $validated['status']);
        }
        if (($validated['role'] ?? 'all') !== 'all') {
            $query->where('role', $validated['role']);
        }

        $users = $query->orderBy('created_at', 'desc')
            ->paginate($validated['per_page'] ?? 20);
        $userIds = collect($users->items())->map(fn ($user) => (string) $user->_id)->all();
        $stats = UserStats::whereIn('user_id', $userIds)->get()->keyBy('user_id');

        return response()->json([
            'data'  => collect($users->items())->map(function ($user) use ($stats) {
                $userStats = $stats->get((string) $user->_id);

                return [
                    'id' => (string) $user->_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ?? 'user',
                    'status' => $user->status ?? 'active',
                    'created_at' => $user->created_at,
                    'xp' => $userStats?->xp ?? 0,
                    'level' => $userStats?->level ?? 1,
                ];
            })->values(),
            'total' => $users->total(),
            'page'  => $users->currentPage(),
            'pages' => $users->lastPage(),
        ]);
    }

    public function exportUsers(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,active,suspended',
            'role' => 'nullable|in:all,user,admin,super_admin,content_manager,instructor,support_agent',
        ]);

        $query = User::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if (($validated['status'] ?? 'all') === 'active') {
            $query->where(function ($builder) {
                $builder->where('status', 'active')->orWhereNull('status');
            });
        } elseif (($validated['status'] ?? 'all') === 'suspended') {
            $query->where('status', 'suspended');
        }
        if (($validated['role'] ?? 'all') !== 'all') {
            $query->where('role', $validated['role']);
        }

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Name', 'Email', 'Role', 'Status', 'Registered At']);
            foreach ($query->orderBy('created_at', 'desc')->cursor() as $user) {
                $values = [
                    $user->name,
                    $user->email,
                    $user->role ?? 'user',
                    $user->status ?? 'active',
                    $user->created_at?->toISOString(),
                ];
                $values = array_map(function ($value) {
                    $value = (string) $value;
                    return preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value;
                }, $values);
                fputcsv($output, $values);
            }
            fclose($output);
        }, 'nextstep-users.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function getUser(Request $request, string $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $userId = (string) $user->_id;

        return response()->json([
            'user' => [
                'id' => $userId,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ?? 'user',
                'status' => $user->status ?? 'active',
                'domain' => $user->domain,
                'skills' => $user->skills ?? [],
                'created_at' => $user->created_at,
            ],
            'roadmaps' => Roadmap::where('user_id', $userId)
                ->get(['_id', 'target_role', 'status', 'skill_gaps', 'created_at']),
            'progress' => Progress::where('user_id', $userId)
                ->get(['_id', 'roadmap_id', 'status', 'completed_nodes', 'completed_at']),
            'enrollments' => Enrollment::where('user_id', $userId)
                ->get(['_id', 'course_id', 'status', 'progress_percentage', 'completed_at']),
            'certificates' => Certificate::where('user_id', $userId)
                ->get(['_id', 'roadmap_id', 'certificate_code', 'issued_at', 'revoked_at']),
            'stats' => UserStats::where('user_id', $userId)->first(['xp', 'level', 'streak', 'last_active']),
            'analyses' => ResumeAnalysis::where('user_id', $userId)
                ->orderBy('started_at', 'desc')
                ->get(['_id', 'target_role', 'language', 'status', 'has_resume', 'current_skills', 'required_skills', 'skill_gaps', 'started_at', 'completed_at']),
        ]);
    }

    public function getResumeAnalyses(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'status' => 'nullable|in:all,processing,completed,failed',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = ResumeAnalysis::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where('target_role', 'like', "%{$search}%");
        }
        if (($validated['status'] ?? 'all') !== 'all') {
            $query->where('status', $validated['status']);
        }
        $analyses = $query->orderBy('started_at', 'desc')->paginate($validated['per_page'] ?? 20);
        $userIds = collect($analyses->items())->pluck('user_id')->unique()->values()->all();
        $users = User::whereIn('_id', $userIds)->get(['_id', 'name', 'email'])->keyBy(fn ($user) => (string) $user->_id);

        return response()->json([
            'data' => collect($analyses->items())->map(function ($analysis) use ($users) {
                $user = $users->get((string) $analysis->user_id);

                return [
                    'id' => (string) $analysis->_id,
                    'user_name' => $user?->name ?? 'Deleted user',
                    'user_email' => $user?->email,
                    'target_role' => $analysis->target_role,
                    'language' => $analysis->language,
                    'status' => $analysis->status,
                    'has_resume' => $analysis->has_resume,
                    'current_skills' => $analysis->current_skills ?? [],
                    'required_skills' => $analysis->required_skills ?? [],
                    'skill_gaps' => $analysis->skill_gaps ?? [],
                    'failure_message' => $analysis->failure_message,
                    'started_at' => $analysis->started_at,
                    'completed_at' => $analysis->completed_at,
                ];
            })->values(),
            'total' => $analyses->total(),
            'page' => $analyses->currentPage(),
            'pages' => $analyses->lastPage(),
        ]);
    }

    public function getAuditLogs(Request $request)
    {
        $validated = $request->validate([
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'action' => 'nullable|string|max:120',
            'search' => 'nullable|string|max:200',
        ]);
        $query = AdminAuditLog::query();
        if (!empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $actorIds = User::where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })->pluck('_id')->map(fn ($id) => (string) $id)->all();
            $query->where(function ($builder) use ($search, $actorIds) {
                $builder->where('action', 'like', "%{$search}%")
                    ->orWhere('subject_type', 'like', "%{$search}%")
                    ->orWhere('subject_id', 'like', "%{$search}%");
                if ($actorIds) {
                    $builder->orWhereIn('actor_id', $actorIds);
                }
            });
        }
        $logs = $query->orderBy('created_at', 'desc')->paginate($validated['per_page'] ?? 30);
        $actorIds = collect($logs->items())->pluck('actor_id')->unique()->values()->all();
        $actors = User::whereIn('_id', $actorIds)->get(['_id', 'name', 'email'])->keyBy(fn ($user) => (string) $user->_id);

        return response()->json([
            'data' => collect($logs->items())->map(fn ($log) => [
                'id' => (string) $log->_id,
                'actor_name' => $actors->get((string) $log->actor_id)?->name ?? 'Former administrator',
                'action' => $log->action,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'metadata' => $log->metadata ?? [],
                'created_at' => $log->created_at,
            ])->values(),
            'total' => $logs->total(),
            'page' => $logs->currentPage(),
            'pages' => $logs->lastPage(),
        ]);
    }

    public function getReports(Request $request)
    {
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);
        $from = isset($validated['from']) ? now()->parse($validated['from'])->startOfDay() : now()->subDays(29)->startOfDay();
        $to = isset($validated['to']) ? now()->parse($validated['to'])->endOfDay() : now()->endOfDay();

        $registrationRows = User::whereBetween('created_at', [$from, $to])->get(['created_at']);
        $registrationsByDay = $registrationRows->groupBy(fn ($user) => $user->created_at?->format('Y-m-d') ?? 'unknown')
            ->map(fn ($rows, $day) => ['date' => $day, 'count' => $rows->count()])->values();

        $attempts = QuizAttempt::whereBetween('completed_at', [$from, $to])->get(['score', 'total', 'passed', 'completed_at']);
        $roadmaps = Roadmap::whereBetween('created_at', [$from, $to])->get(['target_role', 'created_at']);
        $progress = Progress::whereBetween('created_at', [$from, $to])->get(['status', 'completed_at']);
        $popularRoles = $roadmaps->groupBy(fn ($roadmap) => $roadmap->target_role ?: 'Unspecified')
            ->map(fn ($rows, $role) => ['role' => $role, 'count' => $rows->count()])
            ->sortByDesc('count')->take(10)->values();
        $passedAttempts = $attempts->where('passed', true)->count();

        return response()->json([
            'range' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'registrations' => [
                'total' => $registrationRows->count(),
                'by_day' => $registrationsByDay,
            ],
            'learning' => [
                'roadmaps_created' => $roadmaps->count(),
                'roadmaps_completed' => $progress->where('status', 'completed')->count(),
                'course_enrollments' => Enrollment::whereBetween('created_at', [$from, $to])->count(),
                'course_completions' => Enrollment::where('status', 'completed')->whereBetween('completed_at', [$from, $to])->count(),
            ],
            'quizzes' => [
                'attempts' => $attempts->count(),
                'passed' => $passedAttempts,
                'pass_rate' => $attempts->isEmpty() ? null : round(($passedAttempts / $attempts->count()) * 100, 1),
                'average_score_percent' => $attempts->isEmpty() ? null : round($attempts->avg(fn ($attempt) =>
                    $attempt->total > 0 ? ($attempt->score / $attempt->total) * 100 : 0
                ), 1),
            ],
            'popular_career_roles' => $popularRoles,
            'resume_analyses' => ResumeAnalysis::whereBetween('started_at', [$from, $to])->count(),
            'certificates_issued' => Certificate::whereBetween('issued_at', [$from, $to])->count(),
        ]);
    }

    /**
     * DELETE /api/admin/users/{id}
     */
    public function deleteUser(Request $request, $id)
    {
        if (!$request->user()?->canAccessAdminArea('users.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (in_array($user->role, ['admin', 'super_admin'], true)) {
            return response()->json(['message' => 'Cannot delete admin user'], 403);
        }

        $user->delete();
        Log::info('Admin deleted user', [
            'actor_id' => (string) $request->user()->_id,
            'subject_id' => (string) $user->_id,
        ]);
        AdminAuditLogger::record($request, 'user.deleted', 'user', (string) $user->_id);

        return response()->json(['message' => 'User deleted successfully']);
    }

    /**
     * PATCH /api/admin/users/{id}/role
     */
    public function updateRole(Request $request, $id)
    {
        if (!$request->user()?->canAccessAdminArea('users.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'role' => 'required|string|in:user,admin,content_manager,instructor,support_agent',
        ]);

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (in_array($request->role, ['admin', 'super_admin'], true)
            && $request->user()->role !== 'super_admin') {
            return response()->json(['message' => 'Only a super administrator can assign administrator roles.'], 403);
        }

        if (in_array($user->role, ['admin', 'super_admin'], true)
            && $request->user()->role !== 'super_admin') {
            return response()->json(['message' => 'Only a super administrator can change administrator roles.'], 403);
        }

        if ((string) $request->user()->_id === (string) $user->_id && $user->role !== $request->role) {
            return response()->json(['message' => 'You cannot change your own administrator role.'], 422);
        }

        if (in_array($user->role, ['admin', 'super_admin'], true)
            && !in_array($request->role, ['admin', 'super_admin'], true)) {
            $activeAdmins = User::whereIn('role', ['admin', 'super_admin'])
                ->where(function ($query) {
                    $query->where('status', 'active')->orWhereNull('status');
                })->count();
            if ($activeAdmins <= 1) {
                return response()->json(['message' => 'The last active administrator cannot be demoted.'], 422);
            }
        }

        $user->role = $request->role;
        $user->save();
        Log::info('Admin changed user role', [
            'actor_id' => (string) $request->user()->_id,
            'subject_id' => (string) $user->_id,
            'role' => $user->role,
        ]);
        AdminAuditLogger::record($request, 'user.role_changed', 'user', (string) $user->_id, [
            'role' => $user->role,
        ]);

        return response()->json(['message' => 'User role updated', 'user' => [
            'id' => (string) $user->_id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status ?? 'active',
        ]]);
    }

    public function updateUserStatus(Request $request, string $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,suspended',
        ]);
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if (in_array($user->role, ['admin', 'super_admin'], true)
            && $request->user()->role !== 'super_admin') {
            return response()->json(['message' => 'Only a super administrator can change administrator status.'], 403);
        }

        if ((string) $request->user()->_id === (string) $user->_id && $validated['status'] === 'suspended') {
            return response()->json(['message' => 'You cannot suspend your own account.'], 422);
        }

        if (in_array($user->role, ['admin', 'super_admin'], true) && $validated['status'] === 'suspended') {
            $activeAdmins = User::whereIn('role', ['admin', 'super_admin'])
                ->where(function ($query) {
                    $query->where('status', 'active')->orWhereNull('status');
                })->count();
            if ($activeAdmins <= 1) {
                return response()->json(['message' => 'The last active administrator cannot be suspended.'], 422);
            }
        }

        $user->status = $validated['status'];
        $user->save();
        if ($user->status === 'suspended') {
            $user->tokens()->delete();
        }
        Log::info('Admin changed user status', [
            'actor_id' => (string) $request->user()->_id,
            'subject_id' => (string) $user->_id,
            'status' => $user->status,
        ]);
        AdminAuditLogger::record($request, 'user.status_changed', 'user', (string) $user->_id, [
            'status' => $user->status,
        ]);

        return response()->json([
            'message' => 'User status updated.',
            'status' => $user->status,
        ]);
    }

    public function sendPasswordReset(Request $request, string $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $resetRequest = Request::create('/api/auth/forgot-password', 'POST', [
            'email' => $user->email,
        ]);
        $resetRequest->headers->set('Accept', 'application/json');
        $response = app(AuthController::class)->forgotPassword($resetRequest);
        if ($response->getStatusCode() < 400) {
            Log::info('Admin triggered password reset', [
                'actor_id' => (string) $request->user()->_id,
                'subject_id' => (string) $user->_id,
            ]);
            AdminAuditLogger::record($request, 'user.password_reset_requested', 'user', (string) $user->_id);
        }

        return $response;
    }

    /**
     * GET /api/admin/stats
     */
    public function getStats(Request $request)
    {
        if (!$request->user()?->canAccessAdminArea('dashboard')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'total_users'        => User::count(),
            'active_users'       => User::where(function ($query) {
                $query->where('status', 'active')->orWhereNull('status');
            })->count(),
            'suspended_users'    => User::where('status', 'suspended')->count(),
            'total_courses'      => Course::where(function ($query) {
                $query->where('is_archived', false)->orWhereNull('is_archived');
            })->count(),
            'published_courses'  => Course::where('is_published', true)
                ->where(function ($query) {
                    $query->where('is_archived', false)->orWhereNull('is_archived');
                })->count(),
            'total_lessons'      => Lesson::count(),
            'total_quizzes'      => Quiz::count(),
            'total_roadmaps'     => Roadmap::count(),
            'completed_roadmaps' => Progress::where('status', 'completed')->count(),
            'total_certificates' => Certificate::count(),
            'active_today'       => UserStats::where('last_active', '>=', now()->startOfDay())->count(),
            'recent_registrations' => User::orderBy('created_at', 'desc')->limit(5)->get()
                ->map(fn ($user) => [
                    'id' => (string) $user->_id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'created_at' => $user->created_at,
                ]),
            'submitted_assignments' => Progress::raw(function ($collection) {
                return $collection->countDocuments([
                    'practice_tasks.mentor_review_status' => 'submitted',
                ]);
            }),
        ]);
    }

    /**
     * DELETE /api/admin/certificates/{id}
     */
    public function getCertificates(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Certificate::with('user');
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $userIds = User::where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })->pluck('_id')->map(fn ($id) => (string) $id)->all();
            $query->where(function ($builder) use ($search, $userIds) {
                $builder->where('certificate_code', 'like', "%{$search}%");
                if ($userIds) {
                    $builder->orWhereIn('user_id', $userIds);
                }
            });
        }

        $certificates = $query->orderBy('issued_at', 'desc')
            ->paginate($validated['per_page'] ?? 20);
        $data = collect($certificates->items())->map(fn ($certificate) => [
            'id' => (string) $certificate->_id,
            'certificate_code' => $certificate->certificate_code,
            'user_id' => (string) $certificate->user_id,
            'user_name' => $certificate->user?->name ?? 'Unknown',
            'issued_at' => $certificate->issued_at,
            'revoked_at' => $certificate->revoked_at,
            'revocation_reason' => $certificate->revocation_reason,
        ]);

        return response()->json([
            'data' => $data,
            'total' => $certificates->total(),
            'page' => $certificates->currentPage(),
            'pages' => $certificates->lastPage(),
        ]);
    }

    public function deleteCertificate(Request $request, $id)
    {
        if (!$request->user()?->canAccessAdminArea('certificates.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $cert = Certificate::find($id);
        if (!$cert) {
            return response()->json(['message' => 'Certificate not found'], 404);
        }

        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);
        if ($cert->revoked_at) {
            return response()->json(['message' => 'Certificate has already been revoked.'], 409);
        }
        $cert->revoked_at = now();
        $cert->revocation_reason = $validated['reason'];
        $cert->save();
        Log::warning('Admin revoked certificate', [
            'actor_id' => (string) $request->user()->_id,
            'certificate_id' => (string) $cert->_id,
            'reason' => $validated['reason'],
        ]);
        AdminAuditLogger::record($request, 'certificate.revoked', 'certificate', (string) $cert->_id, [
            'reason' => $validated['reason'],
        ]);
        return response()->json(['message' => 'Certificate revoked']);
    }

    public function getPracticeReviews(Request $request)
    {
        if (!$request->user()?->canAccessAdminArea('reviews')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $progressRecords = Progress::all();
        $users = User::all()->keyBy('_id');
        $roadmaps = Roadmap::all()->keyBy('_id');
        $reviews = [];

        foreach ($progressRecords as $progress) {
            foreach (($progress->practice_tasks ?? []) as $task) {
                if (!in_array($task['mentor_review_status'] ?? 'not_submitted', ['submitted', 'approved', 'needs_revision'], true)) {
                    continue;
                }

                $user = $users->get($progress->user_id);
                $roadmap = $roadmaps->get($progress->roadmap_id);

                $reviews[] = [
                    'progress_id' => (string) $progress->_id,
                    'task_id' => $task['task_id'] ?? '',
                    'user_name' => $user?->name ?? 'Unknown',
                    'user_email' => $user?->email ?? '',
                    'target_role' => $roadmap?->target_role ?? 'Unknown',
                    'title' => $task['title'] ?? 'Practice assignment',
                    'portfolio_url' => $task['portfolio_url'] ?? null,
                    'submission_notes' => $task['submission_notes'] ?? null,
                    'submission_file_url' => $task['submission_file_url'] ?? null,
                    'mentor_review_status' => $task['mentor_review_status'] ?? 'submitted',
                    'mentor_feedback' => $task['mentor_feedback'] ?? null,
                ];
            }
        }

        return response()->json(['reviews' => $reviews]);
    }

    public function reviewPracticeTask(Request $request, $progressId)
    {
        if (!$request->user()?->canAccessAdminArea('reviews')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'task_id' => 'required|string',
            'status' => 'required|string|in:approved,needs_revision',
            'mentor_feedback' => 'nullable|string|max:3000',
        ]);

        $progress = Progress::find($progressId);
        if (!$progress) {
            return response()->json(['message' => 'Progress not found'], 404);
        }

        $tasks = $progress->practice_tasks ?? [];
        $found = false;

        foreach ($tasks as &$task) {
            if (($task['task_id'] ?? '') !== $validated['task_id']) {
                continue;
            }

            $task['mentor_review_status'] = $validated['status'];
            $task['mentor_feedback'] = $validated['mentor_feedback'] ?? null;
            $found = true;
            break;
        }

        if (!$found) {
            return response()->json(['message' => 'Task not found'], 404);
        }

        $progress->practice_tasks = $tasks;
        $progress->save();
        AdminAuditLogger::record($request, 'practice_task.reviewed', 'progress', (string) $progress->_id, [
            'task_id' => $validated['task_id'],
            'status' => $validated['status'],
        ]);

        return response()->json(['message' => 'Practice task reviewed successfully']);
    }
}
