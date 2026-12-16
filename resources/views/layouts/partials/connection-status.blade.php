{{-- Status koneksi. Saat internet putus: banner tampil, dan formulir tidak dikirim (data tidak hilang dari layar).
     Saat tersambung lagi: banner singkat tampil, dan halaman yang memantau pesanan langsung memeriksa perubahan. --}}
<div x-data="{ online: navigator.onLine, back: false, blocked: false, timer: null }"
     x-init="
        window.addEventListener('offline', () => { online = false; back = false; });
        window.addEventListener('online', () => { online = true; blocked = false; back = true; clearTimeout(timer); timer = setTimeout(() => back = false, 3000); });
        window.addEventListener('offline-submit', () => { blocked = true; });
     "
     class="fixed inset-x-0 top-0 z-[70] flex justify-center px-4 pt-3 pointer-events-none"
     role="status" aria-live="polite">
    <div x-show="!online" x-cloak
         class="pointer-events-auto max-w-sm rounded-2xl bg-ink px-4 py-2.5 text-center text-xs font-semibold text-white shadow-lg">
        <span x-show="!blocked">Koneksi internet terputus. Data di layar mungkin belum terbaru.</span>
        <span x-show="blocked">Belum terkirim karena koneksi terputus. Isian Anda tetap ada; kirim lagi setelah tersambung.</span>
    </div>
    <div x-show="back" x-cloak x-transition.opacity
         class="pointer-events-auto max-w-sm rounded-2xl bg-brand px-4 py-2.5 text-center text-xs font-semibold text-white shadow-lg">
        Koneksi tersambung lagi.
    </div>
</div>
<script>
    // Tahan pengiriman formulir saat offline. Tanpa ini, peramban menampilkan halaman galat dan isian hilang.
    document.addEventListener('submit', function (event) {
        if (navigator.onLine) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        window.dispatchEvent(new CustomEvent('offline-submit'));
    }, true);
</script>
