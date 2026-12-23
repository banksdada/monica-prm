<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controls where the application may be embedded.
 *
 * By default the application can only be framed by itself. When
 * EMBED_ALLOWED_ORIGINS is configured, those origins may embed it too.
 */
class SetEmbedHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $allowedOrigins = config('embed.allowed_origins', []);

        $response->headers->remove('X-Frame-Options');

        if ($allowedOrigins === []) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

            return $response;
        }

        $ancestors = collect($allowedOrigins)
            ->map(fn (string $origin) => rtrim($origin, '/'))
            ->prepend("'self'")
            ->implode(' ');

        $response->headers->set('Content-Security-Policy', 'frame-ancestors '.$ancestors);

        return $response;
    }
}
