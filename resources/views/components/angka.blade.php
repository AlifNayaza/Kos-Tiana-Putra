@props(['label', 'value', 'tone' => 'text-ink'])
{{-- Satu angka ringkasan di dalam .angka-baris; slot untuk keterangan singkat di bawahnya. --}}
<div>
    <dt class="text-xs font-semibold text-ink-soft">{{ $label }}</dt>
    <dd class="mt-1 font-display text-xl sm:text-[1.625rem] font-extrabold tabular-nums whitespace-nowrap leading-tight {{ $tone }}">{{ $value }}</dd>
    @if(trim($slot) !== '')<dd class="mt-1 text-xs text-ink-soft">{{ $slot }}</dd>@endif
</div>
