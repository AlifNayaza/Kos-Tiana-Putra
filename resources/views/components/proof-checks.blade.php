@props(['checks' => []])
{{-- Hasil pemeriksaan otomatis bukti bayar: satu baris per pemeriksaan, dengan alasannya. --}}
@if($checks)
    <ul {{ $attributes->merge(['class' => 'divide-y divide-line border-y border-line text-xs']) }} aria-label="Hasil pemeriksaan bukti">
        @foreach($checks as $check)
            <li class="flex items-start gap-2.5 py-2">
                <svg class="w-4 h-4 mt-0.5 shrink-0 {{ $check['ok'] ? 'text-done' : 'text-alert' }}" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $check['ok'] ? 'M4 12.5l5.5 5.5L20 6.5' : 'M6 6l12 12M18 6L6 18' }}"/>
                </svg>
                <span class="min-w-0 flex-1 sm:flex sm:justify-between sm:gap-4">
                    <span class="block font-semibold text-ink">{{ $check['label'] }}<span class="sr-only">: {{ $check['ok'] ? 'cocok' : 'tidak cocok' }}</span></span>
                    <span class="block sm:text-right {{ $check['ok'] ? 'text-ink-soft' : 'font-semibold text-alert' }}">{{ $check['detail'] }}</span>
                </span>
            </li>
        @endforeach
    </ul>
@endif
