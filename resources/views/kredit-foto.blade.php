<!DOCTYPE html>
<html lang="id" class="bg-surface">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kredit Foto — Kos Tiana Putra 1</title>
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @fonts
    @else
        @include('layouts.partials.tailwind-fallback', ['chart' => false])
    @endif
</head>
@php $credits = json_decode(file_get_contents(public_path('images/foto/kredit.json')), true); @endphp
<body class="text-ink antialiased">
    <main id="main" class="max-w-3xl mx-auto px-5 py-10">
        <h1>Kredit foto</h1>
        <p class="mt-3 text-sm text-ink-soft">
            Foto berikut berasal dari Wikimedia Commons. Semuanya dipotong dan dikecilkan. Foto kamar dan galon adalah contoh,
            bukan foto Kos Tiana Putra. Foto yang diunggah pengelola menggantikannya secara otomatis.
        </p>
        <ul class="mt-8 border-t-2 border-ink divide-y divide-line" role="list">
            @foreach($credits as $c)
                <li class="flex items-center gap-4 py-3">
                    <x-foto :src="asset('images/foto/' . $c['berkas'] . '.webp')" sizes="64px" width="64" height="64" loading="lazy" class="w-16 h-16 rounded object-cover" />
                    <div class="min-w-0 text-sm">
                        <a href="{{ $c['sumber'] }}" rel="noopener" target="_blank" class="font-semibold text-brand underline underline-offset-2 break-words">{{ $c['judul'] }}</a>
                        <p class="text-ink-soft">{{ $c['fotografer'] }},
                            @if($c['lisensi_url'])<a href="{{ $c['lisensi_url'] }}" rel="noopener license" target="_blank" class="underline underline-offset-2">{{ $c['lisensi'] }}</a>@else{{ $c['lisensi'] }}@endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="mt-8 text-sm"><a href="{{ url('/') }}" class="font-semibold text-brand underline underline-offset-4">Kembali</a></p>
    </main>
</body>
</html>
