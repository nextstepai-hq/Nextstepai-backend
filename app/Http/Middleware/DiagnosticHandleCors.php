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
            $headersSent = headers_sent($outputFile, $outputLine);

            Log::channel('stderr')->info('CORS diagnostic response', [
                'request_id' => $request->header('X-Request-ID'),
                'method' => $request->method(),
                'path' => $request->path(),
                'response_class' => get_class($response),
                'status' => $response->getStatusCode(),
                'headers_sent' => $headersSent,
                'headers_sent_file' => $headersSent ? $outputFile : null,
                'headers_sent_line' => $headersSent ? $outputLine : null,
                'response_header_names' => array_keys($response->headers->all()),
                'allow_origin' => $response->headers->get('Access-Control-Allow-Origin'),
                'allow_methods' => $response->headers->get('Access-Control-Allow-Methods'),
                'allow_headers' => $response->headers->get('Access-Control-Allow-Headers'),
                'vary' => $response->headers->get('Vary'),
                'content_type' => $response->headers->get('Content-Type'),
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
                'request_id' => $request->header('X-Request-ID'),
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
