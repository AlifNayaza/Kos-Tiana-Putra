<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Isi database dengan data demo yang mirip data asli: pesanan harian, mutasi stok,
 * belanja rutin, dan tagihan sewa bulanan. Hasilnya selalu sama untuk seed yang sama.
 *
 * Pola yang dibuat:
 * - 5 sampai 8 pesanan per hari, +2 di akhir pekan.
 * - Galon pagi sampai sore; makan siang; camilan sore; makan malam; pesanan malam (nugas).
 * - 12 hari terakhir = pekan ujian: pesanan malam (kopi, mie, roti) bertambah.
 * - Sepertiga akhir periode = musim hujan: es teh berkurang, minuman hangat dan mie kuah naik.
 * - Belanja rutin setiap Senin dan Jumat pagi; restock darurat bila stok habis.
 */
class GenerateDemoDataCommand extends Command
{
    protected $signature = 'data:demo
        {--dari= : Tanggal awal (Y-m-d). Bawaan: sehari setelah pesanan terakhir}
        {--sampai= : Tanggal dan jam akhir. Bawaan: sekarang}
        {--seed=20261217 : Angka acak tetap agar hasil selalu sama}
        {--tanpa-prediksi : Jangan jalankan model prediksi stok setelah selesai}
        {--force : Tetap jalan walau periode itu sudah berisi pesanan}';

    protected $description = 'Isi data demo realistis (pesanan, stok, tagihan) sampai hari ini agar prediksi stok punya data 30 hari';

    /** @var array<int, int> */
    private array $stock = [];

    /** @var array<int, int> */
    private array $minimum = [];

    /** @var array<string, array<int, int>> tanggal => [item_id => qty] */
    private array $sold = [];

    /** @var array<int, array<string, mixed>> */
    private array $logs = [];

    private int $restocks = 0;

    public function handle(): int
    {
        // Objek perintah bisa dipakai ulang dalam satu proses (mis. saat test), jadi kosongkan dulu.
        $this->stock = $this->minimum = $this->sold = $this->logs = [];
        $this->restocks = 0;

        $end = $this->option('sampai') ? Carbon::parse($this->option('sampai')) : now();
        $lastOrder = DB::table('orders')->max('created_at');
        $start = $this->option('dari')
            ? Carbon::parse($this->option('dari'))->startOfDay()
            : ($lastOrder ? Carbon::parse($lastOrder)->addDay()->startOfDay() : $end->copy()->subDays(59)->startOfDay());

        if ($start->gt($end)) {
            $this->info('Data pesanan sudah sampai tanggal akhir. Tidak ada yang ditambahkan.');

            return self::SUCCESS;
        }

        $existing = DB::table('orders')->whereBetween('created_at', [$start, $end])->count();
        if ($existing > 0 && ! $this->option('force')) {
            $this->error("Sudah ada {$existing} pesanan antara {$start->toDateString()} dan {$end->toDateString()}. Pakai --force untuk tetap menambah.");

            return self::FAILURE;
        }

        $tenants = DB::table('tenant_profiles as t')
            ->join('rooms as r', 'r.id', '=', 't.room_id')
            ->where('t.is_active', true)
            ->orderBy('r.room_number')
            ->get(['t.id as tenant_id', 't.user_id', 'r.id as room_id', 'r.room_number', 'r.monthly_price']);
        $items = DB::table('catalog_items')->whereNull('deleted_at')->where('is_available', true)->get();

        if ($tenants->isEmpty() || $items->isEmpty()) {
            $this->error('Butuh minimal satu penghuni aktif dan satu barang katalog aktif.');

            return self::FAILURE;
        }

        mt_srand((int) $this->option('seed'));
        foreach ($items as $item) {
            $this->stock[$item->id] = (int) $item->stock;
            $this->minimum[$item->id] = (int) $item->minimum_stock;
        }

        $menu = $this->buildMenu($items);
        $pengelolaId = DB::table('users')->where('role', 'pengelola')->value('id');
        $petugasIds = DB::table('users')->where('role', 'petugas')->pluck('id')->all() ?: [null];

        $totalDays = max(1, $start->diffInDays($end));
        $examStart = $end->copy()->subDays(12)->startOfDay();
        $rainyStart = $start->copy()->addDays((int) floor($totalDays * 2 / 3));

        $orderCount = 0;
        $lineCount = 0;

        DB::transaction(function () use ($start, $end, $tenants, $menu, $pengelolaId, $petugasIds, $examStart, $rainyStart, &$orderCount, &$lineCount) {
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $exam = $day->gte($examStart);
                $rainy = $day->gte($rainyStart);

                if (in_array($day->dayOfWeek, [Carbon::MONDAY, Carbon::FRIDAY], true)) {
                    $at = $day->copy()->setTime(7, mt_rand(10, 50));
                    if ($at->lte($end)) {
                        $label = $day->dayOfWeek === Carbon::MONDAY ? 'Senin' : 'Jumat';
                        foreach (array_keys($this->stock) as $id) {
                            if ($this->stock[$id] < $this->minimum[$id] * 2) {
                                $this->restock($id, $at, "Belanja rutin {$label} ke pasar/agen", $pengelolaId);
                            }
                        }
                    }
                }

                $orders = [];
                $count = mt_rand(5, 8) + ($day->isWeekend() ? 2 : 0) + ($exam ? 2 : 0);
                for ($k = 0; $k < $count; $k++) {
                    $order = $this->makeOrder($day, $menu, $exam, $rainy);
                    if ($order !== null && $order['time']->lte($end)) {
                        $orders[] = $order;
                    }
                }
                usort($orders, fn ($a, $b) => $a['time'] <=> $b['time']);

                $seq = (int) DB::table('orders')->where('order_code', 'like', 'ORD-' . $day->format('Ymd') . '-%')->count();
                foreach ($orders as $order) {
                    $lineCount += $this->storeOrder($order, $tenants[mt_rand(0, $tenants->count() - 1)], $petugasIds, ++$seq, $pengelolaId);
                    $orderCount++;
                }
            }

            $this->markSpoiledItem($menu, $end, $petugasIds[0] ?? $pengelolaId);

            usort($this->logs, fn ($a, $b) => strcmp($a['created_at'], $b['created_at']));
            foreach (array_chunk($this->logs, 200) as $chunk) {
                DB::table('stock_logs')->insert($chunk);
            }
            foreach ($this->stock as $id => $qty) {
                DB::table('catalog_items')->where('id', $id)->update(['stock' => $qty, 'updated_at' => $end]);
            }
        });

        $bills = $this->createBills($tenants, $start, $end, $pengelolaId);

        $this->info("Selesai: {$orderCount} pesanan ({$lineCount} baris barang), {$this->restocks} kali restock, {$bills} tagihan baru.");
        $this->line("Periode: {$start->toDateString()} sampai {$end->format('Y-m-d H:i')}.");

        $this->call('tagihan:tandai-menunggak');
        if (! $this->option('tanpa-prediksi')) {
            $this->call('stok:prediksi');
        }

        return self::SUCCESS;
    }

    /**
     * Kelompokkan katalog menurut kebiasaan pesan. Nama barang asli dipakai bila ada;
     * bila tidak ada, kelompok memakai semua barang dari kategori yang sama.
     */
    private function buildMenu(Collection $items): array
    {
        $find = function (array $needles, string $category) use ($items): array {
            $hit = $items->filter(function ($item) use ($needles) {
                foreach ($needles as $needle) {
                    if (stripos($item->name, $needle) !== false) {
                        return true;
                    }
                }

                return false;
            })->values()->all();

            return $hit ?: $items->where('category', $category)->values()->all();
        };

        return [
            'galon'     => $items->where('category', 'galon')->values()->all(),
            'lunch'     => $find(['Nasi Goreng', 'Nasi Telur', 'Indomie Goreng', 'Magelangan'], 'makanan'),
            'dinner'    => $find(['Nasi Goreng', 'Magelangan', 'Indomie Kuah', 'Indomie Goreng', 'Nasi Telur'], 'makanan'),
            'soup'      => $find(['Indomie Kuah'], 'makanan'),
            'snack'     => $find(['Roti Bakar', 'Milo', 'Nutrisari', 'Es Teh'], 'minuman'),
            'night'     => $find(['Indomie Goreng', 'Kopi', 'Roti Bakar'], 'makanan'),
            'coffee'    => $find(['Kopi'], 'minuman'),
            'iced_tea'  => $find(['Es Teh'], 'minuman'),
            'warm'      => $find(['Nutrisari', 'Milo'], 'minuman'),
            'spoilable' => $find(['Roti Bakar'], 'makanan'),
        ];
    }

    private function makeOrder(Carbon $day, array $menu, bool $exam, bool $rainy): ?array
    {
        $pick = fn (array $list) => $list ? $list[mt_rand(0, count($list) - 1)] : null;
        $chance = fn (int $pct) => mt_rand(1, 100) <= $pct;
        $roll = mt_rand(1, 100);
        $lines = [];
        $type = 'regular';
        $notes = null;

        if ($roll <= 15 && $menu['galon']) {
            $type = 'quick_galon';
            $hour = mt_rand(8, 16);
            $lines[] = [$pick($menu['galon']), $chance(80) ? 1 : 2, $pick(['Tolong bantu pasangkan ke dispenser', null, 'Taruh depan pintu saja'])];
            $notes = 'Tolong antar ke kamar, terima kasih';
        } elseif ($roll <= 38) {
            $hour = mt_rand(11, 13);
            $lines[] = [$pick($menu['lunch']), 1, $pick(['Pedas sedang', 'Jangan pakai mentimun', null])];
            if ($chance($rainy ? 60 : 80)) {
                $drink = $rainy && $chance(35) ? $pick($menu['warm']) : $pick(array_merge($menu['iced_tea'], $menu['iced_tea'], $menu['warm']));
                $lines[] = [$drink, $chance(75) ? 1 : 2, $pick(['Es batu banyak', null, 'Gula sedikit'])];
            }
        } elseif ($roll <= 50) {
            $hour = mt_rand(15, 17);
            $lines[] = [$pick($menu['snack']), 1, null];
        } elseif ($roll <= ($exam ? 58 : 70)) {
            $hour = mt_rand(18, 20);
            $dinner = $rainy ? array_merge($menu['dinner'], $menu['soup']) : $menu['dinner'];
            $lines[] = [$pick($dinner), 1, $pick(['Telur setengah matang', 'Pedas gurih', null])];
            if ($chance($rainy ? 55 : 75)) {
                $lines[] = [$pick($menu['iced_tea']), 1, null];
            }
        } else {
            $hour = $chance(65) ? mt_rand(21, 23) : 0;
            $favourite = $pick(array_merge($menu['night'], $menu['coffee']));
            $lines[] = [$favourite, 1, $exam ? 'Teman belajar ujian' : 'Teman nugas'];
            $coffee = $pick($menu['coffee']);
            if ($coffee && $favourite && $favourite->id !== $coffee->id && $chance(70)) {
                $lines[] = [$coffee, 1, 'Jangan terlalu manis'];
            }
        }

        $lines = array_values(array_filter($lines, fn ($line) => $line[0] !== null));
        if (! $lines) {
            return null;
        }

        return [
            'time'  => $day->copy()->setTime($hour, mt_rand(0, 59), mt_rand(0, 59)),
            'type'  => $type,
            'notes' => $notes,
            'lines' => $lines,
        ];
    }

    private function storeOrder(array $order, object $tenant, array $petugasIds, int $seq, ?int $pengelolaId): int
    {
        $time = $order['time'];
        $done = $time->copy()->addMinutes(mt_rand(10, 26));
        $code = sprintf('ORD-%s-%04d', $time->format('Ymd'), $seq);
        while (DB::table('orders')->where('order_code', $code)->exists()) {
            $code = sprintf('ORD-%s-%04d', $time->format('Ymd'), ++$seq);
        }

        $orderId = DB::table('orders')->insertGetId([
            'order_code'     => $code,
            'user_id'        => $tenant->user_id,
            'room_number'    => $tenant->room_number,
            'order_type'     => $order['type'],
            'total_amount'   => 0,
            'status'         => 'selesai',
            'payment_status' => 'lunas',
            'payment_method' => mt_rand(1, 100) <= 58 ? 'Tunai / Bayar di Kamar' : 'QRIS',
            'notes'          => $order['notes'],
            'processed_by'   => $petugasIds[mt_rand(0, count($petugasIds) - 1)],
            'completed_at'   => $done,
            'created_at'     => $time,
            'updated_at'     => $done,
        ]);

        $total = 0;
        foreach ($order['lines'] as [$item, $qty, $note]) {
            if ($this->stock[$item->id] < $qty) {
                $this->restock($item->id, $time->copy()->subMinutes(mt_rand(20, 90)), 'Restock darurat, stok habis sebelum jadwal belanja', $pengelolaId);
            }

            $before = $this->stock[$item->id];
            $this->stock[$item->id] -= $qty;
            $subtotal = $qty * $item->price;
            $total += $subtotal;

            DB::table('order_items')->insert([
                'order_id'        => $orderId,
                'catalog_item_id' => $item->id,
                'item_name'       => $item->name,
                'quantity'        => $qty,
                'unit_price'      => $item->price,
                'subtotal'        => $subtotal,
                'notes'           => $note,
                'created_at'      => $time,
                'updated_at'      => $time,
            ]);

            $this->log($item->id, $tenant->user_id, 'out', $qty, $before, 'order', $orderId, "Pesanan #{$code} oleh {$tenant->room_number}", $time);
            $date = $time->toDateString();
            $this->sold[$date][$item->id] = ($this->sold[$date][$item->id] ?? 0) + $qty;
        }

        DB::table('orders')->where('id', $orderId)->update(['total_amount' => $total]);

        return count($order['lines']);
    }

    /**
     * Isi stok sampai cadangan minimum + perkiraan 5 hari (dari penjualan 7 hari terakhir), dibulatkan ke kelipatan 5.
     */
    private function restock(int $itemId, Carbon $at, string $note, ?int $userId): void
    {
        $sold7 = 0;
        for ($d = 1; $d <= 7; $d++) {
            $sold7 += $this->sold[$at->copy()->subDays($d)->toDateString()][$itemId] ?? 0;
        }

        $target = (int) (ceil(($this->minimum[$itemId] + ceil($sold7 * 5 / 7) + 4) / 5) * 5);
        if ($this->stock[$itemId] >= $target) {
            return;
        }

        $before = $this->stock[$itemId];
        $this->stock[$itemId] = $target;
        $this->log($itemId, $userId, 'in', $target - $before, $before, 'manual_restock', null, $note, $at);
        $this->restocks++;
    }

    /**
     * Satu kejadian nyata di hari terakhir: sebagian roti berjamur dibuang, stok turun ke batas minimum.
     */
    private function markSpoiledItem(array $menu, Carbon $end, ?int $userId): void
    {
        $item = $menu['spoilable'][0] ?? null;
        if (! $item) {
            return;
        }

        $qty = $this->stock[$item->id] - $this->minimum[$item->id];
        $at = $end->copy()->setTime(7, 40);
        if ($qty <= 0 || $at->gt($end)) {
            return;
        }

        $before = $this->stock[$item->id];
        $this->stock[$item->id] -= $qty;
        $this->log($item->id, $userId, 'out', $qty, $before, 'stock_damage', null, 'Bahan berjamur karena lembap (musim hujan), dibuang', $at);
    }

    private function log(int $itemId, ?int $userId, string $type, int $qty, int $before, string $refType, ?int $refId, string $note, Carbon $at): void
    {
        $this->logs[] = [
            'catalog_item_id' => $itemId,
            'user_id'         => $userId,
            'type'            => $type,
            'quantity'        => $qty,
            'before_stock'    => $before,
            'after_stock'     => $type === 'in' ? $before + $qty : $before - $qty,
            'reference_type'  => $refType,
            'reference_id'    => $refId,
            'notes'           => $note,
            'created_at'      => $at->toDateTimeString(),
            'updated_at'      => $at->toDateTimeString(),
        ];
    }

    /**
     * Tagihan sewa untuk setiap bulan dalam periode (terbit tanggal 1, jatuh tempo tanggal 10).
     * Penghuni terakhir menunggak tiap bulan; di bulan terakhir ada satu penghuni lagi yang belum bayar.
     */
    private function createBills(Collection $tenants, Carbon $start, Carbon $end, ?int $pengelolaId): int
    {
        $months = [];
        for ($m = $start->copy()->startOfMonth(); $m->lte($end); $m->addMonth()) {
            if ($m->copy()->setTime(6, 0)->lte($end)) {
                $months[] = $m->copy();
            }
        }

        $created = 0;
        $lastIndex = count($months) - 1;
        foreach ($months as $i => $month) {
            $issued = $month->copy()->setTime(6, 0);
            $due = $month->copy()->day(10);
            $unpaidRooms = [$tenants->last()->room_number];
            if ($i === $lastIndex && $end->gt($due) && $tenants->count() > 1) {
                $unpaidRooms[] = $tenants->first()->room_number;
            }

            foreach ($tenants as $tenant) {
                $exists = DB::table('rent_bills')->where('tenant_profile_id', $tenant->tenant_id)
                    ->where('year', $month->year)->where('month', $month->month)->exists();
                if ($exists) {
                    continue;
                }

                $paid = ! in_array($tenant->room_number, $unpaidRooms, true);
                $paidAt = $due->copy()->subDays(mt_rand(1, 8));
                if ($paidAt->gt($end)) {
                    $paid = false;
                }

                DB::table('rent_bills')->insert([
                    'bill_code'         => sprintf('TAG-%d%02d-%s', $month->year, $month->month, str_replace('Kamar ', '', $tenant->room_number)),
                    'tenant_profile_id' => $tenant->tenant_id,
                    'room_id'           => $tenant->room_id,
                    'month'             => $month->month,
                    'year'              => $month->year,
                    'amount'            => $tenant->monthly_price,
                    'due_date'          => $due->toDateString(),
                    'status'            => $paid ? 'lunas' : 'menunggu',
                    'payment_date'      => $paid ? $paidAt : null,
                    'payment_method'    => $paid ? ['Transfer BCA', 'Transfer BCA', 'QRIS', 'Tunai'][mt_rand(0, 3)] : null,
                    'confirmed_by'      => $paid ? $pengelolaId : null,
                    'notes'             => $paid ? 'Lunas terverifikasi tepat waktu' : 'Tagihan sewa bulanan otomatis',
                    'created_at'        => $issued,
                    'updated_at'        => $paid ? $paidAt : $issued,
                ]);

                DB::table('notifications')->insert([
                    'user_id'    => $tenant->user_id,
                    'title'      => 'Tagihan Sewa Bulan ' . $month->locale('id')->translatedFormat('F Y') . ' Terbit',
                    'message'    => 'Tagihan sewa kamar Anda sebesar Rp ' . number_format($tenant->monthly_price, 0, ',', '.') . ' telah terbit. Jatuh tempo: ' . $due->format('d M Y') . '.',
                    'type'       => 'rent',
                    'action_url' => '/penghuni/tagihan',
                    'is_read'    => $paid,
                    'read_at'    => $paid ? $issued->copy()->addHours(5) : null,
                    'created_at' => $issued,
                    'updated_at' => $issued,
                ]);
                $created++;
            }
        }

        return $created;
    }
}
