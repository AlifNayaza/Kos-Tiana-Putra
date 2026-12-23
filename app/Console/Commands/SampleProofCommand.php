<?php

namespace App\Console\Commands;

use App\Models\RentBill;
use App\Support\ProcessRunner;
use App\Support\PythonLocator;
use Illuminate\Console\Command;

class SampleProofCommand extends Command
{
    protected $signature = 'bukti:contoh
        {kamar : Nomor kamar, misalnya A-04}
        {--nominal= : Nominal pada bukti (bawaan: sama dengan tagihan). Isi angka lain untuk mencoba bukti yang ditolak}
        {--ke= : Folder keluaran (bawaan: storage/app/private/contoh-bukti)}';

    protected $description = 'Buat gambar bukti transfer CONTOH untuk mencoba verifikasi otomatis (hanya saat login demo aktif)';

    public function handle(): int
    {
        if (!config('kos.demo_login')) {
            $this->error('Perintah ini hanya untuk demo. Aktifkan lewat APP_ENV=local atau KOS_DEMO_LOGIN=true.');

            return self::FAILURE;
        }

        $bill = RentBill::where('status', '!=', 'lunas')
            ->whereHas('room', fn ($q) => $q->where('room_number', 'like', '%' . $this->argument('kamar')))
            ->latest('due_date')
            ->first();

        if (!$bill) {
            $this->error("Tidak ada tagihan yang belum lunas untuk kamar {$this->argument('kamar')}.");

            return self::FAILURE;
        }

        $python = PythonLocator::find(['PIL'], 'contoh_bukti_python_bin');
        if (!$python) {
            $this->error('Python dengan paket Pillow tidak ditemukan. Jalankan: pip install -r python-model/requirements.txt');

            return self::FAILURE;
        }

        $dir = $this->option('ke') ?: storage_path('app/private/contoh-bukti');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pay = config('kos.payment');
        $amount = 'Rp ' . number_format((int) ($this->option('nominal') ?: $bill->amount), 0, ',', '.');
        $file = $dir . DIRECTORY_SEPARATOR . 'contoh-' . $bill->bill_code . ($this->option('nominal') ? '-nominal-beda' : '') . '.png';

        $result = ProcessRunner::run([$python, base_path('python-model/sample_proof.py'), $file, json_encode([
            'title'  => 'Transfer Berhasil',
            'amount' => $amount,
            'rows'   => [
                ['Tanggal', now()->locale('id')->translatedFormat('d F Y H:i')],
                ['Bank tujuan', $pay['bank_name']],
                ['Rekening tujuan', $pay['account_no']],
                ['Nama penerima', strtoupper($pay['account_name'])],
                ['Nominal', $amount],
                ['No. Referensi', 'CTH' . now()->format('ymdHis') . random_int(100, 999)],
            ],
        ])], base_path(), PythonLocator::environment(), 30);

        if ($result['exit'] !== 0) {
            $this->error('Gambar gagal dibuat: ' . trim($result['stderr']));

            return self::FAILURE;
        }

        $this->info("Bukti contoh untuk {$bill->bill_code} ({$amount}):");
        $this->line($file);

        return self::SUCCESS;
    }
}
