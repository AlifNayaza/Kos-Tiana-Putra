{{--
    Foto menu, galon, atau kamar. Peramban memilih ukuran file sesuai lebar tampil (sizes).
    - src     : URL foto (image_url)
    - sizes   : lebar tampil dalam CSS, misalnya "50vw" atau "48px"
    - loading : "lazy" menunda unduhan sampai foto hampir terlihat (lihat resources/js/app.js, bagian foto).
                Peramban sendiri mulai mengunduh terlalu awal, 1.250 sampai 2.500 piksel sebelum terlihat.
--}}
@props(['src', 'sizes' => '100vw', 'loading' => 'eager'])
@php
    $srcset = \App\Support\ImageUpload::srcset($src);
    $later = $loading === 'lazy' ? 'data-' : '';
@endphp
<img @if($later) src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" @endif {{ $later }}src="{{ $src }}" @if($srcset) {{ $later }}srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif {{ $attributes->merge(['alt' => '']) }}>
