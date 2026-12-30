@extends('layouts.mobile')

@section('content')
@php
    $firstName = explode(' ', trim(Auth::user()->name))[0] ?? 'Penghuni';
    // Lantai papan catur: foto kios berselang-seling dengan tegel
    $tiles = $menuItems->take(4);
@endphp

<div class="space-y-8" x-data="{
    changeGalonSheet: false,
    selectedGalonId: {{ $lastGalonItem->id ?? 0 }},
    selectedGalonName: '{{ addslashes($lastGalonItem->name ?? 'Galon') }}',
    selectedGalonPrice: {{ $lastGalonItem->price ?? 0 }},
    selectedGalonImage: '{{ $lastGalonItem->image_url ?? '' }}',
    selectedGalonSrcset: '{{ \App\Support\ImageUpload::srcset($lastGalonItem->image_url ?? '') }}',
    galonQty: {{ $lastGalonQty ?? 1 }},
    get galonSubtotalFormatted() {
        return 'Rp ' + (this.selectedGalonPrice * this.galonQty).toLocaleString('id-ID');
    }
}">

    <!-- 1. Sapaan: gantungan kunci kamar + lantai tegel berisi foto kios -->
    <section aria-labelledby="hero-title" class="bg-brand text-white grid md:grid-cols-[minmax(0,1fr)_auto] rounded-lg overflow-hidden">
        <div class="p-5 sm:p-8 flex flex-col justify-between gap-6">
            @if($room)
                <x-key-tag :room="$room->room_number" class="self-start text-4xl sm:text-5xl -rotate-3" style="--lubang: var(--color-brand)" />
            @endif
            <div>
                <p class="text-sm text-white/85">{{ now()->translatedFormat('l, d F') }}</p>
                <h1 id="hero-title" class="mt-1">Halo, {{ $firstName }}.<br>Lapar atau haus?</h1>
                <a href="{{ route('penghuni.katalog') }}" class="mt-5 inline-flex items-center min-h-[48px] px-5 rounded bg-ochre text-ink text-base font-bold hover:bg-white">Pesan ke kamar</a>
            </div>
        </div>
        <div class="tegel grid grid-cols-4 content-start md:w-[26rem] lg:w-[34rem]" style="background-size: 12.5% auto" aria-hidden="true">
            @foreach(range(0, 7) as $i)
                @php $photo = ($i + intdiv($i, 4)) % 2 === 0 ? $tiles->get(intdiv($i, 2)) : null; @endphp
                <div class="min-w-0 aspect-square {{ $i > 3 ? 'hidden md:block' : '' }}">
                    @if($photo)<x-foto :src="$photo->image_url" sizes="(min-width: 1024px) 136px, (min-width: 768px) 104px, 25vw" width="160" height="160" loading="{{ $i > 3 ? 'lazy' : 'eager' }}" class="w-full h-full object-cover" />@endif
                </div>
            @endforeach
        </div>
    </section>

    <!-- 2. Pesanan yang sedang berjalan -->
    @if($activeOrders->isNotEmpty())
        <section aria-labelledby="aktif-title">
            <div class="flex items-baseline justify-between gap-3 mb-3">
                <h2 id="aktif-title" class="section-title text-2xl text-ink">Sedang disiapkan</h2>
                <a href="{{ route('penghuni.pesanan') }}" class="text-sm font-semibold text-brand underline underline-offset-4">Lihat semua ({{ $activeOrders->count() }})</a>
            </div>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($activeOrders->take(2) as $ord)
                    <a href="{{ route('penghuni.pesanan') }}" class="block bg-surface rounded-lg border border-line hover:border-brand p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-base font-bold text-ink truncate">{{ $ord->items->pluck('item_name')->join(', ') }}</p>
                                <p class="text-xs text-ink-soft mt-0.5">{{ $ord->order_code }} &middot; diperbarui {{ $ord->updated_at->locale('id')->diffForHumans() }}</p>
                            </div>
                            <x-status-badge :status="$ord->status" class="shrink-0" />
                        </div>
                        <x-order-stepper :status="$ord->status" :compact="true" class="mt-4" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <!-- 3. Galon sekali tekan + kuitansi sewa -->
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] gap-6 items-start">
        <section aria-labelledby="galon-title" class="bg-surface rounded-lg border border-line overflow-hidden grid grid-cols-[6.5rem_minmax(0,1fr)] sm:grid-cols-[15rem_minmax(0,1fr)]">
            <x-foto :src="$lastGalonItem->image_url ?? ''" sizes="(min-width: 640px) 240px, 200px" x-bind:src="selectedGalonImage" x-bind:srcset="selectedGalonSrcset" class="w-full h-full object-cover bg-canvas" />
            <form action="{{ route('penghuni.quick_galon') }}" method="POST" class="min-w-0 p-4 sm:p-6 flex flex-col gap-4">
                @csrf
                <input type="hidden" name="catalog_item_id" :value="selectedGalonId">
                <input type="hidden" name="quantity" :value="galonQty">

                <div>
                    <h2 id="galon-title" class="text-2xl font-extrabold text-ink leading-tight">Air habis?</h2>
                    <p class="mt-1.5 text-sm font-semibold text-ink" x-text="selectedGalonName">{{ $lastGalonItem->name ?? 'Galon' }}</p>
                    <p class="text-xs text-ink-soft">
                        <span class="tabular-nums" x-text="'Rp ' + selectedGalonPrice.toLocaleString('id-ID')">Rp {{ number_format($lastGalonItem->price ?? 0, 0, ',', '.') }}</span> per galon, dipasangkan ke dispenser.
                        <button type="button" @click="changeGalonSheet = true" class="font-semibold text-brand underline underline-offset-2 py-1.5 -my-1.5">Ganti merek</button>
                    </p>
                </div>

                <div class="mt-auto flex flex-wrap items-center gap-3">
                    <x-qty-stepper model="galonQty" :min="1" :max="5" />
                    <button type="submit" class="flex-1 min-w-[8rem] min-h-[46px] px-4 rounded bg-brand hover:bg-brand-deep text-white text-sm font-bold whitespace-nowrap">
                        Pesan <span class="tabular-nums" x-text="galonSubtotalFormatted"></span>
                    </button>
                </div>
            </form>
        </section>

        @if($activeBill)
            @include('penghuni.partials.kuitansi', ['bill' => $activeBill])
        @endif
    </div>

    <!-- 4. Foto menu kios yang siap dipesan -->
    @if($menuItems->isNotEmpty())
        <section aria-labelledby="kios-title">
            <div class="flex items-baseline justify-between gap-3 mb-3">
                <h2 id="kios-title" class="section-title text-2xl text-ink">Dari kios hari ini</h2>
                <a href="{{ route('penghuni.katalog') }}" class="text-sm font-semibold text-brand underline underline-offset-4">Semua menu</a>
            </div>
            <ul class="flex gap-3 overflow-x-auto no-scrollbar -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 lg:grid-cols-6" role="list">
                @foreach($menuItems as $item)
                    <li class="w-36 shrink-0 sm:w-auto">
                        <a href="{{ route('penghuni.katalog', ['category' => $item->category]) }}" class="group block">
                            <x-foto :src="$item->image_url" sizes="(min-width: 640px) 200px, 144px" width="200" height="200" loading="lazy" class="w-full aspect-square object-cover rounded-lg bg-line" />
                            <span class="mt-2 block text-sm font-semibold text-ink leading-snug group-hover:text-brand group-hover:underline underline-offset-2">{{ $item->name }}</span>
                            <span class="block text-sm text-ink-soft tabular-nums">{{ $item->formatted_price }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <!-- 5. Kamar -->
    @if($room)
        <section aria-labelledby="kamar-title" class="grid sm:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] gap-5 sm:gap-8 items-center">
            <figure>
            <x-foto :src="$room->image_url" sizes="(min-width: 640px) 50vw, 100vw" :alt="($room->image ? 'Foto kamar' : 'Foto contoh kamar') . ' tipe ' . $room->type" loading="lazy" class="w-full aspect-[3/2] object-cover rounded-lg bg-line" />
            @unless($room->image)<figcaption class="mt-1.5 text-xs text-ink-soft">Foto contoh. Pengelola dapat menggantinya dengan foto kamar ini.</figcaption>@endunless
            </figure>
            <div>
                <h2 id="kamar-title" class="section-title text-2xl text-ink">{{ $room->room_number }}</h2>
                <p class="mt-1 text-sm text-ink-soft">
                    {{ $room->type }}@if($tenantProfile?->start_date), Anda tinggal di sini sejak {{ \Carbon\Carbon::parse($tenantProfile->start_date)->translatedFormat('d F Y') }}@endif.
                </p>
                @if($room->facilities)
                    <ul class="mt-4 grid grid-cols-2 gap-x-6 text-sm text-ink" aria-label="Fasilitas kamar">
                        @foreach(explode(',', $room->facilities) as $facility)
                            <li class="border-t border-line py-2">{{ trim($facility) }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    <!-- ============================================================== -->
    <!-- BOTTOM SHEET: PILIH MEREK GALON LAIN                          -->
    <!-- ============================================================== -->
    <x-bottom-sheet show="changeGalonSheet" title="Pilih Merek Galon">
        <div class="space-y-2">
            @foreach($galonItems as $galon)
                <button type="button" 
                        @click="
                            selectedGalonId = {{ $galon->id }};
                            selectedGalonName = '{{ addslashes($galon->name) }}';
                            selectedGalonPrice = {{ $galon->price }};
                            selectedGalonImage = '{{ $galon->image_url }}';
                            selectedGalonSrcset = '{{ \App\Support\ImageUpload::srcset($galon->image_url) }}';
                            changeGalonSheet = false;
                        "
                        :class="selectedGalonId === {{ $galon->id }} ? 'border-brand bg-brand-wash' : 'border-line hover:border-ink-faint bg-surface'"
                        class="w-full min-h-[44px] p-3 rounded-xl border text-left flex items-center justify-between gap-3 transition-colors">
                    <x-foto :src="$galon->image_url" sizes="44px" loading="lazy" class="w-11 h-11 rounded-lg object-cover border border-line bg-canvas flex-shrink-0" />
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-ink">{{ $galon->name }}</p>
                        <p class="text-2xs text-ink-soft tabular-nums">{{ $galon->formatted_price }}</p>
                    </div>
                    <div class="text-right">
                        @if($galon->stock <= 0)
                            <span class="text-2xs font-semibold text-alert">Habis</span>
                        @elseif($galon->stock <= $galon->minimum_stock)
                            <span class="text-2xs font-semibold text-wait">Sisa sedikit</span>
                        @else
                            <span class="text-2xs text-ink-faint">Tersedia</span>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>
    </x-bottom-sheet>

</div>
@endsection
