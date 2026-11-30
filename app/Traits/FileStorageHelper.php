<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait FileStorageHelper
{
    /**
     * Optimize and upload an image to Cloudflare R2 without visible quality loss.
     * - Auto-orients phone JPEGs via EXIF before stripping metadata
     * - Resizes down only when exceeding $maxDimension (preserving aspect ratio)
     * - Encodes as WebP (or JPEG fallback) and keeps the smaller payload
     * - Sets long-lived immutable Cache-Control headers for Cloudflare CDN caching
     */
    protected function uploadOptimizedImage(
        UploadedFile $file,
        string $folder,
        string $prefix = '',
        int $maxDimension = 1200,
        int $quality = 85
    ): string {
        $folder = trim($folder, '/');
        $baseName = ($prefix !== '' ? rtrim($prefix, '_') . '_' : '') . Str::uuid();
        $cacheOptions = ['CacheControl' => 'public, max-age=31536000, immutable'];

        $optimized = $this->optimizeImageBinary($file, $maxDimension, $quality);

        if ($optimized !== null) {
            $path = "{$folder}/{$baseName}.{$optimized['ext']}";
            Storage::disk('r2')->put($path, $optimized['data'], array_merge($cacheOptions, [
                'ContentType' => $optimized['mime'],
            ]));
            return Storage::disk('r2')->url($path);
        }

        // Fallback seguro: subir el archivo original con nombre aleatorio seguro
        $ext = $file->extension() ?: 'jpg';
        $path = "{$folder}/{$baseName}.{$ext}";
        Storage::disk('r2')->put($path, file_get_contents($file->getRealPath()), array_merge($cacheOptions, [
            'ContentType' => $file->getMimeType() ?: 'application/octet-stream',
        ]));

        return Storage::disk('r2')->url($path);
    }

    /**
     * Returns ['data' => string, 'ext' => string, 'mime' => string] or null to fall back to original.
     */
    private function optimizeImageBinary(UploadedFile $file, int $maxDimension, int $quality): ?array
    {
        if (!extension_loaded('gd')) {
            return null;
        }

        $realPath = $file->getRealPath();
        if (!$realPath || !is_readable($realPath)) {
            return null;
        }

        $originalSize = @filesize($realPath) ?: 0;
        $raw = @file_get_contents($realPath);
        if ($raw === false) {
            return null;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return null;
        }

        try {
            // Corregir orientación EXIF en fotos tomadas con celular (JPEG)
            $mime = $file->getMimeType();
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($realPath);
                $orientation = $exif['Orientation'] ?? null;
                if ($orientation === 3) {
                    $image = imagerotate($image, 180, 0);
                } elseif ($orientation === 6) {
                    $image = imagerotate($image, -90, 0);
                } elseif ($orientation === 8) {
                    $image = imagerotate($image, 90, 0);
                }
            }

            $origW = imagesx($image);
            $origH = imagesy($image);
            $resized = false;

            if ($origW > $maxDimension || $origH > $maxDimension) {
                $ratio = min($maxDimension / $origW, $maxDimension / $origH);
                $newW = max(1, (int) round($origW * $ratio));
                $newH = max(1, (int) round($origH * $ratio));

                $canvas = imagecreatetruecolor($newW, $newH);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
                imagedestroy($image);
                $image = $canvas;
                $resized = true;
            } else {
                imagepalettetotruecolor($image);
                imagealphablending($image, true);
                imagesavealpha($image, true);
            }

            ob_start();
            if (function_exists('imagewebp')) {
                imagewebp($image, null, $quality);
                $ext = 'webp';
                $outMime = 'image/webp';
            } else {
                // Fondo blanco para evitar fondos negros al convertir PNG con transparencia a JPEG
                $bg = imagecreatetruecolor(imagesx($image), imagesy($image));
                $white = imagecolorallocate($bg, 255, 255, 255);
                imagefill($bg, 0, 0, $white);
                imagecopy($bg, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                imagejpeg($bg, null, $quality);
                imagedestroy($bg);
                $ext = 'jpg';
                $outMime = 'image/jpeg';
            }
            $encoded = ob_get_clean();

            if (!is_string($encoded) || $encoded === '') {
                return null;
            }

            // Si no se redimensionó y el resultado no ahorra espacio, conservar el original
            if (!$resized && $originalSize > 0 && strlen($encoded) >= $originalSize) {
                return null;
            }

            return ['data' => $encoded, 'ext' => $ext, 'mime' => $outMime];
        } catch (\Throwable $e) {
            Log::warning('Image optimization fallback to original: ' . $e->getMessage());
            return null;
        } finally {
            if (is_resource($image) || $image instanceof \GdImage) {
                imagedestroy($image);
            }
        }
    }

    /**
     * Delete a file from Cloudflare R2 given its full URL.
     *
     * @param string|null $url The full URL (https://...)
     * @return void
     */
    public function deleteFile(?string $url): void
    {
        if (!$url || !str_starts_with($url, 'http')) {
            return;
        }

        $urlBase = explode('?', $url)[0];

        // LÓGICA PARA CLOUDFLARE R2 (verificación estricta de host y prefijo)
        $r2Url = config('filesystems.disks.r2.url');
        $r2Prefix = $r2Url ? rtrim($r2Url, '/') . '/' : null;
        if (
            $r2Url
            && parse_url($urlBase, PHP_URL_HOST) === parse_url($r2Url, PHP_URL_HOST)
            && str_starts_with($urlBase, $r2Prefix)
        ) {
            $path = substr($urlBase, strlen($r2Prefix));
            if ($path === '' || str_contains($path, '..')) {
                return;
            }
            try {
                Storage::disk('r2')->delete($path);
            } catch (\Exception $e) {
                Log::error("R2: Falló al eliminar path: $path. Error: " . $e->getMessage());
            }
        }
    }
}
