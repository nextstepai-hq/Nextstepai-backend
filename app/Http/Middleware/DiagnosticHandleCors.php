<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DiagnosticHandleCors extends HandleCors
{
    public function handle($request, Closure $next)
    {
        $response = parent::handle($request, $next);

        if ($request->isMethod('OPTIONS')) {
            Log::channel('stderr')->info('CORS diagnostic response', [
                'method' => $request->method(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
                'allow_origin' => $response->headers->get('Access-Control-Allow-Origin'),
                'allow_methods' => $response->headers->get('Access-Control-Allow-Methods'),
                'allow_headers' => $response->headers->get('Access-Control-Allow-Headers'),
            ]);
        }

        return $response;
    }

    protected function hasMatchingPath(Request $request): bool
    {
        $matches = parent::hasMatchingPath($request);

        if ($request->isMethod('OPTIONS')) {
            $cors = $this->container['config']->get('cors', []);

            Log::channel('stderr')->info('CORS diagnostic middleware entered', [
                'method' => $request->method(),
                'path' => $request->path(),
                'origin' => $request->header('Origin'),
                'requested_method' => $request->header('Access-Control-Request-Method'),
                'requested_headers' => $request->header('Access-Control-Request-Headers'),
                'path_matches' => $matches,
                'origin_allowed' => in_array(
                    $request->header('Origin'),
                    $cors['allowed_origins'] ?? [],
                    true
                ),
                'config_cached' => $this->container->configurationIsCached(),
                'cors_paths' => $cors['paths'] ?? [],
                'allowed_origins' => $cors['allowed_origins'] ?? [],
                'allowed_origins_patterns' => $cors['allowed_origins_patterns'] ?? [],
                'allowed_methods' => $cors['allowed_methods'] ?? [],
                'allowed_headers' => $cors['allowed_headers'] ?? [],
            ]);
        }

        return $matches;
    }
}
