<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengompres halaman HTML dan JSON dengan gzip bila peramban mendukungnya.
 * Ukuran halaman turun sekitar 75-85%, jadi halaman lebih cepat terbuka di jaringan seluler yang lambat.
 * Respons yang sudah dikompres (misalnya oleh Nginx) dan berkas unduhan tidak disentuh.
 */
class CompressResponse
{
    private const MIN_BYTES = 1024;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!config('kos.compress_responses', true) || !$this->isCompressible($request, $response)) {
            return $response;
        }

        // setContent() menimpa $original (objek View asli); pertahankan agar viewData() di test tetap bekerja.
        $original = property_exists($response, 'original') ? $response->original : null;

        $response->setContent(gzencode((string) $response->getContent(), 6));
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen((string) $response->getContent()));
        $response->setVary(array_unique(array_merge($response->getVary(), ['Accept-Encoding'])));

        if ($original !== null) {
            $response->original = $original;
        }

        return $response;
    }

    private function isCompressible(Request $request, Response $response): bool
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if ($response->headers->has('Content-Encoding') || !function_exists('gzencode')) {
            return false;
        }

        if (!str_contains(strtolower((string) $request->header('Accept-Encoding')), 'gzip')) {
            return false;
        }

        $type = strtolower((string) $response->headers->get('Content-Type'));
        if (!str_contains($type, 'text/html') && !str_contains($type, 'json')) {
            return false;
        }

        return strlen((string) $response->getContent()) >= self::MIN_BYTES;
    }
}
