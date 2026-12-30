<!DOCTYPE html>
<html lang="id" class="h-full bg-canvas">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17409b">
    <title>Masuk — Kos Tiana Putra 1</title>

    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @fonts
    @else
        @include('layouts.partials.tailwind-fallback', ['chart' => false])
    @endif

    <style>
        [x-cloak] { display: none !important; }
        /* Satu kotak lantai = seperempat lebar panel; satu ubin tegel = setengah kotak */
        .lantai { --kotak: 25vw; --ubin: 12.5vw; display: grid; grid-template-columns: repeat(4, var(--kotak)); grid-auto-rows: var(--kotak); }
        /* Desktop: lantai menempel ke bawah, jadi layar pendek memotong foto di atas, bukan judul */
        @media (min-width: 1024px) { .lantai { --kotak: 13.5vw; --ubin: 6.75vw; align-content: end; background-position: left bottom; } }
        .lantai img { width: 100%; height: 100%; object-fit: cover; }
    </style>
</head>
<body class="login-page min-h-full text-ink antialiased">

    @include('components.toast')

    @php
        $showDemo = config('kos.demo_login');
        $demoRoles = [
            ['role' => 'pengelola', 'name' => 'Pengelola', 'person' => 'Pak H. Tiana', 'desc' => 'Kamar, tagihan, dan laporan'],
            ['role' => 'petugas', 'name' => 'Petugas kios', 'person' => 'Mas Joko', 'desc' => 'Antrean pesanan dan stok'],
            ['role' => 'penghuni', 'name' => 'Penghuni', 'person' => 'Dimas, A-04', 'desc' => 'Pesan menu dan bayar sewa'],
        ];
        $foto = fn ($name) => asset("images/foto/{$name}.webp");
    @endphp

    <div x-data="{
            showPassword: false,
            loading: false,
            remember: {{ old('remember') ? 'true' : 'false' }},
            forgotModal: false,
            loadingDemo: null
         }"
         class="min-h-dvh lg:grid lg:grid-cols-[54vw_minmax(0,1fr)]">

        <!-- 1. LANTAI TEGEL: foto kios berselang-seling dengan tegel; judul menempati enam kotak -->
        <aside class="lantai tegel overflow-hidden text-white lg:sticky lg:top-0 lg:h-dvh">
            <x-foto :src="$foto('nasi-telur-kecap-pontianak')" sizes="(min-width: 1024px) 27vw, 25vw" loading="lazy" class="hidden lg:block col-span-2 lg:row-start-2 row-span-2" />
            <x-foto :src="$foto('kopi-susu-gula-aren')" sizes="(min-width: 1024px) 13.5vw, 25vw" loading="eager" class="col-start-1 row-start-1 lg:col-start-4 lg:row-start-2" />
            <x-foto :src="$foto('roti-bakar-coklat-keju-susu')" sizes="(min-width: 1024px) 13.5vw, 25vw" loading="eager" class="col-start-3 row-start-1 lg:row-start-3" />

            <div class="col-span-4 row-start-2 row-span-2 lg:row-start-4 lg:col-span-3 lg:self-end lg:h-full lg:max-h-dvh bg-brand p-5 lg:p-8 flex flex-col justify-between">
                <p class="flex items-center gap-2.5 text-base lg:text-lg font-bold">
                    <span class="w-9 h-9 rounded bg-ochre text-ink flex items-center justify-center font-display font-extrabold">KT</span>
                    Kos Tiana Putra 1
                </p>
                <h1 class="font-display font-extrabold leading-[1.02] tracking-[-0.035em] text-[clamp(1.9rem,8.4vw,3.6rem)] lg:text-[clamp(2.4rem,4.1vw,4.6rem)]">
                    Kopi hangat dan galon sampai <span class="text-ochre whitespace-nowrap">depan pintu.</span>
                </h1>
            </div>

            <x-foto :src="$foto('es-teh-manis-jumbo')" sizes="(min-width: 1024px) 13.5vw, 25vw" loading="lazy" class="hidden lg:block col-start-4 row-start-5" />
            <x-foto :src="$foto('indomie-goreng-double-telur')" sizes="(min-width: 1024px) 13.5vw, 25vw" loading="lazy" class="hidden lg:block col-start-1 row-start-1" />
            <x-foto :src="$foto('galon-isi-ulang-ro-segar')" sizes="(min-width: 1024px) 13.5vw, 25vw" loading="lazy" class="hidden lg:block col-start-3 row-start-1" />
        </aside>

        <!-- 2. FORM MASUK + AKUN DEMO -->
        <main class="px-5 py-8 lg:px-12 lg:py-10 flex flex-col bg-surface">
            <div class="w-full max-w-[400px] mx-auto lg:my-auto space-y-8">
                <section>
                    <h2 class="font-display text-4xl font-extrabold text-ink">Masuk</h2>
                    <p class="mt-1.5 text-sm text-ink-soft">Pakai email yang didaftarkan pengelola.</p>

                    <form action="{{ route('login.post') }}" method="POST" x-on:submit="loading = true" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="block text-xs font-semibold text-ink-soft mb-1.5">Alamat Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email', '') }}" required
                                   autocomplete="email" inputmode="email" placeholder="nama@email.com"
                                   x-init="if (window.innerWidth >= 1024) { @if($errors->has('email') || !$errors->any()) $el.focus(); @endif }"
                                   class="w-full h-12 px-3.5 text-sm rounded-xl border bg-surface text-ink placeholder-ink-faint focus:bg-surface focus:outline-none focus:ring-2 transition-colors {{ $errors->has('email') ? 'border-alert focus:ring-alert focus:border-alert' : 'border-line focus:ring-brand/30 focus:border-brand' }}"
                                   @error('email') aria-describedby="email-error" aria-invalid="true" @enderror>
                            @error('email')
                                <p id="email-error" class="mt-1.5 text-xs text-alert flex items-start gap-1.5" aria-live="polite">
                                    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>{{ $message == 'Email atau kata sandi yang Anda masukkan tidak sesuai.' ? 'Email atau kata sandi tidak cocok. Coba lagi.' : $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-xs font-semibold text-ink-soft">Kata Sandi</label>
                                <button type="button" x-on:click="forgotModal = true"
                                        class="text-xs text-brand hover:text-brand-deep font-semibold focus:outline-none focus:underline min-h-[36px] flex items-center">
                                    Lupa sandi?
                                </button>
                            </div>
                            <div class="relative">
                                <input id="password" name="password" x-bind:type="showPassword ? 'text' : 'password'" value="" required
                                       autocomplete="current-password" placeholder="Masukkan kata sandi"
                                       x-init="if (window.innerWidth >= 1024 && @json($errors->has('password') && !$errors->has('email'))) { $el.focus(); }"
                                       class="w-full h-12 pl-3.5 pr-12 text-sm rounded-xl border bg-surface text-ink placeholder-ink-faint focus:bg-surface focus:outline-none focus:ring-2 transition-colors {{ $errors->has('password') ? 'border-alert focus:ring-alert focus:border-alert' : 'border-line focus:ring-brand/30 focus:border-brand' }}"
                                       @error('password') aria-describedby="password-error" aria-invalid="true" @enderror>
                                <button type="button" x-on:click="showPassword = !showPassword"
                                        x-bind:aria-pressed="showPassword"
                                        x-bind:aria-label="showPassword ? 'Sembunyikan sandi' : 'Tampilkan sandi'"
                                        class="absolute right-1 top-1 bottom-1 w-11 flex items-center justify-center text-ink-faint hover:text-ink rounded-lg focus:outline-none focus:ring-2 focus:ring-brand">
                                    <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="mt-1.5 text-xs text-alert flex items-start gap-1.5" aria-live="polite">
                                    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>

                        <label for="remember" class="flex items-center gap-2.5 cursor-pointer select-none min-h-[40px]">
                            <input id="remember" name="remember" type="checkbox" x-model="remember"
                                   class="w-[18px] h-[18px] rounded-md accent-[var(--color-brand)] cursor-pointer">
                            <span class="text-xs text-ink-soft font-medium">Ingat saya di perangkat ini</span>
                        </label>

                        <button type="submit" x-bind:disabled="loading"
                                class="group w-full h-12 rounded-xl font-bold text-sm text-surface bg-brand hover:bg-brand-deep disabled:opacity-65 disabled:cursor-not-allowed transition-colors flex items-center justify-center gap-2 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 focus:ring-offset-surface">
                            <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            <span x-text="loading ? 'Memeriksa...' : 'Masuk'">Masuk</span>
                            <svg x-show="!loading" class="w-4 h-4 transition-transform motion-safe:group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12l-7.5 7.5M21 12H3"/></svg>
                        </button>
                    </form>
                </section>

                <!-- Akun demo -->
                @if($showDemo)
                    <section aria-labelledby="demo-title">
                        <h3 id="demo-title" class="text-sm font-bold text-ink">Coba tanpa akun</h3>
                        <div class="mt-2 border-t-2 border-ink divide-y divide-line">
                            @foreach($demoRoles as $d)
                                <a href="{{ route('demo.login', $d['role']) }}" x-on:click="loadingDemo = '{{ $d['role'] }}'"
                                   x-bind:class="loadingDemo === '{{ $d['role'] }}' ? 'opacity-60 pointer-events-none' : ''"
                                   class="group flex items-center gap-3 py-3 -mx-2 px-2 hover:bg-ochre">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-bold text-ink">{{ $d['name'] }}</span>
                                        <span class="block text-xs text-ink-soft group-hover:text-ink">{{ $d['desc'] }}</span>
                                    </span>
                                    <span class="text-xs text-ink-soft group-hover:text-ink whitespace-nowrap" x-text="loadingDemo === '{{ $d['role'] }}' ? 'Membuka...' : '{{ $d['person'] }}'">{{ $d['person'] }}</span>
                                    <svg class="w-4 h-4 shrink-0 text-ink" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.6" aria-hidden="true"><path stroke-linecap="square" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                <footer class="text-2xs text-ink-faint">
                    &copy; {{ date('Y') }} Kos Tiana Putra 1 &middot; <a href="{{ route('kredit-foto') }}" class="underline underline-offset-2 hover:text-ink">Kredit foto</a>
                </footer>
            </div>
        </main>

        <!-- ============================================================== -->
        <!-- 3. PETUNJUK LUPA SANDI                                          -->
        <!-- ============================================================== -->
        <x-bottom-sheet show="forgotModal" title="Lupa Kata Sandi">
            <div class="space-y-4 text-xs text-ink-soft">
                <p class="leading-relaxed">
                    Demi keamanan privasi dan transaksi sewa seluruh penghuni, pengaturan ulang kata sandi dilakukan secara terpusat oleh pengelola kos.
                </p>

                <div class="p-3.5 bg-canvas rounded-xl border border-line space-y-2">
                    <p class="font-bold text-ink">Langkah Pengaturan Ulang:</p>
                    <ol class="space-y-1.5 list-decimal list-inside text-ink-soft">
                        <li>Hubungi <strong class="text-ink">Pengelola Kos (Pak H. Tiana)</strong> secara langsung atau via WhatsApp.</li>
                        <li>Sebutkan nama lengkap Anda dan <strong class="text-ink">nomor kamar</strong> yang ditempati (contoh: A-04).</li>
                        <li>Pengelola akan mereset kata sandi Anda ke sandi sementara agar Anda dapat masuk kembali.</li>
                    </ol>
                </div>

                <div class="pt-1">
                    <button type="button" x-on:click="forgotModal = false"
                            class="w-full h-11 rounded-xl bg-brand hover:bg-brand-deep text-surface font-semibold text-xs transition-colors flex items-center justify-center">
                        Mengerti
                    </button>
                </div>
            </div>
        </x-bottom-sheet>

    </div>

    @include('layouts.partials.connection-status')
</body>
</html>
