<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImageSanitizerService
{
    /**
     * Menyimpan gambar unggahan ke disk private dengan nama acak dan melakukan re-encode
     * melalui ekstensi GD agar seluruh metadata EXIF maupun data tersembunyi di berkas hilang.
     */
    public function simpanFotoPrivat(UploadedFile $file, string $directory = 'donations'): string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new RuntimeException('Berkas gambar sementara tidak ditemukan.');
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || ! in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new RuntimeException('Format gambar tidak didukung untuk penyimpanan aman.');
        }

        // Fallback jika ekstensi GD tidak tersedia di PHP: tetap simpan ke disk private dengan nama hash
        if (! extension_loaded('gd')) {
            $storedPath = $file->store($directory, 'private');

            if ($storedPath === false) {
                throw new RuntimeException('Gagal menyimpan berkas gambar ke disk private.');
            }

            return $storedPath;
        }

        $imageType = $imageInfo[2];
        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];

        $binary = $this->reencodeBersih($realPath, $imageType, $width, $height);
        $extension = $imageType === IMAGETYPE_PNG ? 'png' : 'jpg';
        $targetPath = trim($directory, '/').'/'.Str::random(40).'.'.$extension;

        if (! Storage::disk('private')->put($targetPath, $binary)) {
            throw new RuntimeException('Gagal menulis berkas gambar ke penyimpanan private.');
        }

        return $targetPath;
    }

    /**
     * Merender ulang gambar ke kanvas GD baru untuk membuang EXIF/metadata dan muatan asing.
     */
    private function reencodeBersih(string $realPath, int $imageType, int $width, int $height): string
    {
        $source = $imageType === IMAGETYPE_PNG
            ? @imagecreatefrompng($realPath)
            : @imagecreatefromjpeg($realPath);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('Berkas gambar rusak atau tidak dapat diproses oleh GD.');
        }

        if ($imageType === IMAGETYPE_JPEG) {
            $source = $this->sesuaikanOrientasiJpeg($source, $realPath);
            $width = imagesx($source);
            $height = imagesy($source);
        }

        $canvas = imagecreatetruecolor($width, $height);
        if (! $canvas instanceof GdImage) {
            unset($source);
            throw new RuntimeException('Gagal membuat kanvas gambar bersih.');
        }

        if ($imageType === IMAGETYPE_PNG) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            if ($transparent !== false) {
                imagefill($canvas, 0, 0, $transparent);
            }
        }

        imagecopy($canvas, $source, 0, 0, 0, 0, $width, $height);

        ob_start();
        $berhasil = $imageType === IMAGETYPE_PNG
            ? imagepng($canvas, null, 6)
            : imagejpeg($canvas, null, 85);
        $output = ob_get_clean();

        unset($source, $canvas);

        if (! $berhasil || $output === false || $output === '') {
            throw new RuntimeException('Gagal melakukan re-encode gambar.');
        }

        return $output;
    }

    /**
     * Menyesuaikan orientasi foto JPEG sebelum metadata EXIF dibuang saat re-encode.
     */
    private function sesuaikanOrientasiJpeg(GdImage $image, string $realPath): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        try {
            $exif = @exif_read_data($realPath);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        } catch (Throwable) {
            return $image;
        }

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if ($rotated instanceof GdImage && $rotated !== $image) {
            unset($image);

            return $rotated;
        }

        return $image;
    }
}
