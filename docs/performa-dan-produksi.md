# Performa dan Pemasangan di Server

Hal yang sudah dioptimalkan di kode:

- **Aset ringan:** JavaScript utama 56 KB (19,7 KB gzip). Chart.js (62 KB gzip) dipisah dan hanya dimuat di dashboard, laporan, dan prediksi. Font dihosting sendiri (WOFF2, hanya bobot yang dipakai, `resources/fonts/`), tanpa permintaan ke Google.
- **Foto kecil:** foto bawaan tersedia dalam lebar 200 dan 400 piksel. Foto di luar layar baru diunduh saat hampir terlihat (komponen `<x-foto>`).
- **HTML dipadatkan** 25-45% oleh middleware `MinifyHtml` (matikan dengan `KOS_MINIFY_HTML=false`).
- **Query efisien:** statistik dashboard/daftar memakai satu query agregat (bukan banyak `count`), tanpa N+1, dan indeks database untuk antrean, tagihan, notifikasi, dan laporan (`2026_11_09_000003_add_performance_indexes`). Filter tanggal memakai rentang waktu agar indeks terpakai.
- **Polling hemat:** antrean petugas dan pesanan penghuni hanya menanyakan "tanda perubahan" (JSON beberapa byte); HTML penuh diunduh hanya bila ada perubahan, dan polling berhenti saat tab tersembunyi.
- **Sesi/cache/antrean ringan:** default `file` dan `sync` (bukan tabel database), menghemat sekitar 20% query per halaman.

Saat memasang di server produksi:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize          # cache config, route, event, dan view
```

- Aktifkan kompresi dan cache aset di web server. `public/.htaccess` sudah memuat aturan Apache (`mod_deflate`, `mod_headers`). Untuk Nginx: `gzip on; gzip_types text/css text/javascript application/json image/svg+xml;` dan `location /build/ { add_header Cache-Control "public, max-age=31536000, immutable"; }`.
- Aktifkan OPcache PHP (`opcache.enable=1`, `opcache.validate_timestamps=0` di produksi) dan set `APP_DEBUG=false`.
- Setelah mengubah kode di produksi jalankan `php artisan optimize:clear && php artisan optimize`.
