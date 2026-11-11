<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Product photos on the public disk. Every upload is decoded and saved again as a JPEG of at most
 * 640 px on the long side (about 40-80 KB): the kasir loads many tiles at once, and re-encoding also
 * drops metadata and anything that is not really an image.
 */
class ProductPhoto
{
    public const MAX_SIDE = 640;
    public const MAX_PIXELS = 40_000_000; // refuse huge sources: decoding one needs w x h x 4 bytes of memory

    /** @return string path on the public disk */
    public static function store(UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['photo' => 'File harus berupa gambar JPG, PNG, atau WebP.']);
        }
        [$w, $h] = $info;
        if ($w * $h > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['photo' => 'Foto terlalu besar (lebih dari 40 megapiksel). Kecilkan dulu.']);
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file->getRealPath()),
            IMAGETYPE_PNG => @imagecreatefrompng($file->getRealPath()),
            default => @imagecreatefromwebp($file->getRealPath()),
        };
        if (!$src) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak bisa dibaca. Coba file lain.']);
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            // A phone photo taken sideways stores the turn in its metadata, not in the pixels.
            $turn = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            $rotated = match ($turn) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => null };
            if ($rotated) {
                $src = $rotated;
            }
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // transparent PNGs go on white
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 82);
        $jpeg = (string) ob_get_clean();

        $path = 'products/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($path, $jpeg);
        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'products/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
