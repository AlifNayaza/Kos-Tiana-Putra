<?php

namespace App\Console\Commands;

use App\Support\ProcessRunner;
use App\Support\PythonLocator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class PredictStockCommand extends Command
{
    protected $signature = 'stok:prediksi {--redetect : Abaikan cache dan deteksi ulang executable Python}';

    protected $description = 'Jalankan model Machine Learning (Python) untuk memprediksi kebutuhan stok kios & galon 7 hari ke depan (FR-13)';

    private const PYTHON_CACHE_KEY = 'stok_prediksi_python_bin';

    /** @var array<int, string> alasan tiap kandidat Python ditolak (untuk pesan error) */
    private array $detectionLog = [];

    public function handle(): int
    {
        $this->info('Prediksi kebutuhan stok (Python) - ' . config('kos.name'));

        $scriptPath = base_path('python-model/predict.py');

        if (!file_exists($scriptPath)) {
            $this->error("File skrip Python tidak ditemukan di: {$scriptPath}");

            return Command::FAILURE;
        }

        $pythonBinary = $this->resolvePythonBinary();

        if ($pythonBinary === null) {
            $this->error('Python dengan paket pandas, scikit-learn, dan pymysql tidak ditemukan.');
            foreach ($this->detectionLog as $line) {
                $this->line('  - ' . $line);
            }
            $this->warn('Pasang dependensi: pip install -r python-model/requirements.txt');
            $this->warn('Atau isi PYTHON_BIN di .env dengan path python yang benar.');

            return Command::FAILURE;
        }

        $this->line("Executable Python: <comment>{$pythonBinary}</comment>");

        $result = ProcessRunner::run(
            [$pythonBinary, $scriptPath],
            base_path(),
            PythonLocator::environment() + $this->databaseEnvironment(),
            90,
        );

        if ($result['stdout'] !== '') {
            $this->output->write($result['stdout']);
        }

        if ($result['timed_out'] || $result['exit'] !== 0) {
            // Hasil cache bisa kedaluwarsa (mis. Python dihapus); paksa deteksi ulang di percobaan berikutnya.
            Cache::forget(self::PYTHON_CACHE_KEY);

            $err = $result['timed_out']
                ? 'Proses melewati batas waktu 90 detik.'
                : trim($result['stderr'] ?: $result['stdout']);

            $this->error("Gagal mengeksekusi model prediksi Python: {$err}");

            if (str_contains($err, '2003') || str_contains($err, 'Gagal terhubung ke MySQL') || str_contains($err, 'Connection refused')) {
                $this->warn('TIPS: Pastikan service MySQL/MariaDB (port 3306) sudah aktif.');
            }

            return Command::FAILURE;
        }

        $this->newLine();
        $this->info('Prediksi stok berhasil diperbarui.');

        return Command::SUCCESS;
    }

    /**
     * Koneksi database yang sama dengan aplikasi diteruskan ke skrip Python.
     *
     * @return array<string, string>
     */
    private function databaseEnvironment(): array
    {
        $name = config('database.default');
        $cfg = config("database.connections.{$name}", []);

        $env = ['DB_CONNECTION' => (string) $name];

        if ($name === 'sqlite') {
            $env['DB_DATABASE'] = (string) ($cfg['database'] ?? '');
        } else {
            $env += [
                'DB_HOST' => (string) ($cfg['host'] ?? '127.0.0.1'),
                'DB_PORT' => (string) ($cfg['port'] ?? '3306'),
                'DB_DATABASE' => (string) ($cfg['database'] ?? ''),
                'DB_USERNAME' => (string) ($cfg['username'] ?? 'root'),
                'DB_PASSWORD' => (string) ($cfg['password'] ?? ''),
            ];
        }

        return $env;
    }

    private function resolvePythonBinary(): ?string
    {
        if ($this->option('redetect')) {
            Cache::forget(self::PYTHON_CACHE_KEY);
        }

        return PythonLocator::find(['pandas', 'sklearn', 'pymysql'], self::PYTHON_CACHE_KEY, $this->detectionLog);
    }
}
