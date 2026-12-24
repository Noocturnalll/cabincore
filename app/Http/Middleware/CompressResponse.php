<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompressResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            app()->runningUnitTests()
            || $response instanceof BinaryFileResponse
            || $response instanceof StreamedResponse
            || $response->getStatusCode() !== 200
            || $response->headers->has('Content-Encoding')
            || ! function_exists('gzencode')
        ) {
            return $response;
        }

        $acceptEncoding = strtolower((string) $request->header('Accept-Encoding', ''));
        if (! str_contains($acceptEncoding, 'gzip')) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $compressible = $contentType === ''
            || str_starts_with($contentType, 'text/')
            || str_starts_with($contentType, 'application/json')
            || str_starts_with($contentType, 'application/javascript')
            || str_starts_with($contentType, 'application/xml')
            || str_starts_with($contentType, 'image/svg+xml');

        if (! $compressible) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || strlen($content) < 2048) {
            return $response;
        }

        $compressed = gzencode($content, 4);
        if ($compressed === false || strlen($compressed) >= strlen($content)) {
            return $response;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Vary', 'Accept-Encoding', false);
        $response->headers->set('Content-Length', (string) strlen($compressed));

        return $response;
    }
}
