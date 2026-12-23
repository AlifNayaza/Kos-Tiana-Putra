<?php

namespace App\Services;

use App\Support\ProcessRunner;
use App\Support\PythonLocator;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Membaca teks pada foto bukti bayar lewat python-model/read_proof.py.
 * Proses Python hanya hidup selama satu foto dibaca, jadi tidak membebani server saat tidak ada unggahan.
 */
class ProofReader
{
    /**
     * @return array<int, string>|null baris teks yang terbaca, atau null bila foto tidak dapat dibaca
     */
    public function read(string $path): ?array
    {
        $log = [];
        $python = PythonLocator::find(['rapidocr_onnxruntime'], 'bukti_bayar_python_bin', $log);

        if ($python === null) {
            Log::warning('Pembaca bukti bayar tidak aktif: paket rapidocr-onnxruntime tidak ditemukan.', $log);

            return null;
        }

        try {
            // Satu foto dibaca pada satu waktu agar beberapa unggahan bersamaan tidak menghabiskan CPU.
            $result = Cache::lock('baca-bukti-bayar', 40)->block(15, fn () => ProcessRunner::run(
                [$python, base_path('python-model/read_proof.py'), $path],
                base_path(),
                PythonLocator::environment(),
                20,
            ));
        } catch (LockTimeoutException) {
            return null;
        }

        $data = $result['exit'] === 0 ? json_decode(trim($result['stdout']), true) : null;

        if (!is_array($data['lines'] ?? null)) {
            Log::warning('Foto bukti bayar gagal dibaca.', ['exit' => $result['exit'], 'error' => mb_substr($result['stderr'], -500)]);

            return null;
        }

        return array_values(array_filter($data['lines'], 'is_string'));
    }
}
