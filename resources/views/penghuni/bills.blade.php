@extends('layouts.mobile')

@section('content')
<div x-data="{
    uploadModalOpen: {{ $errors->hasAny(['payment_proof', 'payment_method']) ? 'true' : 'false' }},
    method: 'Transfer BCA',
    preview: null,
    sending: false,
    pick(event) {
        const file = event.target.files[0];
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = file ? URL.createObjectURL(file) : null;
    },
    copiedAccount: false,
    copyAccount() {
        navigator.clipboard.writeText('{{ $paymentInfo['account_no'] }}');
        this.copiedAccount = true;
        setTimeout(() => this.copiedAccount = false, 2000);
    }
}" class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex items-center justify-between pb-1">
        <div>
            <h1 class="text-ink">Tagihan Sewa</h1>
            <p class="mt-1 text-sm text-ink-soft">Transfer, unggah bukti, lalu sistem langsung mencocokkannya.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- ============================================================== -->
        <!-- KOLOM KIRI: TAGIHAN BERJALAN & RIWAYAT (lg:col-span-7/8)       -->
        <!-- ============================================================== -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-5">
            
            @if($activeBill)
                @php
                    $state = $activeBill->effective_status;
                    [$capText, $capTone] = match ($state) {
                        'lunas' => ['Lunas', 'text-done'],
                        'menunggak' => ['Menunggak', 'text-alert'],
                        'menunggu_verifikasi' => ['Diperiksa', 'text-wait'],
                        default => ['Belum dibayar', 'text-wait'],
                    };
                @endphp
                <!-- Kuitansi tagihan berjalan -->
                <section aria-labelledby="tagihan-title" class="sobek bg-surface border border-line p-5 sm:p-7">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <h2 id="tagihan-title" class="text-2xl sm:text-3xl font-extrabold text-ink leading-tight">Sewa {{ $activeBill->period_label }}</h2>
                            <p class="mt-1 text-xs text-ink-soft">{{ $activeBill->bill_code }}</p>
                        </div>
                        <span class="cap sm:!text-2xl {{ $capTone }}">{{ $capText }}</span>
                    </div>

                    <dl class="mt-6 space-y-2 text-sm">
                        @foreach([
                            ['Kamar', $room ? trim(str_replace('Kamar', '', $room->room_number)) . ', ' . $room->type : '-', ''],
                            ['Jatuh tempo', $activeBill->due_date?->translatedFormat('d F Y') ?? '-', $activeBill->is_overdue ? 'text-alert' : ''],
                            ['WiFi, air, dan kebersihan', 'Termasuk', ''],
                        ] as [$label, $value, $tone])
                            <div class="flex items-baseline gap-2">
                                <dt class="flex flex-1 items-baseline gap-2 text-ink-soft">{{ $label }}<span class="ledger-dots" aria-hidden="true"></span></dt>
                                <dd class="font-semibold text-right {{ $tone ?: 'text-ink' }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-5 pt-4 border-t-2 border-ink flex items-baseline justify-between gap-3">
                        <span class="text-sm font-bold text-ink">Total</span>
                        <span class="font-display text-4xl font-extrabold text-ink tabular-nums whitespace-nowrap leading-none">{{ $activeBill->formatted_amount }}</span>
                    </div>

                    @if($activeBill->is_paid)
                        <div class="mt-5 text-sm">
                            <p class="font-bold text-done">
                                {{ $activeBill->auto_verified ? 'Bukti cocok, lunas otomatis' : 'Tagihan telah lunas terverifikasi' }}
                            </p>
                            <p class="text-xs text-ink-soft mt-0.5">
                                {{ $activeBill->payment_date ? $activeBill->payment_date->translatedFormat('d M Y, H:i') : '-' }} &middot; {{ $activeBill->payment_method ?? 'Transfer' }}
                            </p>
                            @if($activeBill->auto_verified)
                                <x-proof-checks :checks="$activeBill->proof_checks" class="mt-3" />
                            @endif
                        </div>
                    @elseif($activeBill->is_waiting_verification)
                        <div class="mt-5 space-y-4">
                            <div>
                                <p class="text-sm font-bold text-ink">Bukti Anda sedang diperiksa pengelola</p>
                                <p class="text-xs text-ink-soft mt-0.5">
                                    @if(collect($activeBill->proof_checks)->contains('ok', false))
                                        Ada bagian yang tidak cocok. Bila Anda salah pilih foto, unggah ulang bukti yang benar.
                                    @else
                                        Anda akan mendapat pemberitahuan setelah pembayaran dikonfirmasi.
                                    @endif
                                </p>
                            </div>
                            <x-proof-checks :checks="$activeBill->proof_checks" />
                            <button type="button" @click="uploadModalOpen = true" class="min-h-[46px] w-full border border-ink text-ink hover:bg-canvas rounded text-sm font-bold">
                                Unggah ulang bukti
                            </button>
                        </div>
                    @else
                        <button type="button" @click="uploadModalOpen = true" class="mt-5 min-h-[50px] w-full bg-brand hover:bg-brand-deep text-white rounded text-base font-bold">
                            Unggah bukti pembayaran
                        </button>
                    @endif
                </section>
            @endif

            @php $otherUnpaid = $billsHistory->filter(fn ($b) => !$b->is_paid && !$b->is_waiting_verification && $b->id !== $activeBill?->id)->sortBy('due_date'); @endphp
            @if($otherUnpaid->isNotEmpty())
                <p class="rounded border border-alert bg-alert-wash px-4 py-3 text-sm text-ink">
                    <strong>{{ $otherUnpaid->count() }} tagihan bulan lain belum dibayar.</strong>
                    Tekan Bayar pada riwayat sewa di bawah.
                </p>
            @endif

            <!-- Riwayat Tagihan (Daftar Rapat) -->
            <section aria-labelledby="riwayat-title" class="pt-2">
                <h2 id="riwayat-title" class="section-title text-2xl text-ink">Riwayat sewa</h2>

                <div class="mt-3 border-t-2 border-ink divide-y divide-line text-sm">
                    @forelse($billsHistory as $bill)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span class="font-bold text-ink whitespace-nowrap">{{ $bill->period_label }}</span>
                                    <span class="font-mono text-2xs text-ink-faint select-all whitespace-nowrap">{{ $bill->bill_code }}</span>
                                </div>
                                <p class="text-2xs text-ink-soft mt-0.5">
                                    Jatuh tempo: {{ $bill->due_date ? $bill->due_date->translatedFormat('d M Y') : '-' }}
                                    @if($bill->payment_date)
                                        &bull; Bayar: {{ $bill->payment_date->translatedFormat('d/m/Y') }}
                                    @endif
                                </p>
                            </div>

                            <div class="text-right flex-shrink-0">
                                <span class="font-semibold text-ink tabular-nums whitespace-nowrap block">
                                    {{ $bill->formatted_amount }}
                                </span>
                                <div class="mt-0.5">
                                    <x-status-badge :status="$bill->effective_status" :label="$bill->status_badge['label']" />
                                </div>
                                @if($otherUnpaid->contains('id', $bill->id))
                                    <a href="{{ route('penghuni.tagihan', ['bill' => $bill->id]) }}"
                                       class="mt-2 inline-flex items-center justify-center min-h-[44px] px-4 rounded bg-brand hover:bg-brand-deep text-white text-sm font-bold">Bayar<span class="sr-only"> sewa {{ $bill->period_label }}</span></a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-ink-faint">
                            Belum ada riwayat tagihan sewa.
                        </div>
                    @endforelse
                </div>
            </section>

        </div>

        <!-- ============================================================== -->
        <!-- KOLOM KANAN: REKENING RESMI & BANTUAN (lg:col-span-5/4)        -->
        <!-- ============================================================== -->
        <div class="lg:col-span-5 xl:col-span-4 space-y-4 lg:sticky lg:top-20">
            
            <!-- Rekening kos: angka besar agar mudah disalin ke aplikasi bank -->
            <section aria-labelledby="rekening-title" class="bg-brand text-white rounded-lg overflow-hidden tegel-lis">
                <div class="p-5 sm:p-6">
                    <h2 id="rekening-title" class="text-sm font-semibold text-white/90 !tracking-normal !font-sans">{{ $paymentInfo['bank_name'] }}</h2>
                    <p class="mt-1 font-display text-3xl font-extrabold tabular-nums select-all tracking-tight">{{ $paymentInfo['account_no'] }}</p>
                    <p class="text-sm text-white/90">a.n. {{ $paymentInfo['account_name'] }}</p>
                    <button type="button" @click="copyAccount()" class="mt-4 min-h-[44px] px-4 rounded bg-ochre text-ink text-sm font-bold hover:bg-white">
                        <span x-text="copiedAccount ? 'Nomor tersalin' : 'Salin nomor rekening'">Salin nomor rekening</span>
                    </button>
                </div>
            </section>

            <section aria-labelledby="cara-title">
                <h2 id="cara-title" class="text-lg font-extrabold text-ink">Supaya langsung lunas</h2>
                <ul class="mt-2 text-sm text-ink-soft space-y-2 list-disc pl-5">
                    <li>Transfer <strong class="text-ink">tepat sesuai total tagihan</strong>.</li>
                    <li>Unggah tangkapan layar yang utuh: nominal, tanggal, penerima, dan nomor referensi harus terlihat.</li>
                    <li>Satu bukti hanya berlaku untuk satu tagihan.</li>
                </ul>
                <p class="mt-3 text-sm text-ink-soft">Bila ada yang tidak cocok, pengelola memeriksanya secara manual.</p>
            </section>

            <p class="text-sm text-ink-soft border-t border-line pt-4">
                Ada kendala?
                <a href="{{ \App\Support\Phone::whatsappUrl($paymentInfo['whatsapp_cs'], 'Halo, saya penghuni ' . ($room ? $room->room_number : '') . ' ingin konfirmasi pembayaran sewa.') }}"
                   target="_blank" rel="noopener" class="font-semibold text-brand underline underline-offset-4">Chat WhatsApp {{ $paymentInfo['whatsapp_cs'] }}</a>
            </p>

        </div>

    </div>

    <!-- ============================================================== -->
    <!-- MODAL / BOTTOM SHEET UNGGAH BUKTI PEMBAYARAN                   -->
    <!-- ============================================================== -->
    @if($activeBill)
        <x-bottom-sheet show="uploadModalOpen" title="Unggah Bukti Pembayaran">
            <form action="{{ route('penghuni.tagihan.upload_proof', $activeBill->id) }}" 
                  method="POST" 
                  enctype="multipart/form-data" 
                  @submit="sending = true"
                  class="space-y-4">
                @csrf

                <div class="p-3 bg-canvas rounded-xl border border-line text-xs">
                    <span class="text-ink-soft block">Tagihan:</span>
                    <span class="font-bold text-ink block mt-0.5">
                        {{ $activeBill->period_label }} &bull; {{ $activeBill->formatted_amount }}
                    </span>
                </div>

                <!-- Metode Pembayaran -->
                <div>
                    <label for="payment_method" class="block text-xs font-semibold text-ink-soft mb-1">Metode Pembayaran</label>
                    <select name="payment_method" id="payment_method" x-model="method"
                            class="w-full text-xs px-3.5 py-2.5 border border-line rounded-xl text-ink focus:outline-none focus:ring-2 focus:ring-brand-wash focus:border-brand bg-surface">
                        <option value="Transfer BCA">Transfer Bank BCA (7700-8899-21)</option>
                        <option value="QRIS">QRIS Kos Tiana Putra 1</option>
                        <option value="Tunai / Cash">Tunai Langsung ke Pengelola</option>
                        <option value="Transfer Bank Lain">Transfer Bank Lain / Antar Bank</option>
                    </select>
                </div>

                <!-- Upload File Bukti Transfer -->
                <div>
                    <label for="payment_proof" class="block text-xs font-semibold text-ink-soft mb-1">Foto / Bukti Transfer</label>
                    <img x-show="preview" x-cloak :src="preview" alt="Pratinjau bukti" class="mb-2 max-h-56 w-full object-contain rounded bg-canvas border border-line">
                    <input type="file" 
                           name="payment_proof" id="payment_proof" @change="pick($event)"
                           accept="image/jpeg,image/png,image/jpg,image/webp" 
                           required 
                            class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-canvas file:text-ink-soft hover:file:bg-line cursor-pointer border border-line rounded-xl p-1 bg-surface">
                    <span class="text-2xs text-ink-faint mt-1 block">Format JPG, PNG, atau WEBP (maksimal 4MB).</span>
                    <x-field-error name="payment_proof" />
                    <p x-show="method === 'Tunai / Cash'" x-cloak class="mt-2 text-xs text-wait">Pembayaran tunai selalu dikonfirmasi pengelola secara manual.</p>
                </div>

                <!-- Catatan Opsional -->
                <div>
                    <label class="block text-xs font-semibold text-ink-soft mb-1">Catatan Tambahan (Opsional)</label>
                    <input type="text" 
                           name="notes" 
                           placeholder="Contoh: Transfer atas nama Dimas Pratama" 
                           class="w-full text-xs px-3.5 py-2.5 border border-line rounded-xl text-ink placeholder-ink-faint focus:outline-none focus:ring-2 focus:ring-brand-wash focus:border-brand bg-surface">
                </div>

                <!-- Tombol Aksi -->
                <div class="pt-3 border-t border-line flex items-center justify-end gap-2">
                    <button type="button" 
                            @click="uploadModalOpen = false" 
                            class="min-h-[44px] px-4 py-2 border border-line rounded-xl text-xs font-semibold text-ink-soft hover:bg-canvas transition-colors">
                        Batal
                    </button>
                    <button type="submit" :disabled="sending"
                            class="min-h-[44px] px-5 py-2 bg-brand hover:bg-brand-deep text-surface rounded-xl text-xs font-semibold">
                        <span x-text="sending ? (method === 'Tunai / Cash' ? 'Mengirim...' : 'Membaca bukti...') : 'Kirim Bukti'">Kirim Bukti</span>
                    </button>
                </div>
            </form>
        </x-bottom-sheet>
    @endif

</div>
@endsection
