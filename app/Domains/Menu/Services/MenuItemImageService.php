<?php

namespace App\Domains\Menu\Services;

use App\Domains\Menu\Models\MenuItem;
use App\Shared\Services\MediaStorageService;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Throwable;

/**
 * Plan §17 — the only Menu-domain code that touches images.
 *
 * Owns path convention, validation and upload/replace/delete sequencing;
 * delegates ALL disk I/O to Shared MediaStorageService (zero raw Storage:: calls).
 */
class MenuItemImageService
{
    private const DISK_DIR_PREFIX = 'menu-items';

    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private const MAX_KB = 4096;

    public function __construct(private MediaStorageService $storage) {}

    /**
     * Store a new image (validated + re-encoded inside MediaStorageService).
     *
     * @return string stored path
     */
    public function store(UploadedFile $file, int $restaurantId): string
    {
        return $this->storage->storeUpload(
            $file,
            dir: self::DISK_DIR_PREFIX.'/'.$restaurantId,
            allowedMimes: self::ALLOWED_MIMES,
            maxKb: self::MAX_KB,
        )['path'];
    }

    /**
     * Replace the item's image with a new file. §17.2 sequencing: store the new
     * file first, then update the row, only then delete the old file — a failure
     * before the DB update leaves the old image still referenced.
     */
    public function replace(MenuItem $item, UploadedFile $file, int $restaurantId): string
    {
        $oldPath = $item->getOriginal('image_path');
        $newPath = $this->store($file, $restaurantId);

        try {
            $item->forceFill(['image_path' => $newPath])->saveQuietly();
        } catch (Throwable $e) {
            // Best-effort cleanup of the just-stored orphan before re-throwing (§17.2).
            $this->storage->delete($newPath);
            throw $e;
        }

        $this->delete($oldPath);

        return $newPath;
    }

    /**
     * Remove the item's image file and clear the reference.
     */
    public function remove(MenuItem $item): void
    {
        $oldPath = $item->image_path;

        $item->forceFill(['image_path' => null])->saveQuietly();

        $this->delete($oldPath);
    }

    /**
     * Delete a stored file without touching the row (used on soft delete-safe paths).
     */
    public function delete(?string $path): void
    {
        if (is_string($path) && $path !== '') {
            $this->storage->delete($path);
        }
    }

    public function assertAllowedMime(string $mime): void
    {
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException(sprintf('File type "%s" is not allowed.', $mime));
        }
    }
}
