@extends('layouts.app')

@section('page_title', 'Ringkasan Kos')
@section('page_subtitle', 'Kondisi pendapatan, hunian, pesanan, dan stok hari ini')
@section('no_page_band', '1')

@section('content')
@php
    $hour = (int) now()->format('H');
    $greeting = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
    // Lewati gelar/singkatan berakhiran titik ("H.", "Dr.") saat menyapa
    $nameParts = array_values(array_filter(explode(' ', trim(Auth::user()->name)), fn ($w) => $w !== '' && !str_ends_with($w, '.')));
    $firstName = $nameParts[0] ?? 'Pengelola';
    $monthName = now()->translatedFormat('F');
    $rp = fn ($v) => 'Rp ' . number_format((int) $v, 0, ',', '.');
    $short = fn ($roomNumber) => trim(str_replace('Kamar', '', $roomNumber));

    $overdueOther = $overdueBills->reject(fn ($b) => $b->month === now()->month && $b->year === now()->year);
    $unpaidTotal = $pendingRentThisMonth + $overdueOther->sum('amount');
    $overdueRoomIds = $overdueBills->pluck('room_id')->flip();
    $unbilled = $rooms->filter(fn ($r) => $r->activeTenantProfile && !$currentBills->has($r->id))->count();
    $occ = round(($occupiedRoomsCount / max($roomsCount, 1)) * 100);

    // Daftar "Perlu ditindak": setiap baris punya satu tombol yang langsung membawa ke tempat kerjanya.
    $agenda = [];
    if ($overdueBills->isNotEmpty()) {
        $agenda[] = [
            'tone' => 'alert',
            'title' => $overdueBills->count() . ' tagihan lewat jatuh tempo',
            'detail' => $overdueBills->take(3)->map(fn ($b) => $short($b->room->room_number) . ' ' . (Str::of($b->tenantProfile->user->name ?? '')->before(' ')))->join(', ')
                . ($overdueBills->count() > 3 ? ' +' . ($overdueBills->count() - 3) : '') . ' · ' . $rp($overdueBills->sum('amount')),
            'action' => 'Tagih', 'url' => route('pengelola.tagihan.index', ['month' => 'semua', 'year' => 'semua', 'status' => 'jatuh_tempo']),
        ];
    }
    if ($verifyCount > 0) {
        $agenda[] = [
            'tone' => 'process',
            'title' => $verifyCount . ' bukti transfer perlu dicek',
            'detail' => 'Sistem menemukan yang tidak cocok. Lihat alasannya, lalu putuskan.',
            'action' => 'Cek bukti', 'url' => route('pengelola.tagihan.index', ['month' => 'semua', 'year' => 'semua', 'status' => 'periksa']),
        ];
    }
    if ($unbilled > 0) {
        $agenda[] = [
            'tone' => 'wait',
            'title' => "Tagihan {$monthName} belum terbit untuk {$unbilled} kamar",
            'detail' => 'Terbitkan sekaligus untuk semua penghuni aktif.',
            'action' => 'Terbitkan', 'url' => route('pengelola.tagihan.index', ['baru' => 1]),
        ];
    }
    if ($stockAlerts->isNotEmpty()) {
        $agenda[] = [
            'tone' => 'wait',
            'title' => $stockAlerts->count() . ' barang kios hampir habis',
            'detail' => $stockAlerts->take(3)->map(fn ($i) => "{$i->name} ({$i->stock})")->join(', ') . ($stockAlerts->count() > 3 ? ' +' . ($stockAlerts->count() - 3) : ''),
            'action' => 'Rencana belanja', 'url' => route('pengelola.prediksi.index'),
        ];
    }
    $urgent = count($agenda);
    if ($availableRoomsCount > 0) {
        $agenda[] = [
            'tone' => 'brand',
            'title' => $availableRoomsCount . ' kamar kosong siap diisi',
            'detail' => $rooms->where('status', 'tersedia')->map(fn ($r) => $short($r->room_number))->join(', '),
            'action' => 'Daftarkan', 'url' => route('pengelola.penghuni.index', ['baru' => 1]),
        ];
    }

    // Status pintu di denah
    $roomState = function ($room) use ($currentBills, $overdueRoomIds) {
        if ($room->status === 'perbaikan') return 'perbaikan';
        if (!$room->activeTenantProfile) return 'kosong';
        if ($overdueRoomIds->has($room->id)) return 'menunggak';
        $bill = $currentBills->get($room->id);
        if (!$bill) return 'belum';
        if ($bill->status === 'lunas') return 'lunas';
        return $bill->payment_proof ? 'cek' : 'menunggu';
    };
    // Warna pintu = status sewa. Tulisan statusnya selalu ada di pintu, jadi tidak bergantung pada warna.
    $stateStyle = [
        'menunggak' => ['label' => 'Menunggak',     'short' => 'Telat', 'door' => 'bg-alert text-white border-ink'],
        'cek'       => ['label' => 'Cek bukti',     'door' => 'bg-process text-white border-ink'],
        'menunggu'  => ['label' => 'Belum bayar',   'short' => 'Belum', 'door' => 'bg-ochre text-ink border-ink'],
        'belum'     => ['label' => 'Belum ditagih', 'short' => 'Belum', 'door' => 'bg-canvas text-ink border-ink'],
        'lunas'     => ['label' => 'Lunas',         'door' => 'bg-done text-white border-ink'],
        'kosong'    => ['label' => 'Kosong',        'door' => 'bg-surface text-ink border-dashed border-ink-faint'],
        'perbaikan' => ['label' => 'Perbaikan',     'door' => 'room-hatch text-ink border-ink-faint'],
    ];
    $stateCounts = $rooms->map($roomState)->countBy();
    $blocks = $rooms->groupBy(fn ($r) => Str::of($short($r->room_number))->substr(0, 1)->upper()->value())->sortKeysDesc();
@endphp

<div class="space-y-8 xl:space-y-10">

    <!-- 1. Sapaan singkat: jumlah hal yang perlu ditindak -->
    <section>
        <h1 class="text-ink">Selamat {{ $greeting }}, {{ $firstName }}</h1>
        <p class="mt-1.5 text-base text-ink-soft">
            @if($urgent > 0)
                Ada <b class="text-ink">{{ $urgent }} hal</b> yang perlu ditindak hari ini.
            @else
                Semua beres hari ini. Tidak ada tagihan tertunggak maupun stok yang menipis.
            @endif
        </p>
    </section>

    <!-- 2. Tampak depan kos + yang perlu ditindak + kuitansi kas -->
    <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] gap-6 xl:gap-8 items-start">
        <section aria-labelledby="denah-title" class="order-2 xl:order-1">
            <div class="rumah-atap" aria-hidden="true"></div>
            <div class="rumah-dinding">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-3 sm:px-5 pt-4">
                    <h2 id="denah-title" class="text-xl font-extrabold text-ink">{{ $occupiedRoomsCount }} dari {{ $roomsCount }} kamar terisi</h2>
                    <a href="{{ route('pengelola.kamar.index') }}" class="text-sm font-semibold text-brand underline underline-offset-4">Kelola kamar</a>
                </div>
                @foreach($blocks as $block => $blockRooms)
                    <div class="px-2 sm:px-5 pt-4">
                        <p class="mb-1.5 text-xs font-semibold text-ink-soft">Blok {{ $block }}</p>
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-4">
                            @foreach($blockRooms as $room)
                                @php
                                    $state = $roomState($room);
                                    $st = $stateStyle[$state];
                                    $tenantName = $room->activeTenantProfile?->user?->name;
                                    $href = in_array($state, ['menunggak', 'menunggu', 'cek'])
                                        ? route('pengelola.tagihan.index', ['month' => 'semua', 'year' => 'semua', 'q' => $short($room->room_number)])
                                        : ($state === 'kosong' ? route('pengelola.penghuni.index', ['baru' => 1]) : route('pengelola.kamar.index'));
                                @endphp
                                <a href="{{ $href }}" title="{{ $room->room_number }}, {{ $st['label'] }}{{ $tenantName ? ', ' . $tenantName : '' }}"
                                   class="room-door relative flex flex-col items-center text-center rounded-t border-2 border-b-0 px-0.5 pt-2.5 pb-2 min-h-[7.25rem] sm:min-h-[9rem] {{ $st['door'] }}">
                                    <span class="rounded-sm bg-white px-1.5 font-display text-xs sm:text-sm font-extrabold leading-5 text-ink border border-ink">{{ $short($room->room_number) }}</span>
                                    <span class="mt-2 w-full px-0.5 text-xs sm:text-sm font-bold leading-tight truncate">{{ $tenantName ? Str::of($tenantName)->before(' ') : '' }}</span>
                                    <span class="absolute right-1 sm:right-2 top-[58%] w-1.5 h-3.5 rounded-sm bg-ink/70" aria-hidden="true"></span>
                                    <span class="mt-auto text-2xs sm:text-xs font-semibold leading-tight"><span class="sm:hidden" aria-hidden="true">{{ $st['short'] ?? $st['label'] }}</span><span class="sr-only sm:not-sr-only">{{ $st['label'] }}</span></span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <div class="rumah-lantai" aria-hidden="true"></div>
                @endforeach
            </div>
            <div class="tegel h-8" style="--ubin: 32px" aria-hidden="true"></div>
        </section>

        <div class="contents xl:block xl:order-2 xl:space-y-8">
        <section aria-labelledby="todo-title" class="order-1">
            <h2 id="todo-title" class="text-xl font-extrabold text-ink pb-3 border-b-2 border-ink">Perlu ditindak</h2>
            <ul class="divide-y divide-line border-b border-line" role="list">
                @forelse($agenda as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="group block py-3.5">
                            <span class="flex items-baseline justify-between gap-3">
                                <span class="text-base font-bold leading-snug {{ $item['tone'] === 'alert' ? 'text-alert' : 'text-ink' }}">{{ $item['title'] }}</span>
                                <span class="shrink-0 text-sm font-bold text-brand underline underline-offset-4 decoration-2 decoration-ochre group-hover:bg-ochre group-hover:text-ink">{{ $item['action'] }}</span>
                            </span>
                            <span class="mt-1 block text-sm text-ink-soft">{{ $item['detail'] }}</span>
                        </a>
                    </li>
                @empty
                    <li class="py-4 text-sm text-ink-soft"><b class="text-ink">Tidak ada pekerjaan tertunda.</b> Tagihan, stok, dan kamar aman.</li>
                @endforelse
            </ul>
        </section>

        <section aria-labelledby="kas-title" class="order-3 sobek bg-surface border border-line px-5 pt-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="kas-title" class="text-xl font-extrabold text-ink">Buku kas {{ $monthName }}</h2>
                <a href="{{ route('pengelola.laporan.index') }}" class="text-sm font-semibold text-brand underline underline-offset-4">Laporan</a>
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                @foreach([['Sewa masuk', $rentIncomeThisMonth], ['Kios dan galon', $serviceSalesThisMonth]] as [$label, $amount])
                    <div class="flex items-baseline gap-2">
                        <dt class="flex flex-1 items-baseline gap-2 text-ink-soft">{{ $label }}<span class="ledger-dots" aria-hidden="true"></span></dt>
                        <dd class="font-semibold tabular-nums text-ink">{{ $rp($amount) }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-4 pt-3 border-t-2 border-ink">
                <p class="text-sm font-semibold text-ink">Total masuk</p>
                <p class="font-display text-3xl font-extrabold text-ink tabular-nums whitespace-nowrap">{{ $rp($totalIncomeThisMonth) }}</p>
            </div>
            <p class="mt-3 text-sm {{ $unpaidTotal > 0 ? 'text-alert' : 'text-done' }}">
                @if($unpaidTotal > 0)
                    <a href="{{ route('pengelola.tagihan.index', ['month' => 'semua', 'year' => 'semua', 'status' => 'jatuh_tempo']) }}" class="font-semibold underline underline-offset-4">Belum dibayar {{ $rp($unpaidTotal) }}</a>{{ $overdueOther->isNotEmpty() ? ', termasuk tunggakan bulan lalu.' : '.' }}
                @else
                    <b>Tidak ada tunggakan.</b>
                @endif
            </p>
        </section>
        </div>
    </div>

    <!-- 3. Pesanan terbaru + belanja kios -->
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)] gap-6 xl:gap-8 items-start">
        <section aria-labelledby="order-title">
            <div class="flex items-baseline justify-between gap-3 pb-3 border-b-2 border-ink">
                <h2 id="order-title" class="text-xl font-extrabold text-ink">Pesanan kios terbaru</h2>
                <p class="text-sm text-ink-soft">{{ $activeOrdersCount }} sedang diproses</p>
            </div>
            <ul class="divide-y divide-line border-b border-line" role="list">
                @forelse($recentOrders as $order)
                    <li class="py-3 items-center gap-3 sm:gap-4 {{ $loop->index >= 4 ? 'hidden sm:flex' : 'flex' }}">
                        <x-key-tag :room="$order->room_number" class="text-sm" style="--lubang: var(--color-canvas)" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-ink truncate">{{ $order->items->pluck('item_name')->join(', ') }}</p>
                            <p class="text-xs text-ink-soft truncate">{{ $order->created_at->diffForHumans() }}, {{ $order->payment_method }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-ink tabular-nums whitespace-nowrap">{{ $order->formatted_total }}</p>
                            <x-status-badge :status="$order->status" :label="$order->status_badge['label']" class="mt-0.5" />
                        </div>
                    </li>
                @empty
                    <li class="py-8 text-center text-ink-soft text-sm">Belum ada pesanan.</li>
                @endforelse
            </ul>
        </section>

        <section aria-labelledby="shop-title">
            <div class="flex items-baseline justify-between gap-3 pb-3 border-b-2 border-ink">
                <h2 id="shop-title" class="text-xl font-extrabold text-ink">Belanja kios</h2>
                <a href="{{ route('pengelola.prediksi.index') }}" class="text-sm font-semibold text-brand underline underline-offset-4">Rincian</a>
            </div>
            @php $restockItems = $predictions->filter(fn ($p) => $p->recommended_restock_qty > 0)->take(5); @endphp
            <ul class="divide-y divide-line border-b border-line" role="list">
                @forelse($restockItems as $pred)
                    <li class="flex items-center gap-3 py-3">
                        @if($pred->catalogItem)<x-foto :src="$pred->catalogItem->image_url" sizes="44px" width="44" height="44" loading="lazy" class="w-11 h-11 rounded object-cover" />@endif
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-ink leading-snug">{{ $pred->catalogItem->name ?? 'Item' }}</p>
                            <p class="text-xs {{ $pred->status === 'kritis' ? 'text-alert font-semibold' : 'text-ink-soft' }}">Sisa {{ $pred->current_stock }}, cukup sekitar {{ $pred->days_of_supply }} hari</p>
                        </div>
                        <span class="font-display text-lg font-extrabold text-ink tabular-nums shrink-0"><span class="sr-only">Beli </span>+{{ $pred->recommended_restock_qty }}</span>
                    </li>
                @empty
                    <li class="py-4 text-sm text-done font-semibold">Stok kios aman untuk 7 hari ke depan.</li>
                @endforelse
            </ul>
        </section>

    </div>

    <!-- 4. Tren pemasukan -->
        <section aria-labelledby="trend-title">
            <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 pb-3 border-b-2 border-ink">
                <h2 id="trend-title" class="text-xl font-extrabold text-ink">Pemasukan 6 bulan terakhir</h2>
                <div class="flex items-center gap-4 text-sm text-ink-soft">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-[#2f62cf]"></span>Sewa</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-[#c77f00]"></span>Kios dan galon</span>
                </div>
            </div>
            <div class="mt-4 relative h-48 sm:h-60 w-full">
                <canvas id="revenueTrendChart" role="img" aria-label="Grafik batang pemasukan sewa kamar dan penjualan kios selama enam bulan terakhir"></canvas>
            </div>
        </section>
</div>
@endsection

@push('scripts')
@include('layouts.partials.charts-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('revenueTrendChart');
    if (!ctx) return;

    const labels = {!! json_encode($chartLabels) !!};
    const rentData = {!! json_encode($rentSeries) !!};
    const salesData = {!! json_encode($salesSeries) !!};

    whenChartVisible(ctx, function () {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Sewa Kamar',
                    data: rentData,
                    backgroundColor: '#2f62cf',
                    borderRadius: 2,
                    maxBarThickness: 28,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7
                },
                {
                    label: 'Kios & Galon',
                    data: salesData,
                    backgroundColor: '#c77f00',
                    borderRadius: 2,
                    maxBarThickness: 28,
                    barPercentage: 0.6,
                    categoryPercentage: 0.7
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.parsed.y !== null) {
                                label += 'Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
                            }
                            return label;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 12
                        },
                        color: '#434f66',
                        maxRotation: 0,
                        autoSkip: true,
                        callback: function (value) {
                            const label = this.getLabelForValue(value);
                            return window.innerWidth < 640 ? String(label).split(' ')[0] : label;
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#ccd5e1',
                        lineWidth: 1
                    },
                    ticks: {
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 11
                        },
                        color: '#434f66',
                        maxTicksLimit: 5,
                        callback: function (value) {
                            if (value >= 1000000) {
                                return (value / 1000000).toFixed(value % 1000000 ? 1 : 0) + ' jt';
                            }
                            return (value / 1000).toFixed(0) + ' rb';
                        }
                    }
                }
            }
        }
    });
    });
});
</script>
@endpush
