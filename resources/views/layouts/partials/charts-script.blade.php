{{-- Chart.js ramping (sekitar 170 KB) baru diunduh saat grafik hampir terlihat, jadi tidak memperlambat tampilan awal.
     Mode cadangan CDN (tanpa hasil build) sudah memuat Chart.js sendiri, jadi grafik langsung digambar. --}}
@once
<script>
window.whenChartVisible = window.whenChartVisible || (function () {
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    const src = @js(\Illuminate\Support\Facades\Vite::asset('resources/js/charts.js'));
    @else
    const src = null;
    @endif
    let requested = false;
    const draw = (fn) => window.Chart ? fn(window.Chart) : window.addEventListener('charts:ready', () => fn(window.Chart), { once: true });
    const load = (fn) => {
        if (src && !window.Chart && !requested) {
            requested = true;
            const s = document.createElement('script');
            s.type = 'module';
            s.src = src;
            document.head.appendChild(s);
        }
        draw(fn);
    };
    return function (el, fn) {
        if (!el) return;
        if (!src || !('IntersectionObserver' in window)) return load(fn);
        const io = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting)) { io.disconnect(); load(fn); }
        }, { rootMargin: '300px' });
        io.observe(el);
    };
})();
</script>
@endonce
