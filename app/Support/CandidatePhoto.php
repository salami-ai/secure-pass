<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use RuntimeException;

class CandidatePhoto
{
    public const DIRECTORY = 'uploads/candidates';

    public const MAX_EDGE = 480;

    public const JPEG_QUALITY = 82;

    public static function store(UploadedFile $file): string
    {
        $directory = public_path(self::DIRECTORY);
        File::ensureDirectoryExists($directory);

        $name = bin2hex(random_bytes(16)).'.jpg';
        $target = $directory.DIRECTORY_SEPARATOR.$name;

        if (self::gdAvailable()) {
            if (! self::writeSquareJpeg($file->getRealPath(), $target)) {
                throw new RuntimeException('Candidate photo could not be read.');
            }

            return self::DIRECTORY.'/'.$name;
        }

        $extension = self::extensionFor($file);
        $name = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($directory, $name);

        return self::DIRECTORY.'/'.$name;
    }

    public static function delete(?string $photoPath): void
    {
        $full = self::absolutePath($photoPath);

        if ($full !== null && is_file($full)) {
            unlink($full);
        }
    }

    public static function absolutePath(?string $photoPath): ?string
    {
        if (! is_string($photoPath) || preg_match('#^uploads/candidates/[a-f0-9]{32}\.(jpg|png|webp)$#', $photoPath) !== 1) {
            return null;
        }

        $directory = public_path(self::DIRECTORY);
        if (! is_dir($directory)) {
            return null;
        }

        $full = $directory.DIRECTORY_SEPARATOR.basename($photoPath);
        $root = realpath($directory);
        $resolved = realpath($full);

        if ($root === false) {
            return null;
        }

        if ($resolved !== false && ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $full;
    }

    private static function gdAvailable(): bool
    {
        return function_exists('imagecreatetruecolor')
            && function_exists('imagecopyresampled')
            && function_exists('imagejpeg');
    }

    private static function extensionFor(UploadedFile $file): string
    {
        return match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }

    private static function writeSquareJpeg(string $source, string $target): bool
    {
        $temporary = $target.'.tmp';

        try {
            $image = self::loadImage($source);

            if (! $image instanceof \GdImage) {
                return false;
            }

            $width = imagesx($image);
            $height = imagesy($image);

            if ($width < 1 || $height < 1) {
                imagedestroy($image);

                return false;
            }

            if ($width > 2000 || $height > 2000) {
                $scale = 2000 / max($width, $height);
                $scaled = imagescale(
                    $image,
                    max(1, (int) round($width * $scale)),
                    max(1, (int) round($height * $scale))
                );
                imagedestroy($image);

                if (! $scaled instanceof \GdImage) {
                    return false;
                }

                $image = $scaled;
                $width = imagesx($image);
                $height = imagesy($image);
            }

            $side = min($width, $height);
            $destSize = min(self::MAX_EDGE, $side);
            $dest = imagecreatetruecolor($destSize, $destSize);

            if (! $dest instanceof \GdImage) {
                imagedestroy($image);

                return false;
            }

            $white = imagecolorallocate($dest, 255, 255, 255);
            imagefill($dest, 0, 0, $white);
            imagecopyresampled(
                $dest,
                $image,
                0,
                0,
                (int) (($width - $side) / 2),
                (int) (($height - $side) / 2),
                $destSize,
                $destSize,
                $side,
                $side
            );
            imagedestroy($image);

            $written = imagejpeg($dest, $temporary, self::JPEG_QUALITY);
            imagedestroy($dest);

            if (! $written || ! is_file($temporary)) {
                return false;
            }

            return rename($temporary, $target);
        } catch (\Throwable) {
            if (is_file($temporary)) {
                unlink($temporary);
            }

            return false;
        }
    }

    private static function loadImage(string $source): \GdImage|false
    {
        $info = @getimagesize($source);

        if (! is_array($info)) {
            return false;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($source) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($source) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default => false,
        };

        if (! $image instanceof \GdImage || $info[2] !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($source);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => null,
        };

        if ($angle === null || ! function_exists('imagerotate')) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if (! $rotated instanceof \GdImage) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }
}
