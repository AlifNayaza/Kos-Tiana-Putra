# Struktur Proyek

Peta file Kos Tiana Putra. Pakai halaman ini untuk mencari file yang mengatur suatu halaman atau fitur.

- [Folder utama](#folder-utama)
- [Cari file berdasarkan halaman](#cari-file-berdasarkan-halaman)
- [Cari file berdasarkan fitur](#cari-file-berdasarkan-fitur)
- [Kerangka dan komponen tampilan](#kerangka-dan-komponen-tampilan)
- [Tabel database dan model](#tabel-database-dan-model)
- [Pengujian](#pengujian)
- [Tempat menaruh file baru](#tempat-menaruh-file-baru)
- [File lokal yang tidak masuk git](#file-lokal-yang-tidak-masuk-git)

## Folder utama

```text
kos-tiana-putra/
├── app/
│   ├── Console/Commands/    # Perintah artisan (prediksi, tagihan, data demo)
│   ├── Http/
│   │   ├── Controllers/     # Penerima permintaan, dibagi per peran:
│   │   │   ├── Pengelola/
│   │   │   ├── Penghuni/
│   │   │   └── Petugas/     # Controller di luar tiga folder ini dipakai semua peran
│   │   └── Middleware/      # Cek peran, kompresi gzip, pemadatan HTML
│   ├── Jobs/                # Prediksi stok di latar belakang
│   ├── Models/              # Satu model untuk satu tabel
│   ├── Providers/           # Pengaturan awal aplikasi
│   ├── Services/            # Aturan bisnis: pesanan, tagihan, notifikasi
│   └── Support/             # Alat bantu kecil: foto, nomor telepon, proses, tanggal SQL
├── bootstrap/               # Awal jalan Laravel dan daftar middleware
├── config/kos.php           # Pengaturan khusus kos (rekening, metode bayar, mode demo)
├── database/
│   ├── migrations/          # Struktur tabel
│   └── seeders/             # Data awal
├── docs/                    # Dokumentasi proyek
├── lang/id/                 # Pesan validasi dan navigasi halaman dalam bahasa Indonesia
├── public/                  # Folder yang dibuka browser; images/foto = foto bawaan dan kreditnya
├── python-model/            # Model prediksi stok, pembaca bukti bayar, dan pengujiannya
├── resources/
│   ├── css/app.css          # Warna, ukuran teks, dan gaya komponen
│   ├── fonts/               # Font yang dihosting sendiri
│   ├── images/              # Pola tegel (SVG)
│   ├── js/                  # app.js (utama) dan charts.js (grafik)
│   └── views/               # Tampilan Blade, dibagi per peran
├── routes/
│   ├── web.php              # Semua alamat halaman
│   └── console.php          # Jadwal otomatis
├── storage/                 # Unggahan, log, dan cache
├── tests/                   # Pengujian otomatis
├── server.php               # Router untuk `php artisan serve` (harus tetap di folder utama)
└── vite.config.js           # Pengaturan build CSS dan JavaScript
```

## Cari file berdasarkan halaman

Controller ada di `app/Http/Controllers/`. Tampilan ada di `resources/views/`.

### Semua peran

| Halaman | Alamat | Controller | Tampilan |
|---|---|---|---|
| Masuk | `/login` | `AuthController.php` | `auth/login.blade.php` |
| Profil | `/{peran}/profil` | `ProfileController.php` | `{peran}/profil.blade.php` |
| Bukti transfer | `/tagihan/{bill}/bukti` | `PaymentProofController.php` | (menampilkan file) |
| Kredit foto | `/kredit-foto` | (tanpa controller) | `kredit-foto.blade.php` |
| Notifikasi | `/notifications/...` | `NotificationController.php` | (bagian dari `layouts/`) |

### Pengelola

| Halaman | Alamat | Controller | Tampilan |
|---|---|---|---|
| Ringkasan | `/pengelola/dashboard` | `Pengelola/DashboardController.php` | `pengelola/dashboard.blade.php` |
| Kamar | `/pengelola/kamar` | `Pengelola/RoomTenantController.php` | `pengelola/kamar/index.blade.php` |
| Penghuni | `/pengelola/penghuni` | `Pengelola/RoomTenantController.php` | `pengelola/penghuni/index.blade.php` |
| Tagihan | `/pengelola/tagihan` | `Pengelola/RentManagementController.php` | `pengelola/tagihan/index.blade.php` |
| Menu & Galon | `/pengelola/katalog` | `Pengelola/CatalogManagementController.php` | `pengelola/katalog/index.blade.php` |
| Riwayat Stok | `/pengelola/stok` | `Pengelola/CatalogManagementController.php` | `pengelola/stok/index.blade.php` |
| Rencana Belanja | `/pengelola/prediksi-stok` | `Pengelola/ReportPredictionController.php` | `pengelola/prediksi/index.blade.php` |
| Laporan | `/pengelola/laporan` | `Pengelola/ReportPredictionController.php` | `pengelola/laporan/index.blade.php` |

### Petugas

| Halaman | Alamat | Controller | Tampilan |
|---|---|---|---|
| Antrean | `/petugas/antrean` | `Petugas/TaskQueueController.php` | `petugas/dashboard.blade.php` |
| Riwayat | `/petugas/history` | `Petugas/TaskQueueController.php` | `petugas/history.blade.php` |
| Stok | `/petugas/stocks` | `Petugas/StockManagementController.php` | `petugas/stocks.blade.php` |

### Penghuni

| Halaman | Alamat | Controller | Tampilan |
|---|---|---|---|
| Beranda | `/penghuni/beranda` | `Penghuni/DashboardController.php` | `penghuni/dashboard.blade.php` |
| Katalog | `/penghuni/katalog` | `Penghuni/CatalogController.php` | `penghuni/catalog.blade.php` |
| Pesanan | `/penghuni/pesanan` | `Penghuni/OrderHistoryController.php` | `penghuni/orders.blade.php` |
| Tagihan | `/penghuni/tagihan` | `Penghuni/RentBillController.php` | `penghuni/bills.blade.php` |

## Cari file berdasarkan fitur

| Fitur | File utama |
|---|---|
| Rumus prediksi stok | `python-model/predict.py` |
| Menjalankan prediksi dari Laravel | `app/Console/Commands/PredictStockCommand.php`, `app/Jobs/RunStockPrediction.php`, `app/Support/ProcessRunner.php` |
| Membuat, memproses, dan membatalkan pesanan | `app/Services/OrderService.php` |
| Menerbitkan tagihan dan menandai tunggakan | `app/Services/RentBillService.php` |
| Aturan cocok atau tidaknya bukti bayar | `app/Services/PaymentProofVerifier.php` |
| Membaca tulisan pada foto bukti bayar | `app/Services/ProofReader.php`, `python-model/read_proof.py` |
| Membuat bukti contoh untuk demo | `app/Console/Commands/SampleProofCommand.php`, `python-model/sample_proof.py` |
| Mencari Python di komputer | `app/Support/PythonLocator.php` |
| Mengirim notifikasi | `app/Services/NotificationService.php` |
| Jadwal otomatis | `routes/console.php` |
| Pembatasan halaman per peran | `app/Http/Middleware/RoleMiddleware.php` |
| Kompresi dan pemadatan halaman | `app/Http/Middleware/CompressResponse.php`, `app/Http/Middleware/MinifyHtml.php` |
| Kompresi dan cache file saat `php artisan serve` | `server.php` |
| Unggah foto kamar dan menu, dan pemilihan foto bawaan | `app/Support/ImageUpload.php` |
| Foto dalam beberapa ukuran, dimuat saat hampir terlihat | `resources/views/components/foto.blade.php`, `resources/js/app.js` |
| Daftar foto bawaan dan lisensinya | `public/images/foto/kredit.json` |
| Tautan telepon dan WhatsApp | `app/Support/Phone.php` |
| Rekening, metode bayar, dan mode demo | `config/kos.php` |
| Data awal | `database/seeders/DatabaseSeeder.php` |
| Data demo sampai hari ini | `app/Console/Commands/GenerateDemoDataCommand.php` |

## Kerangka dan komponen tampilan

Semua ada di `resources/views/`.

| File | Isi |
|---|---|
| `layouts/app.blade.php` | Kerangka halaman pengelola |
| `layouts/mobile.blade.php` | Kerangka halaman penghuni dan petugas |
| `layouts/partials/sidebar-links.blade.php` | Menu samping pengelola |
| `layouts/partials/pengelola-tabbar.blade.php` | Menu bawah pengelola di ponsel |
| `layouts/partials/connection-status.blade.php` | Pemberitahuan koneksi terputus |
| `layouts/partials/charts-script.blade.php` | Pemuat grafik (Chart.js) |
| `layouts/partials/tailwind-fallback.blade.php` | Tampilan cadangan bila aset belum di-build |
| `petugas/partials/` | Kartu antrean dan baris stok |
| `penghuni/partials/kuitansi.blade.php` | Kuitansi sewa di beranda penghuni |
| `components/` | Komponen bersama, misalnya `<x-key-tag>`, `<x-status-badge>`, `<x-angka>`, `<x-proof-checks>`, dan `<x-bottom-sheet>` |

Aturan warna, ukuran teks, dan komponen ada di [panduan tampilan](panduan-tampilan.md).

## Tabel database dan model

| Tabel | Model (`app/Models/`) | Isi |
|---|---|---|
| `users` | `User` | Akun semua peran |
| `rooms` | `Room` | Kamar |
| `tenant_profiles` | `TenantProfile` | Data hunian penghuni |
| `rent_bills` | `RentBill` | Tagihan sewa |
| `catalog_items` | `CatalogItem` | Menu kios dan galon |
| `orders`, `order_items` | `Order`, `OrderItem` | Pesanan dan isinya |
| `stock_logs` | `StockLog` | Catatan stok masuk dan keluar |
| `stock_predictions` | `StockPrediction` | Hasil prediksi stok |
| `notifications` | `AppNotification` | Notifikasi |

## Pengujian

| File | Yang diuji |
|---|---|
| `tests/Feature/LoginTest.php` | Masuk dan pembatasan percobaan |
| `tests/Feature/OrderFlowTest.php` | Alur pesanan dan stok |
| `tests/Feature/PetugasHistoryTest.php` | Riwayat petugas |
| `tests/Feature/RentBillTest.php` | Tagihan dan bukti transfer |
| `tests/Feature/TenantAndStockTest.php` | Penghuni, kamar, dan stok |
| `tests/Feature/ImageUploadTest.php` | Foto kamar dan menu |
| `tests/Feature/UxImprovementsTest.php` | Pemulihan isian formulir dan kemudahan pakai |
| `tests/Feature/SystemIntegrationTest.php` | Semua halaman terbuka tanpa error |
| `tests/Feature/PerformanceTest.php` | Angka statistik dan sinyal antrean |
| `tests/Feature/CompressionTest.php` | Kompresi gzip |
| `tests/Feature/DemoDataCommandTest.php` | Perintah `data:demo` |
| `tests/Feature/ExampleTest.php` | Alamat utama mengarah ke halaman masuk |
| `tests/Unit/` | Alat bantu kecil: HTML, telepon, proses, dan label kamar |
| `tests/Concerns/CreatesKosFixtures.php` | Pembuat data uji (bukan pengujian) |
| `python-model/test_predict.py` | Rumus prediksi |

## Tempat menaruh file baru

| File baru | Taruh di |
|---|---|
| Halaman pengelola | `resources/views/pengelola/{fitur}/index.blade.php` |
| Halaman petugas atau penghuni | `resources/views/{peran}/` |
| Potongan tampilan untuk banyak halaman | `resources/views/components/` |
| Aturan bisnis yang dipakai beberapa controller | `app/Services/` |
| Alat bantu kecil tanpa aturan bisnis | `app/Support/` |
| Perintah artisan | `app/Console/Commands/` |
| Pengujian satu alur atau halaman | `tests/Feature/` |
| Pengujian satu fungsi | `tests/Unit/` |
| Dokumentasi | `docs/` |

## File lokal yang tidak masuk git

| Lokasi | Isi |
|---|---|
| `.env` | Pengaturan dan sandi komputer ini |
| `storage/app/private/payment_proofs/` | Bukti transfer penghuni |
| `storage/app/private/backups/` | Backup database |
| `storage/app/public/catalog/`, `storage/app/public/rooms/` | Foto menu dan foto kamar (folder dibuat saat foto pertama diunggah) |
| `storage/logs/` | Catatan error |
| `public/build/` | Hasil `npm run build` |
| `vendor/`, `node_modules/` | Hasil `composer install` dan `npm install` |
