{{-- Ringkasan tagihan bergaya kuitansi. Dipakai di beranda; perlu $bill dan $room. --}}
@php
    $state = $bill->effective_status;
    [$capText, $capTone] = match ($state) {
        'lunas' => ['Lunas', 'text-done'],
        'menunggak' => ['Menunggak', 'text-alert'],
        'menunggu_verifikasi' => ['Diperiksa', 'text-wait'],
        default => ['Belum dibayar', 'text-wait'],
    };
@endphp
<section aria-labelledby="kuitansi-title" class="sobek bg-surface border border-line px-5 pt-5">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h2 id="kuitansi-title" class="text-2xl font-extrabold text-ink leading-tight">Sewa {{ $bill->month_name }}</h2>
            <p class="mt-0.5 text-xs text-ink-soft">{{ $bill->bill_code }}</p>
        </div>
        <span class="cap {{ $capTone }}">{{ $capText }}</span>
    </div>

    <dl class="mt-5 space-y-1.5 text-sm">
        <div class="flex items-baseline gap-2">
            <dt class="flex flex-1 items-baseline gap-2 text-ink-soft">Kamar<span class="ledger-dots" aria-hidden="true"></span></dt>
            <dd class="font-semibold text-ink">{{ $room ? trim(str_replace('Kamar', '', $room->room_number)) : '-' }}</dd>
        </div>
        <div class="flex items-baseline gap-2">
            <dt class="flex flex-1 items-baseline gap-2 text-ink-soft">{{ $state === 'lunas' ? 'Dibayar' : 'Jatuh tempo' }}<span class="ledger-dots" aria-hidden="true"></span></dt>
            <dd class="font-semibold {{ $state === 'menunggak' ? 'text-alert' : 'text-ink' }}">{{ ($state === 'lunas' ? $bill->payment_date : $bill->due_date)?->translatedFormat('d F Y') ?? '-' }}</dd>
        </div>
    </dl>

    <div class="mt-4 pt-3 border-t-2 border-ink flex flex-wrap items-end justify-between gap-3">
        <span class="font-display text-3xl font-extrabold text-ink tabular-nums whitespace-nowrap leading-none">{{ $bill->formatted_amount }}</span>
        <a href="{{ route('penghuni.tagihan', ['bill' => $bill->id]) }}"
           class="inline-flex items-center min-h-[44px] px-4 rounded text-sm font-bold whitespace-nowrap {{ in_array($state, ['menunggak', 'menunggu']) ? 'bg-brand hover:bg-brand-deep text-white' : 'border border-ink text-ink hover:bg-canvas' }}">
            {{ in_array($state, ['menunggak', 'menunggu']) ? 'Bayar sekarang' : 'Lihat rincian' }}
        </a>
    </div>
</section>
