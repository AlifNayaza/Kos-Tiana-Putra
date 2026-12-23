@extends('layouts.app')

@section('page_title', 'Laporan')
@section('page_subtitle', 'Pemasukan sewa dan penjualan kios per bulan, beserta menu terlaris')

@section('content')
<div class="space-y-6">

    <!-- Filter Header (Periode Bulan & Tahun) -->
    <div class="bg-surface p-4 sm:p-5 rounded-2xl border border-line shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-sm font-bold text-ink">
                Periode Laporan: {{ \Carbon\Carbon::create(null, $selectedMonth)->translatedFormat('F') }} {{ $selectedYear }}
            </h3>
            <p class="text-xs text-ink-soft">Pilih bulan dan tahun pembukuan untuk melihat analisis finansial</p>
        </div>

        <form method="GET" action="{{ route('pengelola.laporan.index') }}" class="flex items-center space-x-3">
            <div>
                <label for="month" class="sr-only">Bulan</label>
                <select name="month" id="month" onchange="this.form.submit()" 
                        class="text-xs font-semibold rounded-xl border border-line text-ink focus:border-brand focus:ring-2 focus:ring-brand-wash focus:outline-none py-2 pl-3 pr-8 bg-canvas">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ $selectedMonth == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="year" class="sr-only">Tahun</label>
                <select name="year" id="year" onchange="this.form.submit()" 
                        class="text-xs font-semibold rounded-xl border border-line text-ink focus:border-brand focus:ring-2 focus:ring-brand-wash focus:outline-none py-2 pl-3 pr-8 bg-canvas">
                    @foreach([2025, 2026, 2027] as $y)
                        <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- Revenue Summary Cards Grid -->
    @php $rupiah = fn ($v) => 'Rp ' . number_format($v, 0, ',', '.'); @endphp
    <dl class="angka-baris">
        <x-angka label="Total Pendapatan" :value="$rupiah($grandTotalRevenue)">Sewa lunas ditambah omzet kios</x-angka>
        <x-angka label="Pemasukan Sewa Kamar" :value="$rupiah($totalRentPaid)">Tertunda <strong class="text-alert tabular-nums">{{ $rupiah($totalRentPending) }}</strong></x-angka>
        <x-angka label="Omzet Kios & Galon" :value="$rupiah($totalServiceSales)">Dari <strong class="text-ink tabular-nums">{{ $totalOrdersCount }}</strong> pesanan selesai</x-angka>
    </dl>

    <!-- Grafik Tren Penjualan Harian Layanan Kamar (Chart.js) -->
    <div class="bg-surface rounded-2xl border border-line shadow-xs p-6">
        <div class="flex items-center justify-between pb-4 border-b border-line">
            <div>
                <h3 class="font-bold text-sm text-ink">Tren Omzet Harian Layanan Kios & Galon</h3>
                <p class="text-xs text-ink-soft">Pergerakan transaksi harian bulan {{ \Carbon\Carbon::create(null, $selectedMonth)->translatedFormat('F') }} {{ $selectedYear }}</p>
            </div>
        </div>

        <div class="mt-4 relative h-72 w-full">
            <canvas id="dailySalesChart"></canvas>
            @if($totalServiceSales <= 0)
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center bg-surface/80 rounded-xl px-4">
                    <p class="text-sm font-semibold text-ink">Belum ada penjualan kios pada periode ini</p>
                    <p class="text-xs text-ink-soft mt-1">Grafik terisi setelah ada pesanan yang selesai diantar.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Rincian Kategori Penjualan & Top 5 Menu Terlaris -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Left: Rincian Omzet per Kategori (1 Col) -->
        <div class="bg-surface rounded-2xl border border-line shadow-xs p-5">
            <h3 class="font-bold text-sm text-ink">Distribusi Kategori Layanan</h3>
            <p class="text-xs text-ink-soft mb-4">Porsi kontribusi omzet kios & galon</p>

            <div class="space-y-4">
                @php
                    $safeSales = max($totalServiceSales, 1);
                    $galonPct = round(($galonSales / $safeSales) * 100);
                    $foodPct = round(($foodSales / $safeSales) * 100);
                    $drinkPct = $totalServiceSales > 0 ? 100 - $galonPct - $foodPct : 0;
                @endphp

                <!-- Galon -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-bold text-ink flex items-center">
                            <span class="w-3 h-3 bg-brand mr-2"></span>
                            Galon Air
                        </span>
                        <span class="font-extrabold text-ink tabular-nums">
                            Rp {{ number_format($galonSales, 0, ',', '.') }} ({{ $galonPct }}%)
                        </span>
                    </div>
                    <div class="w-full bg-canvas h-2.5">
                        <div class="bg-brand h-2.5" style="width: {{ $galonPct }}%"></div>
                    </div>
                </div>

                <!-- Makanan -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-bold text-ink flex items-center">
                            <span class="w-3 h-3 bg-ochre mr-2"></span>
                            Makanan & Mie
                        </span>
                        <span class="font-extrabold text-ink tabular-nums">
                            Rp {{ number_format($foodSales, 0, ',', '.') }} ({{ $foodPct }}%)
                        </span>
                    </div>
                    <div class="w-full bg-canvas h-2.5">
                        <div class="bg-ochre h-2.5" style="width: {{ $foodPct }}%"></div>
                    </div>
                </div>

                <!-- Minuman -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-bold text-ink flex items-center">
                            <span class="w-3 h-3 bg-process mr-2"></span>
                            Kopi & Minuman
                        </span>
                        <span class="font-extrabold text-ink tabular-nums">
                            Rp {{ number_format($drinkSales, 0, ',', '.') }} ({{ max($drinkPct, 0) }}%)
                        </span>
                    </div>
                    <div class="w-full bg-canvas h-2.5">
                        <div class="bg-process h-2.5" style="width: {{ max($drinkPct, 0) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: 5 Item Terlaris (2 Cols) -->
        <div class="lg:col-span-2 bg-surface rounded-2xl border border-line shadow-xs overflow-hidden">
            <div class="p-5 border-b border-line flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-sm text-ink">5 Item Menu Paling Laris</h3>
                    <p class="text-xs text-ink-soft">Berdasarkan total kuantitas porsi/unit yang terjual</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs table-stack">
                    <thead>
                        <tr class="bg-canvas border-b border-line text-ink-soft font-semibold">
                            <th class="py-3 px-4 sm:px-6">Peringkat</th>
                            <th class="py-3 px-4">Nama Item</th>
                            <th class="py-3 px-4 text-center">Terjual</th>
                            <th class="py-3 px-4 sm:px-6 text-right">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($topItems as $index => $item)
                            <tr class="hover:bg-canvas transition-colors">
                                <td class="py-3 px-4 sm:px-6" data-label="Peringkat"><div class="cell-value">
                                    <span class="w-6 h-6 rounded-full inline-flex items-center justify-center font-bold text-xs {{ $index === 0 ? 'bg-ochre text-ink' : 'bg-canvas text-ink-soft border border-line' }}">
                                        {{ $index + 1 }}
                                    </span>
                                </div></td>
                                <td class="py-3 px-4 font-bold text-ink" data-label="Item"><div class="cell-value">
                                    {{ $item->item_name }}
                                </div></td>
                                <td class="py-3 px-4 text-center font-extrabold text-ink tabular-nums" data-label="Terjual"><div class="cell-value">
                                    {{ $item->total_sold }}
                                </div></td>
                                <td class="py-3 px-4 sm:px-6 text-right font-extrabold text-brand tabular-nums" data-label="Omzet"><div class="cell-value">
                                    Rp {{ number_format($item->total_omset, 0, ',', '.') }}
                                </div></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-8 text-center text-ink-faint text-xs">
                                    Belum ada data penjualan pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
@include('layouts.partials.charts-script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('dailySalesChart');
    if (!ctx) return;

    const labels = {!! json_encode($dailyLabels) !!};
    // Hari yang belum tiba dikosongkan, bukan digambar sebagai omzet nol
    const data = {!! json_encode($dailyServiceSales) !!}{!! (int) $selectedYear === now()->year && (int) $selectedMonth === now()->month ? '.map((v, i) => i < ' . now()->day . ' ? v : null)' : '' !!};

    whenChartVisible(ctx, function () {
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Omzet Harian (Rp)',
                data: data,
                borderColor: '#17409b',
                backgroundColor: 'rgba(23, 64, 155, 0.08)',
                borderWidth: 2.5,
                fill: true,
                tension: 0,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointBackgroundColor: '#17409b'
            }]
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
                        title: function(items) {
                            return 'Tanggal ' + items[0].label + ' ' + '{{ \Carbon\Carbon::create(null, $selectedMonth)->translatedFormat("F") }}';
                        },
                        label: function (context) {
                            return 'Omzet: Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y);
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
                            size: 11
                        },
                        color: '#434f66'
                    }
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: 10000,
                    grid: {
                        color: '#ccd5e1'
                    },
                    ticks: {
                        font: {
                            family: "'Plus Jakarta Sans', sans-serif",
                            size: 11
                        },
                        color: '#434f66',
                        precision: 0,
                        callback: function (value) {
                            if (value >= 1000) {
                                return 'Rp ' + (value / 1000).toFixed(0) + ' rb';
                            }
                            return 'Rp ' + value;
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
