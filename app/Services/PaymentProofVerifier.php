<?php

namespace App\Services;

use App\Models\RentBill;
use Carbon\Carbon;

/**
 * Memutuskan apakah sebuah bukti bayar cukup kuat untuk melunasi tagihan tanpa pengecekan manual.
 *
 * Semua pemeriksaan harus lolos. Satu saja gagal atau tidak terbaca, bukti masuk ke antrean pengelola.
 * Yang diperiksa adalah isi foto; kelas ini tidak dapat memastikan uang benar-benar masuk ke rekening.
 */
class PaymentProofVerifier
{
    private const MONTHS = [
        'jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
        'agu' => 8, 'ags' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10,
        'nov' => 11, 'des' => 12, 'dec' => 12,
    ];

    /**
     * @param  array<int, string>|null  $lines  teks hasil ProofReader
     * @return array{passed: bool, reference: ?string, checks: array<int, array{key: string, label: string, ok: bool, detail: string}>}
     */
    public function evaluate(RentBill $bill, ?array $lines, string $hash): array
    {
        if (empty($lines)) {
            return $this->result([$this->check('terbaca', 'Foto terbaca', false, 'Tulisan pada foto tidak terbaca')]);
        }

        $text = implode("\n", $lines);
        $paidAt = $this->findDate($text);
        $reference = $this->findReference($lines);

        // Sebagian aplikasi bank tidak mencantumkan nomor referensi; waktu transaksi sampai detik dipakai sebagai gantinya.
        if ($reference === null && $paidAt && preg_match('/\b\d{1,2}[:.]\d{2}[:.]\d{2}\b/', $text, $m)) {
            $reference = 'WAKTU' . $paidAt->format('Ymd') . preg_replace('/\D/', '', $m[0]) . '-' . $bill->amount;
        }

        return $this->result([
            $this->checkStatus($text),
            $this->checkAmount($text, $bill),
            $this->checkRecipient($text),
            $this->checkDate($paidAt, $bill),
            $this->checkReference($reference, $bill, $hash),
        ], $reference);
    }

    private function checkStatus(string $text): array
    {
        $flat = $this->letters($text);

        // Gambar dari perintah bukti:contoh hanya berlaku untuk demo.
        if (str_contains($flat, 'bukanbuktiasli') && !config('kos.demo_login')) {
            return $this->check('status', 'Transfer berhasil', false, 'Gambar contoh, bukan bukti asli');
        }

        if (preg_match('/gagal|ditolak|dibatalkan|tertunda|pending|failed|sedangdiproses|dalamproses|dijadwalkan/', $flat)) {
            return $this->check('status', 'Transfer berhasil', false, 'Status transaksi pada foto belum berhasil');
        }

        $ok = (bool) preg_match('/berhasil|sukses|success|selesai|completed/', $flat);

        return $this->check('status', 'Transfer berhasil', $ok, $ok ? 'Ada keterangan berhasil' : 'Tidak ada keterangan berhasil');
    }

    private function checkAmount(string $text, RentBill $bill): array
    {
        $amounts = $this->findAmounts($text);
        $ok = in_array((int) $bill->amount, $amounts, true);
        $rupiah = fn (int $v) => 'Rp ' . number_format($v, 0, ',', '.');

        return $this->check('nominal', 'Nominal sesuai', $ok, match (true) {
            $ok => $rupiah((int) $bill->amount),
            $amounts !== [] => 'Terbaca ' . $rupiah(max($amounts)) . ', tagihan ' . $bill->formatted_amount,
            default => 'Nominal tidak terbaca',
        });
    }

    /** Rekening tujuan (angka lengkap) atau nama penerima / nama QRIS harus milik kos. */
    private function checkRecipient(string $text): array
    {
        $pay = config('kos.payment');
        $account = preg_replace('/\D/', '', (string) $pay['account_no']);

        foreach (preg_split('/\R/', $text) as $line) {
            if (strlen($account) >= 6 && str_contains(preg_replace('/\D/', '', $line), $account)) {
                return $this->check('penerima', 'Penerima benar', true, 'Rekening ' . $pay['account_no']);
            }
        }

        $flat = $this->letters($text);
        foreach ([$pay['account_name'], $pay['qris_name']] as $name) {
            $needle = $this->letters((string) $name);
            if (strlen($needle) >= 6 && str_contains($flat, $needle)) {
                return $this->check('penerima', 'Penerima benar', true, 'Atas nama ' . $name);
            }
        }

        return $this->check('penerima', 'Penerima benar', false, 'Rekening atau nama kos tidak ditemukan pada foto');
    }

    private function checkDate(?Carbon $paidAt, RentBill $bill): array
    {
        if (!$paidAt) {
            return $this->check('tanggal', 'Tanggal wajar', false, 'Tanggal transaksi tidak terbaca');
        }

        $label = $paidAt->locale('id')->translatedFormat('d F Y');
        $earliest = $bill->due_date->copy()->subDays((int) config('kos.auto_verify.days_before_due'))->startOfDay();
        $ok = $paidAt->betweenIncluded($earliest, now()->endOfDay());

        return $this->check('tanggal', 'Tanggal wajar', $ok, $ok ? $label : "{$label} di luar masa tagihan");
    }

    private function checkReference(?string $reference, RentBill $bill, string $hash): array
    {
        $used = RentBill::whereKeyNot($bill->id)
            ->where(fn ($q) => $q->where('proof_hash', $hash)
                ->when($reference, fn ($q) => $q->orWhere('proof_reference', $reference)))
            ->exists();

        return $this->check('referensi', 'Belum pernah dipakai', !$used && $reference !== null, match (true) {
            $used => 'Bukti ini sudah dipakai untuk tagihan lain',
            $reference === null => 'Nomor referensi tidak terbaca',
            str_starts_with($reference, 'WAKTU') => 'Waktu transaksi belum pernah dipakai',
            default => "Ref. {$reference}",
        });
    }

    /** @return array<int, int> semua angka berformat uang pada teks */
    private function findAmounts(string $text): array
    {
        // "Rp 1.150.000", "IDR 1,150,000.00", "1.150.000,00", atau "Rp1150000".
        preg_match_all('/(?:rp|idr)\.?\s*(\d{4,9})(?![\d.,])|(?<![\d.,])(\d{1,3}(?:[.,]\s?\d{3})+)(?:[.,]\d{2})?(?!\d)/i', $text, $found, PREG_SET_ORDER);

        return array_values(array_unique(array_map(
            fn ($m) => (int) preg_replace('/\D/', '', $m[2] ?? '' ?: $m[1]),
            $found,
        )));
    }

    private function findDate(string $text): ?Carbon
    {
        // 23 Desember 2026, 23Des2026, 23-Dec-26
        if (preg_match('/(?<!\d)(\d{1,2})[\s\-\/.]*([a-z]{3})[a-z]*[\s\-\/.,]*(\d{4}|\d{2}(?!\d))/i', $text, $m)
            && isset(self::MONTHS[strtolower($m[2])])) {
            return $this->makeDate((int) $m[3], self::MONTHS[strtolower($m[2])], (int) $m[1]);
        }

        if (preg_match('/(?<!\d)(20\d{2})[\-\/.](\d{1,2})[\-\/.](\d{1,2})/', $text, $m)) {
            return $this->makeDate((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        if (preg_match('/(?<!\d)(\d{1,2})[\-\/](\d{1,2})[\-\/](20\d{2}|\d{2}(?!\d))/', $text, $m)) {
            return $this->makeDate((int) $m[3], (int) $m[2], (int) $m[1]);
        }

        // m-BCA hanya menulis "23/12 10:21:45": pakai tahun ini, atau tahun lalu bila hasilnya di masa depan.
        if (preg_match('/(?<!\d)(\d{1,2})\/(\d{1,2})\s*\d{2}[:.]\d{2}/', $text, $m)) {
            $date = $this->makeDate(now()->year, (int) $m[2], (int) $m[1]);

            return $date?->isAfter(now()->endOfDay()) ? $this->makeDate(now()->year - 1, (int) $m[2], (int) $m[1]) : $date;
        }

        return null;
    }

    private function makeDate(int $year, int $month, int $day): ?Carbon
    {
        $year = $year < 100 ? 2000 + $year : $year;

        return checkdate($month, $day, $year) ? Carbon::create($year, $month, $day) : null;
    }

    /** Nomor setelah kata "No. Referensi", "Ref", "RRN", "ID Transaksi", dan sejenisnya. */
    private function findReference(array $lines): ?string
    {
        $label = '/(?:ref(?:erensi|erence)?|rrn|(?:no|nomor|id|kode)\.?\s*(?:transaksi|transaction))(?![a-z])\.?\s*(?:no\.?|number|id)?\s*[:#]?/i';

        foreach ($lines as $i => $line) {
            if (!preg_match($label, $line, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            $rest = substr($line, $m[0][1] + strlen($m[0][0]));
            // Nilainya bisa berada di baris yang sama atau tepat di bawah labelnya.
            foreach ([$rest, $lines[$i + 1] ?? ''] as $candidate) {
                $value = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $candidate));
                if (strlen($value) >= 8 && preg_match_all('/\d/', $value) >= 6) {
                    return substr($value, 0, 80);
                }
            }
        }

        return null;
    }

    private function letters(string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($text));
    }

    private function check(string $key, string $label, bool $ok, string $detail): array
    {
        return compact('key', 'label', 'ok', 'detail');
    }

    private function result(array $checks, ?string $reference = null): array
    {
        return [
            'passed'    => !in_array(false, array_column($checks, 'ok'), true),
            'reference' => $reference,
            'checks'    => $checks,
        ];
    }
}
