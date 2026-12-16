<?php

/*
 * Router untuk `php artisan serve` (lingkungan lokal dan demo).
 *
 * Server bawaan PHP mengirim berkas statis tanpa kompresi dan tanpa aturan cache, sehingga setiap kunjungan
 * mengunduh ulang CSS, JS, dan font. Router ini meniru konfigurasi Nginx produksi (lihat README):
 *  - CSS, JS, SVG, dan JSON dikompres dengan gzip.
 *  - Berkas hasil build Vite (nama ber-hash) disimpan peramban selama satu tahun.
 *  - Berkas lain memakai ETag, jadi peramban cukup menerima jawaban 304 bila berkas tidak berubah.
 * Permintaan selain berkas statis diteruskan ke Laravel seperti biasa.
 */

$publicPath = __DIR__.'/public';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
$file = $publicPath.$uri;

if ($uri !== '/' && !str_contains($uri, '..') && is_file($file)) {
    $types = [
        'css' => 'text/css; charset=utf-8',
        'js' => 'text/javascript; charset=utf-8',
        'json' => 'application/json',
        'svg' => 'image/svg+xml',
        'woff2' => 'font/woff2',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'txt' => 'text/plain; charset=utf-8',
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    if (!isset($types[$ext])) {
        return false; // Jenis lain dilayani server bawaan PHP.
    }

    $stat = stat($file);
    $etag = '"'.dechex($stat['mtime']).'-'.dechex($stat['size']).'"';

    header('Content-Type: '.$types[$ext]);
    header('ETag: '.$etag);
    header('Vary: Accept-Encoding');
    header(str_starts_with($uri, '/build/')
        ? 'Cache-Control: public, max-age=31536000, immutable'
        : 'Cache-Control: public, max-age=604800');

    if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);

        return true;
    }

    $compressible = in_array($ext, ['css', 'js', 'json', 'svg', 'txt'], true);
    $acceptsGzip = str_contains(strtolower($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip');

    if ($compressible && $acceptsGzip && $stat['size'] > 1024) {
        // Hasil kompresi disimpan sementara agar tidak dikompres ulang di setiap permintaan.
        $cache = sys_get_temp_dir().'/kos-gzip-'.md5($file.$etag).'.gz';
        if (!is_file($cache)) {
            file_put_contents($cache, gzencode(file_get_contents($file), 9), LOCK_EX);
        }
        header('Content-Encoding: gzip');
        header('Content-Length: '.filesize($cache));
        readfile($cache);

        return true;
    }

    header('Content-Length: '.$stat['size']);
    readfile($file);

    return true;
}

require_once $publicPath.'/index.php';
