<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Corporate HTTP security headers for clickjacking, XSS/CSP, MIME-sniffing,
 * cross-origin isolation, cache control on sensitive screens, and transport protection.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->remove('X-Powered-By');

        if (! $response->headers->has('X-Frame-Options')) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
        if (! $response->headers->has('X-Content-Type-Options')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');
        }
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        if (! $response->headers->has('Permissions-Policy')) {
            $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()');
        }
        if (! $response->headers->has('Cross-Origin-Opener-Policy')) {
            $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        }
        if (! $response->headers->has('Cross-Origin-Resource-Policy')) {
            $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        }
        if (! $response->headers->has('X-Permitted-Cross-Domain-Policies')) {
            $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        }
        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set(
                'Content-Security-Policy',
                implode('; ', [
                    "default-src 'self'",
                    "base-uri 'self'",
                    "form-action 'self'",
                    "frame-ancestors 'self'",
                    "object-src 'none'",
                    "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net",
                    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net",
                    "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net",
                    "img-src 'self' data: blob: https:",
                    "connect-src 'self' ws: wss: https://cdn.jsdelivr.net",
                    "frame-src 'self' blob: https://drive.google.com",
                ])
            );
        }
        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Prevent shared-workstation browser caching of authenticated operational HTML/JSON responses
        if ($request->user() !== null && ! $this->hasExplicitPrivateMaxAge($response)) {
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
            if ($contentType === '' || str_contains($contentType, 'text/html') || str_contains($contentType, 'application/json')) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
                $response->headers->set('Pragma', 'no-cache');
            }
        }

        return $response;
    }

    private function hasExplicitPrivateMaxAge(Response $response): bool
    {
        $cc = strtolower((string) $response->headers->get('Cache-Control', ''));

        return str_contains($cc, 'private') && str_contains($cc, 'max-age=') && ! str_contains($cc, 'max-age=0');
    }
}
