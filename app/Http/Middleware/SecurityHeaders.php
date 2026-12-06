<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $devSources = app()->environment('local') ? ' http://localhost:5173 http://127.0.0.1:5173' : '';
        $response->headers->set('Content-Security-Policy', "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; img-src 'self' data:$devSources; font-src 'self' data:$devSources; style-src 'self' 'unsafe-inline'$devSources; script-src 'self' 'unsafe-inline' 'unsafe-eval'$devSources; connect-src 'self' ws: http: https:");

        return $response;
    }
}
