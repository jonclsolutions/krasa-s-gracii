<?php
/**
 * @file GalleryStore.php
 * @path app/Apps/Web/Support/GalleryStore.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Adding and deleting a photo of the gallery together with its files: the files are a medium of
 *   the core (MediaStore - decoded safely, re-encoded in three widths without EXIF / GPS, random name), the
 *   row holds the order and the description.
 * @usage WebGalleryController (the admin), migration 2026_12_17_000005_web_default_gallery.
 * @dependencies WebGalleryPhoto, MediaStore, MediaSlot.
 */

namespace App\Apps\Web\Support;

use App\Apps\Web\Models\WebGalleryPhoto;
use App\Support\Media\MediaFileException;
use App\Support\Media\MediaSlot;
use App\Support\Media\MediaStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Throwable;

final class GalleryStore
{
    /** @description Module and the prefix of the keys of the photos in core_media. */
    private const MODULE = 'web';
    private const KEY_PREFIX = 'gallery.';

    /** @description Place of a photo: the stored widths cover a tile on a phone up to the enlarged photo. */
    private const PLACE = ['type' => MediaSlot::IMAGE, 'width' => 800, 'height' => 600, 'widths' => [480, 800, 1600]];

    /**
     * @description Adds a photo at the end of the gallery; a failed save leaves no file.
     * @param UploadedFile $file JPG / PNG / WebP.
     * @param string|null $caption Description.
     * @param int|null $userId Admin who added it.
     * @return WebGalleryPhoto
     * @throws MediaFileException When the file is not a photo.
     */
    public static function add(UploadedFile $file, ?string $caption = null, ?int $userId = null): WebGalleryPhoto
    {
        $slot = MediaSlot::of(self::KEY_PREFIX . Str::lower(Str::random(20)), self::PLACE);
        $media = MediaStore::storeImage(self::MODULE, $slot, $file, $userId);
        try {
            return WebGalleryPhoto::create([
                'media_id'   => $media->id,
                'caption'    => $caption,
                'sort_order' => (int) WebGalleryPhoto::max('sort_order') + 1,
            ]);
        } catch (Throwable $e) {
            MediaStore::reset(self::MODULE, $slot->key);
            throw $e;
        }
    }

    /**
     * @description Deletes a photo with its files.
     * @param WebGalleryPhoto $photo Photo.
     * @return void
     */
    public static function delete(WebGalleryPhoto $photo): void
    {
        $key = $photo->media->slot_key;
        $photo->delete();
        MediaStore::reset(self::MODULE, $key);
    }
}
