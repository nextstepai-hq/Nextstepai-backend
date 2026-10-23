<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->status === 'suspended') {
            return response()->json([
                'message' => 'This account has been suspended.',
                'code' => 'account_suspended',
            ], 403);
        }

        return $next($request);
    }
}
