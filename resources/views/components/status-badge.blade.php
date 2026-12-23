@props([
    'status' => 'netral',
    'label' => null,
])

@php
    $normalized = strtolower(trim((string) $status));
    
    $config = match ($normalized) {
        'lunas', 'selesai', 'aman' => [
            'container' => 'bg-transparent',
            'text' => 'text-done',
            'defaultLabel' => $normalized === 'aman' ? 'Aman' : ($normalized === 'lunas' ? 'Lunas' : 'Selesai'),
        ],
        'menunggu_verifikasi' => [
            'container' => 'bg-transparent',
            'text' => 'text-wait',
            'defaultLabel' => 'Menunggu Verifikasi',
        ],
        'menunggu', 'menunggu_pembayaran' => [
            'container' => 'bg-transparent',
            'text' => 'text-wait',
            'defaultLabel' => 'Menunggu',
        ],
        'menipis' => [
            'container' => 'bg-transparent',
            'text' => 'text-wait',
            'defaultLabel' => 'Menipis',
        ],
        'diproses' => [
            'container' => 'bg-transparent',
            'text' => 'text-process',
            'defaultLabel' => 'Diproses',
        ],
        'diantar' => [
            'container' => 'bg-transparent',
            'text' => 'text-brand',
            'defaultLabel' => 'Diantar',
        ],
        'tertunda' => [
            'container' => 'bg-alert-wash px-2 py-0.5 rounded-full',
            'text' => 'text-alert',
            'defaultLabel' => 'Tertunda',
        ],
        'menunggak' => [
            'container' => 'bg-alert-wash px-2 py-0.5 rounded-full',
            'text' => 'text-alert',
            'defaultLabel' => 'Menunggak',
        ],
        'habis' => [
            'container' => 'bg-transparent',
            'text' => 'text-alert',
            'defaultLabel' => 'Habis',
        ],
        'batal', 'dibatalkan' => [
            'container' => 'bg-transparent',
            'text' => 'text-alert',
            'defaultLabel' => 'Dibatalkan',
        ],
        default => [
            'container' => 'bg-transparent',
            'text' => 'text-ink-soft',
            'defaultLabel' => ucfirst($status),
        ],
    };

    $labelText = $label ?? $config['defaultLabel'];
@endphp

@php
    // Label berisi warna status; teksnya selalu ada sehingga status tidak bergantung pada warna.
    $wash = [
        'text-done' => 'bg-done-wash', 'text-wait' => 'bg-wait-wash', 'text-alert' => 'bg-alert-wash',
        'text-process' => 'bg-process-wash', 'text-brand' => 'bg-brand-wash', 'text-ink-soft' => 'bg-canvas',
    ][$config['text']] ?? 'bg-canvas';
@endphp

<span {{ $attributes->merge(['class' => "inline-block whitespace-nowrap rounded px-2 py-0.5 text-xs font-bold {$wash} {$config['text']}"]) }}>
    {{ $labelText }}
</span>
