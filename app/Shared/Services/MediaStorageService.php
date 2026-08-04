<?php

namespace App\Shared\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use RuntimeException;

class MediaStorageService
{
    private const DISK = 'public';

    public function storeUpload(
        UploadedFile $file,
        string $dir = 'media',
        array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'],
        int $maxKb = 4096,
    ): array {
        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            throw new InvalidArgumentException(sprintf('File type "%s" is not allowed.', $file->getMimeType()));
        }

        if ($file->getSize() > $maxKb * 1024) {
            throw new InvalidArgumentException(sprintf('File exceeds the %d KB size limit.', $maxKb));
        }

        $extension = $this->extensionFor($file->getMimeType());
        $filename = Str::uuid().'.'.$extension;
        $path = trim($dir, '/').'/'.$filename;

        $this->reencode($file, $path, $extension);

        return ['path' => $path];
    }

    public function delete(string $path): void
    {
        if ($path !== '' && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function url(string $path): string
    {
        return Storage::disk(self::DISK)->url($path);
    }

    private function reencode(UploadedFile $file, string $path, string $extension): void
    {
        $temp = $file->getRealPath();
        if ($temp === false || ! is_readable($temp)) {
            throw new RuntimeException('Uploaded file is not readable.');
        }

        $manager = new ImageManager(new Driver());
        $image = $manager->decodePath($temp);

        if (! Storage::disk(self::DISK)->put($path, (string) $image->encodeUsingFileExtension($extension, quality: 90))) {
            throw new RuntimeException('Failed to store image on the public disk.');
        }
    }

    private function extensionFor(string $mime): string
    {
        return match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException(sprintf('Unsupported mime type "%s".', $mime)),
        };
    }
}
