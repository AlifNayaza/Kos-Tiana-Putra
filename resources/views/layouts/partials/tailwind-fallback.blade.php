{{--
    Mode cadangan bila aset belum di-build (public/build/manifest.json tidak ada).
    Tampilan tetap terbaca, tetapi komponen khusus (stat-card, action-tile, table-stack) dan tema peran
    hanya tersedia penuh setelah menjalankan "npm run build" atau "npm run dev".
--}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>body { font-family: 'Plus Jakarta Sans', sans-serif; } main h1, main h2, main h3 { font-family: 'Bricolage Grotesque', 'Plus Jakarta Sans', sans-serif; }</style>
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                fontSize: { '2xs': ['0.75rem', '1.0625rem'], xs: ['0.8125rem', '1.2rem'], sm: ['0.9375rem', '1.4rem'] },
                colors: {
                    canvas: '#edf1f6', surface: '#ffffff', line: '#ccd5e1',
                    ink: '#131a2b', 'ink-soft': '#434f66', 'ink-faint': '#59657c',
                    brand: '#17409b', 'brand-deep': '#0e2a6b', 'brand-wash': '#dfe8f8',
                    ochre: '#ffc629', 'ochre-ink': '#7a5200', 'ochre-wash': '#fff2cc',
                    wait: '#855200', 'wait-wash': '#fdf0cf',
                    process: '#0b6573', 'process-wash': '#daeff1',
                    done: '#1b6a43', 'done-wash': '#ddf1e4',
                    alert: '#b32a1a', 'alert-wash': '#fce5e0',
                },
            },
        },
    };
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
@if(!empty($chart))
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
@endif
