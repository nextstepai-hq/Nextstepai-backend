<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    public function handle(Request $request, Closure $next, ?string $area = null): Response
    {
        $area ??= $this->areaForRequest($request);
        if (!$request->user()?->canAccessAdminArea($area)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }

    private function areaForRequest(Request $request): string
    {
        $path = $request->path();
        $method = $request->method();

        if (str_contains($path, '/admin/users')) {
            if (str_ends_with($path, '/export')) {
                return 'users.export';
            }
            if (str_ends_with($path, '/password-reset')) {
                return 'users.support';
            }
            if (in_array($method, ['PATCH', 'DELETE'], true)) {
                return 'users.manage';
            }
            if (count(explode('/', $path)) > 3) {
                return 'users.profile';
            }
            return 'users.read';
        }
        if (str_contains($path, '/admin/practice-reviews')) {
            return 'reviews';
        }
        if (str_contains($path, '/admin/certificates')) {
            return $method === 'DELETE' ? 'certificates.manage' : 'certificates.read';
        }
        if (str_contains($path, '/admin/courses') || str_contains($path, '/admin/lessons') || str_contains($path, '/admin/quizzes')) {
            return 'content';
        }
        if (str_contains($path, '/admin/career-roles') || str_contains($path, '/admin/skills')) {
            return 'careers';
        }
        if (str_contains($path, '/admin/roadmap-templates')) {
            return 'roadmaps';
        }
        if (str_contains($path, '/admin/media')) {
            return 'media';
        }
        if (str_contains($path, '/admin/announcements') || str_contains($path, '/admin/notification-templates')) {
            return 'communications';
        }
        if (str_contains($path, '/admin/settings')) {
            return 'settings';
        }
        if (str_contains($path, '/admin/audit-logs')) {
            return 'audit';
        }
        if (str_contains($path, '/admin/reports')) {
            return 'reports';
        }
        if (str_contains($path, '/admin/resume-analyses')) {
            return 'analysis';
        }
        if (str_contains($path, '/admin/quiz-attempts')) {
            return 'reports';
        }

        return 'dashboard';
    }
}
