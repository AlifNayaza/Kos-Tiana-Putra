# Panduan Tampilan

## Kemudahan Penggunaan per Peran

- **Semua peran:** tombol kirim dikunci setelah diklik (tidak ada pesanan/pembayaran ganda; matikan dengan `data-no-lock` pada `<form>`), pesan kesalahan berbahasa Indonesia (`lang/id/validation.php`), dan toast yang bisa dipicu dari JavaScript lewat `window.kosToast(pesan, tipe)`.
- **Pengelola:** form di modal (kamar, menu, penghuni, tagihan massal) terbuka kembali dengan isian utuh dan pesan error di bawah kolom yang salah. Untuk form modal baru, beri atribut `data-restore`, `data-open-var`, input `_restore`, dan `<x-field-error>` seperti contoh di `resources/views/pengelola/kamar/index.blade.php`. Tagihan yang belum lunas punya tombol **Ingatkan WA** dengan pesan terisi (nominal, jatuh tempo, rekening).
- **Penghuni:** keranjang tersimpan di perangkat dan dipulihkan dengan harga/stok terbaru, status pesanan diperbarui otomatis tiap 20 detik, dan riwayat punya tombol **Pesan lagi**.
- **Petugas:** kartu antrean punya tombol Telepon/WhatsApp ke penghuni, tombol selesai menyebut nominal tunai yang harus diterima, dan pesanan baru memunculkan pemberitahuan (getar + judul tab).

## Panduan Desain & Aksesibilitas

Seluruh warna, ukuran teks, dan komponen bersama didefinisikan di satu tempat: `resources/css/app.css`.

Gagasan desainnya: **tegel dan gantungan kunci**. Warna diambil dari papan enamel dan spanduk kios. Pola diambil dari lantai tegel kunci. Nomor kamar selalu tampil sebagai gantungan kunci.

- **Warna:** biru enamel (`brand`), kuning (`ochre`), dan putih keramik (`canvas`). Merah, hijau, dan teal hanya untuk status. Bidang warna selalu rata: jangan memakai gradasi, blur, atau bayangan pada kartu. Kuning hanya dipakai sebagai bidang dengan teks `ink`; untuk teks kuning di latar terang pakai `text-ochre-ink`.
- **Kontras:** semua pasangan teks dan latar memenuhi WCAG AA (minimal 4,5:1).
- **Ukuran teks:** isi halaman minimal 12px (`text-2xs`). Pengecualian: angka kecil pada lencana dan keterangan grafik.
- **Tema per peran:** atribut `data-role` pada `<html>` mengganti `--color-brand*` dan pola tegel. Pengelola dan penghuni memakai biru; petugas memakai hijau daun agar langsung terasa "mode kerja".
- **Kerangka:** pengelola memakai menu samping (`.nav-dark`) dan judul halaman otomatis (isi `@section('page_title')`, `page_subtitle`, opsional `page_actions`; `no_page_band` untuk menonaktifkan). Penghuni dan petugas memakai bilah atas berwarna (`.app-bar`) dengan lis tegel.
- **Penanda khas:**
  - `<x-key-tag :room="...">`: gantungan kunci nomor kamar. Ukurannya mengikuti kelas teks, misalnya `text-xl`.
  - `.tegel`: bidang berpola tegel; ukuran ubin diatur lewat `--ubin`. `.tegel-lis` menambah lis tipis di bawah elemen.
  - `.sobek`: kertas kuitansi dengan tepi bawah bergerigi. `.cap`: stempel status pada kuitansi.
  - Tampak depan kos di Ringkasan pengelola: satu pintu untuk satu kamar, warna pintu mengikuti status sewa, dan nama statusnya selalu tertulis di pintu.
- **Komponen lain:** `<x-angka>` di dalam `.angka-baris` (deret angka ringkasan), `<x-status-badge>`, `<x-proof-checks>` (hasil pemeriksaan bukti), `.bn-link` (menu bawah ponsel), dan `.table-stack` (tabel yang menjadi daftar kartu di layar sempit; isi `data-label`, `data-primary`, atau `data-actions` pada `<td>`).
- **Foto:** foto bawaan ada di `public/images/foto/`. Nama filenya sama dengan nama menu, misalnya `kopi-susu-gula-aren.webp`. Untuk kamar, nama filenya memakai tipe kamar, misalnya `kamar-deluxe-ac.webp`. Foto unggahan pengelola selalu didahulukan. Setiap foto baru wajib dicatat di `kredit.json`; isinya tampil di halaman `/kredit-foto`. Simpan juga salinannya dengan lebar 200 dan 400 piksel di folder `200/` dan `400/`, lalu tampilkan dengan `<x-foto :src="..." sizes="..." loading="lazy">`. Peramban memilih ukuran yang pas, dan foto di luar layar baru diunduh saat hampir terlihat.
- **Aksesibilitas:** tautan "Lewati ke konten utama", fokus keyboard yang selalu terlihat, `aria-current` pada menu aktif, target sentuh minimal 44px, kolom isian 16px di ponsel (mencegah zoom otomatis iOS), dan menghormati `prefers-reduced-motion`. Pengguna boleh memperbesar halaman.

Setelah mengubah `app.css` atau kelas Tailwind di view, jalankan `npm run build` (atau biarkan `npm run dev` aktif).
