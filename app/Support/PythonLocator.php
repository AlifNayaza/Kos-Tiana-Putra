<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Mencari executable Python yang memiliki paket tertentu (dipakai prediksi stok dan pembaca bukti bayar).
 */
class PythonLocator
{
    /**
     * Urutan: PYTHON_BIN di .env -> hasil deteksi yang di-cache -> deteksi otomatis.
     * Deteksi menjalankan beberapa proses Python (mengimpor paket), jadi hasilnya disimpan 24 jam.
     *
     * @param  array<int, string>  $modules  paket yang wajib bisa diimpor
     * @param  array<int, string>  $log  diisi alasan tiap kandidat ditolak
     */
    public static function find(array $modules, string $cacheKey, array &$log = []): ?string
    {
        $configured = config('kos.python_bin');

        if (!empty($configured)) {
            return $configured;
        }

        $cached = Cache::get($cacheKey);
        if ($cached) {
            return $cached;
        }

        foreach (self::candidateBinaries() as $bin) {
            $test = ProcessRunner::run(
                [$bin, '-c', 'import ' . implode(', ', $modules) . '; print("PACKAGES_OK")'],
                null,
                self::environment(),
                30,
            );

            if (!$test['timed_out'] && $test['exit'] === 0 && str_contains($test['stdout'], 'PACKAGES_OK')) {
                Cache::put($cacheKey, $bin, now()->addDay());

                return $bin;
            }

            $lines = array_filter(array_map('trim', preg_split('/\R/', trim($test['stderr']))));
            $log[] = "{$bin}: " . ($test['timed_out'] ? 'timeout' : (end($lines) ?: 'exit ' . $test['exit']));
        }

        return null;
    }

    /**
     * Daftar executable Python yang dicoba, versi terbaru lebih dulu.
     * Tidak bergantung pada PATH/LOCALAPPDATA karena proses server web sering tidak mewarisinya.
     *
     * @return array<int, string>
     */
    private static function candidateBinaries(): array
    {
        $candidates = [];

        if (PHP_OS_FAMILY === 'Windows') {
            $patterns = [];

            foreach ([getenv('LOCALAPPDATA'), getenv('USERPROFILE') ? getenv('USERPROFILE') . '\\AppData\\Local' : null] as $localAppData) {
                if ($localAppData) {
                    $patterns[] = $localAppData . '\\Programs\\Python\\Python3*\\python.exe';
                }
            }

            // Pemasangan Python per-pengguna di profil yang sama dengan lokasi proyek (mis. C:\Users\Nama\...).
            if (preg_match('#^[A-Za-z]:[\\\\/]+Users[\\\\/]+[^\\\\/]+#', base_path(), $m)) {
                $patterns[] = $m[0] . '\\AppData\\Local\\Programs\\Python\\Python3*\\python.exe';
            }

            foreach ([getenv('ProgramFiles'), getenv('ProgramW6432'), 'C:\\Program Files'] as $programFiles) {
                if ($programFiles) {
                    $patterns[] = $programFiles . '\\Python3*\\python.exe';
                }
            }
            $patterns[] = 'C:\\Python3*\\python.exe';

            foreach ($patterns as $pattern) {
                $found = glob($pattern) ?: [];
                rsort($found, SORT_NATURAL); // Python312 sebelum Python310
                foreach ($found as $path) {
                    $candidates[] = $path;
                }
            }

            $candidates[] = 'py';

            // "python3" di Windows hanyalah pintasan Microsoft Store; tidak dicoba.
            return array_values(array_unique(array_merge($candidates, ['python'])));
        }

        return ['python3', 'python'];
    }

    /**
     * Variabel lingkungan minimal agar Python dapat berjalan di Windows walau server web
     * tidak mewarisi lingkungan pengguna (tanpa SystemRoot Python gagal start).
     *
     * @return array<string, string>
     */
    public static function environment(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        $systemRoot = getenv('SystemRoot') ?: (getenv('windir') ?: 'C:\\Windows');

        return [
            'SystemRoot' => $systemRoot,
            'PATH' => (getenv('PATH') ?: '') . ';' . $systemRoot . '\\System32;' . $systemRoot,
        ];
    }
}
