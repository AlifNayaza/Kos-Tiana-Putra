@props(['room'])
{{-- Gantungan kunci kamar. "Kamar A-04" ditulis "A-04" agar terbaca sekilas; pembaca layar tetap mendengar kata "Kamar". --}}
<span {{ $attributes->merge(['class' => 'key-tag']) }}><span class="sr-only">Kamar </span>{{ trim(str_ireplace('Kamar', '', (string) $room)) }}</span>
