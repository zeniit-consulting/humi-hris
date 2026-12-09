<?php

namespace App\Support;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AttendancePhoto
{
    /**
     * Validate base64 photo data to ensure it is a real, non-blank, non-corrupted image.
     *
     * @return array{valid: bool, error: ?string, binary: ?string, mime: ?string, ext: ?string}
     */
    public static function validate(string $base64Data): array
    {
        if (strlen($base64Data) > 12 * 1024 * 1024 || ! preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#', $base64Data)) {
            return [
                'valid' => false,
                'error' => 'Format foto tidak valid.',
                'binary' => null,
                'mime' => null,
                'ext' => null,
            ];
        }

        $parts = explode(';base64,', $base64Data);
        if (count($parts) !== 2) {
            return [
                'valid' => false,
                'error' => 'Data base64 foto tidak lengkap.',
                'binary' => null,
                'mime' => null,
                'ext' => null,
            ];
        }

        $binary = base64_decode($parts[1], true);

        if ($binary === false || strlen($binary) < 500) {
            return [
                'valid' => false,
                'error' => 'Ukuran file foto terlalu kecil atau tidak valid.',
                'binary' => null,
                'mime' => null,
                'ext' => null,
            ];
        }

        $imageInfo = @getimagesizefromstring($binary);
        if (! $imageInfo || $imageInfo[0] < 50 || $imageInfo[1] < 50 || $imageInfo[0] * $imageInfo[1] > 12000000
            || ! in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return [
                'valid' => false,
                'error' => 'Dimensi gambar tidak valid atau gambar rusak.',
                'binary' => null,
                'mime' => null,
                'ext' => null,
            ];
        }

        // Check if image is blank / all black / solid flat monochrome
        if (self::isBlank($binary, (int) $imageInfo[0], (int) $imageInfo[1])) {
            return [
                'valid' => false,
                'error' => 'Foto presensi terdeteksi kosong/blank atau terlalu gelap. Pastikan pencahayaan cukup dan wajah terlihat jelas.',
                'binary' => null,
                'mime' => null,
                'ext' => null,
            ];
        }

        return [
            'valid' => true,
            'error' => null,
            'binary' => $binary,
            'mime' => $imageInfo['mime'],
            'ext' => match ($imageInfo['mime']) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            },
        ];
    }

    /**
     * Check if image binary is completely black or monochrome blank.
     */
    public static function isBlank(string $binary, int $width, int $height): bool
    {
        if (! extension_loaded('gd')) {
            return false;
        }

        $img = @imagecreatefromstring($binary);
        if (! $img) {
            return true;
        }

        $sampleSteps = 16;
        $stepX = max(1, (int) ($width / $sampleSteps));
        $stepY = max(1, (int) ($height / $sampleSteps));
        $totalLum = 0;
        $minLum = 255;
        $maxLum = 0;
        $count = 0;

        for ($x = 0; $x < $width; $x += $stepX) {
            for ($y = 0; $y < $height; $y += $stepY) {
                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
                $totalLum += $lum;
                if ($lum < $minLum) {
                    $minLum = $lum;
                }
                if ($lum > $maxLum) {
                    $maxLum = $lum;
                }
                $count++;
            }
        }

        imagedestroy($img);

        if ($count === 0) {
            return true;
        }

        $avgLum = $totalLum / $count;

        // Extremely dark (avg lum < 8) or solid flat monochrome with low contrast
        return $avgLum < 8 || ($maxLum - $minLum < 3 && ($avgLum < 15 || $avgLum > 240));
    }

    public static function withLabel(string $binary, array $lines): string
    {
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages(['photo' => 'Server belum mendukung label foto. Hubungi administrator.']);
        }
        $source = @imagecreatefromstring($binary);
        if (! $source) {
            throw ValidationException::withMessages(['photo' => 'Foto tidak dapat diproses. Ambil ulang foto.']);
        }

        $scale = min(1, 1280 / max(imagesx($source), imagesy($source)));
        $photoWidth = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));
        $width = max(640, $photoWidth);
        $font = 4;
        $lineHeight = 22;
        $textLines = [];
        $characters = (int) floor(($width - 32) / imagefontwidth($font));
        foreach ($lines as $line) {
            $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $line);
            array_push($textLines, ...explode("\n", wordwrap($text === false ? $line : $text, $characters, "\n", true)));
        }
        $labelHeight = count($textLines) * $lineHeight + 24;
        $image = imagecreatetruecolor($width, $height + $labelHeight);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 25, 30));
        imagecopyresampled($image, $source, (int) (($width - $photoWidth) / 2), 0, 0, 0, $photoWidth, $height, imagesx($source), imagesy($source));
        $white = imagecolorallocate($image, 255, 255, 255);
        foreach ($textLines as $index => $line) {
            imagestring($image, $font, 16, $height + 12 + $index * $lineHeight, $line, $white);
        }
        ob_start();
        imagejpeg($image, null, 88);
        $result = ob_get_clean();
        imagedestroy($source);
        imagedestroy($image);

        return $result;
    }

    public static function storePhoto(string $binary, string $prefix, int $employeeId, string $ext = 'jpg'): ?string
    {
        $filename = 'attendances/'.$prefix.'_'.$employeeId.'_'.\Illuminate\Support\Str::uuid().'.'.$ext;

        if (R2Storage::isConfigured()) {
            try {
                if (R2Storage::disk()->put($filename, $binary)) {
                    return R2Storage::url($filename);
                }

                Log::warning('attendance.photo.r2_write_failed', [
                    'employee_id' => $employeeId,
                    'fallback_disk' => 'public',
                ]);
            } catch (Exception $error) {
                Log::warning('attendance.photo.r2_write_failed', [
                    'employee_id' => $employeeId,
                    'fallback_disk' => 'public',
                    'exception_class' => $error::class,
                ]);
            }
        }

        if (! Storage::disk('public')->put($filename, $binary)) {
            throw new RuntimeException('Foto absensi gagal disimpan. Silakan coba lagi.');
        }

        return Storage::disk('public')->url($filename);
    }
}
