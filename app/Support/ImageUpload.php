<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengelolaan foto kamar & menu katalog pada disk publik.
 * Path yang tersimpan di database selalu relatif terhadap disk (mis. "catalog/abc.jpg").
 */
class ImageUpload
{
    /** Aturan validasi standar untuk unggahan foto. */
    public static function rules(): array
    {
        return ['nullable', 'image', 'mimes:' . implode(',', config('kos.upload.image_mimes')), 'max:' . config('kos.upload.image_max_kb')];
    }

    /**
     * Tentukan nilai kolom gambar baru dari request.
     * - Ada berkas baru: simpan, hapus berkas lama, kembalikan path baru.
     * - Centang "hapus foto": hapus berkas lama, kembalikan null.
     * - Selain itu: kembalikan path lama apa adanya.
     */
    public static function resolve(Request $request, string $dir, ?string $current, string $field = 'image'): ?string
    {
        $disk = config('kos.upload.image_disk');

        if ($request->hasFile($field)) {
            $path = $request->file($field)->store($dir, $disk);
            static::delete($current);

            return $path;
        }

        if ($request->boolean('remove_' . $field)) {
            static::delete($current);

            return null;
        }

        return $current;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(config('kos.upload.image_disk'))->delete($path);
        }
    }

    /**
     * URL foto yang ditampilkan: unggahan pengelola, lalu foto bawaan dengan nama yang sama
     * (public/images/foto), lalu foto umum untuk jenisnya (makanan, minuman, galon, kamar).
     */
    public static function url(?string $path, string $kind, ?string $name = null): string
    {
        if ($path) {
            return Storage::disk(config('kos.upload.image_disk'))->url($path);
        }

        $slug = Str::slug((string) $name);
        $file = $slug !== '' && is_file(public_path("images/foto/{$slug}.webp")) ? $slug : $kind;

        return asset("images/foto/{$file}.webp");
    }

    /**
     * Ukuran lain dari foto bawaan (public/images/foto/200 dan /400) agar ponsel tidak mengunduh foto penuh.
     * Foto unggahan pengelola tidak punya ukuran lain, jadi hasilnya null.
     */
    public static function srcset(?string $url): ?string
    {
        if (!preg_match('#^(.*/images/foto/)([a-z0-9-]+\.webp)$#', (string) $url, $m)
            || !is_file(public_path("images/foto/200/{$m[2]}")) || !is_file(public_path("images/foto/400/{$m[2]}"))) {
            return null;
        }

        // Foto menu berhenti di 400w: di ponsel lebarnya setengah layar, jadi foto penuh hanya menghabiskan kuota.
        $full = str_starts_with($m[2], 'kamar') ? ", {$url} 960w" : '';

        return "{$m[1]}200/{$m[2]} 200w, {$m[1]}400/{$m[2]} 400w{$full}";
    }
}
