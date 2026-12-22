# Panduan Tampilan

## Kemudahan Penggunaan per Peran

- **Semua peran:** tombol kirim dikunci setelah diklik (tidak ada pesanan/pembayaran ganda; matikan dengan `data-no-lock` pada `<form>`), pesan kesalahan berbahasa Indonesia (`lang/id/validation.php`), dan toast yang bisa dipicu dari JavaScript lewat `window.kosToast(pesan, tipe)`.
- **Pengelola:** form di modal (kamar, menu, penghuni, tagihan massal) terbuka kembali dengan isian utuh dan pesan error di bawah kolom yang salah. Untuk form modal baru, beri atribut `data-restore`, `data-open-var`, input `_restore`, dan `<x-field-error>` seperti contoh di `resources/views/pengelola/kamar/index.blade.php`. Tagihan yang belum lunas punya tombol **Ingatkan WA** dengan pesan terisi (nominal, jatuh tempo, rekening).
- **Penghuni:** keranjang tersimpan di perangkat dan dipulihkan dengan harga/stok terbaru, status pesanan diperbarui otomatis tiap 20 detik, dan riwayat punya tombol **Pesan lagi**.
- **Petugas:** kartu antrean punya tombol Telepon/WhatsApp ke penghuni, tombol selesai menyebut nominal tunai yang harus diterima, dan pesanan baru memunculkan pemberitahuan (getar + judul tab).

## Panduan Desain & Aksesibilitas

Seluruh warna, ukuran teks, bayangan, dan komponen bersama didefinisikan di satu tempat: `resources/css/app.css`.

- **Warna:** semua pasangan teks/latar sudah diperiksa memenuhi WCAG AA (kontras >= 4,5:1). Gunakan `text-ink-faint` untuk teks pudar dan `text-ochre-ink` (bukan `text-ochre`) untuk teks beraksen emas.
- **Ukuran teks:** tidak ada teks di bawah 12px (`text-2xs`). Jangan memakai ukuran arbitrer seperti `text-[10px]`.
- **Tema per peran:** atribut `data-role` pada `<html>` mengganti `--color-brand*`. Pengelola dan penghuni memakai hijau teal; petugas memakai cokelat kopi agar langsung terasa "mode kerja".
- **Kerangka seragam:** pengelola memakai menu samping gelap (`.nav-dark`) dan pita judul otomatis di setiap halaman (isi `@section('page_title')`, `page_subtitle`, opsional `page_actions`; `no_page_band` untuk menonaktifkan). Penghuni dan petugas memakai bilah atas berwarna (`.app-bar`). Judul memakai font display Bricolage Grotesque (`font-display`), badge status berupa pil berwarna.
- **Komponen:** `.stat-card` (kartu angka berpenanda warna), `.action-tile` (ubin aksi cepat), `.bn-link` (navigasi bawah mobile), dan `.table-stack` (tabel yang menjadi daftar kartu di layar sempit; isi `data-label`/`data-primary`/`data-actions` pada `<td>`).
- **Aksesibilitas:** tautan "Lewati ke konten utama", fokus keyboard yang selalu terlihat, `aria-current` pada menu aktif, target sentuh minimal 44px, kolom isian 16px di ponsel (mencegah zoom otomatis iOS), dan menghormati `prefers-reduced-motion`. Pengguna boleh memperbesar halaman.

Setelah mengubah `app.css` atau kelas Tailwind di view, jalankan `npm run build` (atau biarkan `npm run dev` aktif).
