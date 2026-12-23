# Kos Tiana Putra

Sistem informasi dan manajemen operasional terpadu untuk kos-kosan berbasis web. Aplikasi ini mengintegrasikan interaksi harian antara tiga pihak dalam satu platform: **Pemilik/Pengelola Kos**, **Petugas Layanan & Kios**, serta **Penghuni Kos**.

Proyek ini dibangun menggunakan **Laravel**, **Tailwind CSS v4**, **Alpine.js**, dan model kecerdasan buatan berbasis **Python** untuk membantu perencanaan stok kebutuhan kamar.

---

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [Struktur proyek](docs/struktur-proyek.md) | Letak file untuk setiap halaman, fitur, tabel, dan pengujian |
| [Panduan tampilan](docs/panduan-tampilan.md) | Aturan warna, teks, komponen, formulir, dan aksesibilitas |
| [Performa dan pemasangan di server](docs/performa-dan-produksi.md) | Optimasi yang dipakai, langkah produksi, dan pengaturan Nginx |

---

## Gambaran Tiga Peran Pengguna

Aplikasi ini dirancang sesuai kebutuhan kerja nyata tiap peran:

### 1. Panel Pengelola Kos (Desktop-First)
Dirancang untuk pemilik atau pengelola kos agar dapat memantau dan mengambil keputusan operasional dengan cepat:
- **Ringkasan Keuangan & Okupansi:** Melihat pemasukan sewa kamar, omzet penjualan kios/galon, serta status kamar (terisi, kosong, atau perbaikan).
- **Manajemen Kamar & Penghuni:** Mendata fasilitas kamar, tarif bulanan, dan profil penyewa beserta kontak daruratnya.
- **Pengelolaan Tagihan Sewa:** Menerbitkan tagihan bulanan otomatis, memantau jatuh tempo, dan memutuskan bukti transfer yang tidak cocok. Bukti yang cocok lunas otomatis.
- **Rekomendasi Belanja & Prediksi Stok:** Memperkirakan kebutuhan galon air dan bahan kios untuk 7 hari ke depan dengan model Machine Learning, dilengkapi daftar belanja yang siap dibagikan ke WhatsApp agen/petugas.

### 2. Panel Petugas Layanan (Mobile Work-Tool)
Dirancang khusus untuk ponsel pintar (*smartphone*) agar mudah dioperasikan satu tangan saat petugas berkeliling:
- **Antrean Tugas:** Menerima pesanan galon dan menu kios secara langsung tanpa perlu memuat ulang halaman (*auto-refresh*).
- **Pengelolaan Stok Fisik:** Mencatat barang masuk, barang rusak, serta mencocokkan stok fisik (*stock opname*) dengan perhitungan selisih otomatis.
- **Riwayat Pengantaran:** Rekapitulasi pesanan selesai yang dikelompokkan per tanggal beserta pemisahan pembayaran tunai dan QRIS.

### 3. Aplikasi Penghuni Kos (Mobile-First)
Didesain ramah ponsel untuk kemudahan aktivitas harian anak kos:
- **Pesan Galon Cepat:** Tombol pesan ulang galon air dalam 1 ketukan agar kamar tidak kehabisan air minum.
- **Pesan Menu Kios:** Memilih makanan, camilan, dan minuman dengan opsi catatan khusus (misalnya tingkat kepedasan atau es).
- **Pelacakan Status Pesanan:** Memantau pesanan dari tahap menunggu, diproses, sedang diantar ke kamar, hingga selesai.
- **Tagihan Sewa & Pembayaran:** Memeriksa rincian biaya sewa bulanan dan mengunggah foto bukti pembayaran. Sistem membaca foto itu dan langsung melunasi tagihan bila isinya cocok.

---

## Teknologi yang Digunakan

- **Backend:** Laravel (PHP 8.3+)
- **Frontend & Desain:** Tailwind CSS v4 dengan sistem token warna semantik
- **Reaktivitas Antarmuka:** Alpine.js (ringan, interaktif, tanpa instalasi framework JavaScript yang berat)
- **Database:** MySQL dengan transaksi data yang aman
- **Machine Learning (Prediksi Stok):** Python (Linear Regression dan Moving Average 7 Hari)
- **Pembaca Bukti Bayar (OCR):** RapidOCR, berjalan di komputer sendiri tanpa layanan berbayar

---

## Panduan Menjalankan Proyek di Komputer Lokal

Ikuti langkah-langkah berikut untuk menjalankan aplikasi di komputer Anda:

### 1. Clone Repository
```bash
git clone https://github.com/AlifNayaza/Kos-Tiana-Putra.git
cd Kos-Tiana-Putra
```

### 2. Pasang Dependensi
```bash
composer install
npm install
```

### 3. Konfigurasi Lingkungan (.env)
Salin berkas contoh konfigurasi:
```bash
cp .env.example .env
php artisan key:generate
```
Sesuaikan pengaturan database di berkas `.env` (misalnya nama database `kos_tiana_putra`, *username*, dan *password* MySQL Anda).

Opsional: isi `PYTHON_BIN` dengan path Python yang sudah terpasang `pandas`, `scikit-learn`, `pymysql`, dan `rapidocr-onnxruntime`
(`pip install -r python-model/requirements.txt`). Bila dikosongkan, aplikasi mencari Python sendiri dan menyimpan hasilnya.

Informasi rekening/WhatsApp pada halaman tagihan dan tanggal jatuh tempo diatur lewat variabel `KOS_*` di `.env`.

### 4. Siapkan Database dan Data Awal
Jalankan migrasi database beserta data awal percontohan:
```bash
php artisan migrate --seed
```
*Catatan: Seeder akan otomatis membuat kamar percontohan, akun pengguna, riwayat transaksi 30 hari terakhir, serta melatih model prediksi stok.*

### 5. Jalankan Server Lokal
Jalankan *asset bundler* di terminal pertama:
```bash
npm run dev
```

Buka terminal kedua dan jalankan server Laravel:
```bash
php artisan serve
```

Buka peramban (*browser*) Anda di alamat: **`http://localhost:8000`**

---

## Akun Demo Cepat (khusus development)

Di halaman login (`/login`), bagian **Coba tanpa akun** langsung memasukkan Anda ke masing-masing peran tanpa mengetik sandi.
Rute `/demo-login/{role}` **hanya aktif saat `APP_ENV=local`** (atau `KOS_DEMO_LOGIN=true`); selain itu menjawab 404 dan
tombolnya disembunyikan. Jangan mengaktifkannya di server production.

Akun hasil seeder (sandi semuanya `password`):

| Peran | Email |
|---|---|
| Pengelola Kos (Pemilik) | `pengelola@kostiana.com` |
| Petugas Lapangan (Kios & Layanan) | `petugas@kostiana.com` |
| Penghuni Kos (Kamar A-04) | `penghuni@kostiana.com` |

Penghuni baru yang didaftarkan pengelola mendapat **kata sandi sementara acak** (tampil sekali di halaman Data Penghuni)
dan wajib menggantinya saat masuk pertama. Pengelola juga dapat mereset sandi penghuni dari halaman yang sama.

---

## Verifikasi Bukti Bayar Otomatis

Saat penghuni mengunggah bukti transfer, sistem membaca tulisan pada foto lalu memeriksa lima hal:

1. Ada keterangan transfer berhasil.
2. Nominal sama dengan total tagihan.
3. Penerima sesuai dengan rekening kos.
4. Tanggal transfer wajar untuk tagihan itu.
5. Nomor referensi dan fotonya belum pernah dipakai.

Bila semua cocok, tagihan langsung lunas. Bila ada yang tidak cocok, pengelola melihat alasannya dan memutuskan sendiri. Pembayaran tunai selalu dikonfirmasi pengelola.

**Batasan:** sistem hanya membaca foto. Sistem tidak dapat memastikan uang benar-benar masuk, dan foto yang dipalsukan dengan rapi masih bisa lolos. Karena itu pengelola tetap mencocokkan mutasi rekening secara berkala. Bila uang tidak ada, tekan **Uang tidak masuk? Batalkan** pada tagihan tersebut.

Fitur ini memerlukan paket Python di `python-model/requirements.txt`. Tanpa paket itu, semua bukti masuk ke pemeriksaan manual. Matikan fitur dengan `KOS_AUTO_VERIFY=false`.

Untuk mencoba fitur ini saat demo, buat gambar bukti contoh:

```bash
php artisan bukti:contoh A-04                     # nominal cocok
php artisan bukti:contoh A-04 --nominal=1000000   # nominal berbeda
```

Gambar tersimpan di `storage/app/private/contoh-bukti/` dan hanya diterima saat login demo aktif.

---

## Kredit Foto

Foto menu, galon, dan kamar bawaan berasal dari Wikimedia Commons dengan lisensi bebas. Daftar fotografer dan lisensinya ada di halaman `/kredit-foto`. Foto kamar dan galon adalah contoh; ganti dengan foto asli lewat halaman Kamar dan Menu & Galon.

---

## Menjalankan Terjadwal (Scheduler)

Fitur otomatis berikut berjalan lewat Laravel Scheduler (`routes/console.php`):

| Jadwal | Perintah | Fungsi |
|---|---|---|
| Harian 00:05 | `stok:prediksi` | Hitung ulang prediksi kebutuhan stok |
| Tanggal 1, 06:00 | `tagihan:terbitkan` | Terbitkan tagihan sewa bulan berjalan (aman diulang) |
| Harian 06:30 | `tagihan:tandai-menunggak` | Tandai tagihan lewat jatuh tempo sebagai menunggak |

Di server, aktifkan cron satu baris: `* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1`.
Saat development bisa dijalankan manual dengan `php artisan schedule:work`.

Tombol **Perbarui Hitungan Kebutuhan** di halaman Prediksi Stok menjalankan Python setelah respons dikirim, jadi tidak
perlu worker antrean tersendiri.

---

## Memperbarui Database yang Sudah Ada

Jika database development sudah terisi sebelum pembaruan ini, cukup jalankan migrasi tambahan (tidak menghapus data):

```bash
php artisan migrate
```

Migrasi menambahkan kolom `deleted_at` pada `catalog_items` (menu yang dihapus kini disembunyikan, riwayatnya tetap utuh)
dan `must_change_password` pada `users`. Bukti transfer baru disimpan privat di `storage/app/private/payment_proofs`;
berkas lama di disk publik tetap bisa dibuka lewat halaman tagihan.

---

## Perintah Bermanfaat (Artisan CLI)

- **Menjalankan Prediksi Stok Machine Learning:**
  ```bash
  php artisan stok:prediksi
  ```
- **Membuat Tambahan Data Pelatihan Transaksi (Dummy):**
  ```bash
  php artisan data:training 50
  ```
- **Mengisi Data Demo Sampai Hari Ini (pesanan, stok, tagihan):** menolak periode yang sudah berisi pesanan.
  ```bash
  php artisan data:demo
  ```
- **Menerbitkan tagihan / menandai menunggak secara manual:**
  ```bash
  php artisan tagihan:terbitkan --month=11 --year=2026
  php artisan tagihan:tandai-menunggak
  ```
- **Menjalankan Seluruh Pengujian Otomatis (Testing):** memakai SQLite in-memory, tidak menyentuh database development.
  ```bash
  php artisan test
  python -m unittest discover -s python-model -v   # pengujian model prediksi
  ```
- **Membersihkan Cache Tampilan View:**
  ```bash
  php artisan view:clear
  ```
