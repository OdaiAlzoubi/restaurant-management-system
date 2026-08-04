<?php

namespace App\Domains\Menu\Services;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;

class MenuImageService
{
    public function __construct(private MediaStorageService $media)
    {
    }

    public function storeImage(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        return $this->media->storeUpload($file, 'menu')['path'] ?? null;
    }

    public function deleteImage(?string $path): void
    {
        if ($path !== null) {
            $this->media->delete($path);
        }
    }

    public function replaceImage(MenuItem $item, ?UploadedFile $file): ?string
    {
        $replace = $this->storeImage($file);

        if ($replace !== null && $item->image_path !== null) {
            $this->deleteImage($item->image_path);
        }

        return $replace ?? $item->image_path;
    }
}