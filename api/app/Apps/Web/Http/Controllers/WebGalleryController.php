<?php
/**
 * @file WebGalleryController.php
 * @path app/Apps/Web/Http/Controllers/WebGalleryController.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Photo gallery of the public website. The admin (web/edit-website, tab Galerie) adds and
 *   deletes the photos one by one and saves their order and descriptions; every change is on the website at
 *   once.
 * @note GDPR: a photo is accepted only with the confirmation that nobody is in it or that the people agree.
 *   When a consent is withdrawn the photo is deleted - with its files, at once.
 * @dependencies WebGalleryPhoto, GalleryStore (the photo with its files), MediaStore / MediaSlot / MediaImage /
 *   MediaFileException, PlainText, LogsActivity.
 */

namespace App\Apps\Web\Http\Controllers;

use App\Apps\Web\Models\WebGalleryPhoto;
use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Support\GalleryStore;
use App\Apps\Web\Support\PlainText;
use App\Http\Controllers\Controller;
use App\Support\Media\MediaFileException;
use App\Support\Media\MediaImage;
use App\Support\Media\MediaSlot;
use App\Support\Media\MediaStore;
use App\Traits\LogsActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @description GET / POST / PUT web/gallery, DELETE web/gallery/{id} (admin), GET public/web/gallery.
 */
class WebGalleryController extends Controller
{
    use LogsActivity;

    /** @description Most photos of the gallery. */
    public const MAX_PHOTOS = 60;

    /** @description Maximum characters of a description (the column of the table). */
    private const MAX_CAPTION = 150;

    /**
     * @description The photos in the order of the website (the admin and the public website get the same).
     * @return JsonResponse { data: [{ id, caption, media }] }
     */
    public function index(): JsonResponse
    {
        return $this->respond(WebGalleryPhoto::query()->with('media')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (WebGalleryPhoto $photo) => self::payload($photo))->all());
    }

    /**
     * @description Adds a photo at the end of the gallery.
     * @param Request $request Multipart `file` and `consent` (accepted).
     * @return JsonResponse { data: photo }; 422 without the consent, for a full gallery or a file that is
     *   not a photo.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'consent' => ['accepted'],
            'file'    => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:' . implode(',', MediaImage::TYPES), 'max:' . MediaSlot::IMAGE_MAX_KB],
        ]);
        if (WebGalleryPhoto::count() >= self::MAX_PHOTOS) {
            return response()->json(['message' => 'The gallery is full. Delete a photo first.'], 422);
        }

        try {
            $photo = GalleryStore::add($request->file('file'), null, $request->user()?->id);
        } catch (MediaFileException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->logAction($request, WebLog::class, 'create', 'Web', 'Added a photo to the gallery, consent confirmed', $photo->id, 'WebGalleryPhoto', ['file']);

        return $this->respond(self::payload($photo));
    }

    /**
     * @description Saves the order and the descriptions of all the photos.
     * @param Request $request { photos: [{ id, caption? }] } - exactly the photos of the gallery.
     * @return JsonResponse The fresh list (as index()); 422 when a photo was added or deleted in the meantime.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'photos'           => ['present', 'array', 'max:' . self::MAX_PHOTOS],
            'photos.*.id'      => ['required', 'integer', 'distinct'],
            'photos.*.caption' => ['nullable', 'string', 'max:' . self::MAX_CAPTION],
        ]);
        $rows = array_values($request->input('photos'));

        $saved = DB::transaction(function () use ($rows) {
            $photos = WebGalleryPhoto::query()->lockForUpdate()->get()->keyBy('id');
            if ($photos->count() !== count($rows) || $photos->only(array_column($rows, 'id'))->count() !== count($rows)) {
                return false;
            }
            foreach ($rows as $position => $row) {
                $photos[$row['id']]->update([
                    'caption'    => PlainText::clean($row['caption'] ?? null, self::MAX_CAPTION) ?: null,
                    'sort_order' => $position,
                ]);
            }

            return true;
        });
        if (!$saved) {
            return response()->json(['message' => 'The gallery was changed in the meantime. Reload the page.'], 422);
        }

        $this->logAction($request, WebLog::class, 'update', 'Web', 'Updated the gallery: ' . count($rows), null, 'WebGalleryPhoto', ['photos']);

        return $this->index();
    }

    /**
     * @description Deletes a photo with its files.
     * @param Request $request
     * @param int $id Photo.
     * @return JsonResponse { data: null }; 404 for an unknown one.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        GalleryStore::delete(WebGalleryPhoto::with('media')->findOrFail($id));

        $this->logAction($request, WebLog::class, 'delete', 'Web', 'Deleted a photo of the gallery', $id, 'WebGalleryPhoto');

        return $this->respond(null);
    }

    /**
     * @description What the admin and the website get about a photo.
     * @param WebGalleryPhoto $photo Photo.
     * @return array<string, mixed>
     */
    private static function payload(WebGalleryPhoto $photo): array
    {
        $media = MediaStore::payload($photo->media);
        unset($media['size_bytes'], $media['updated_at']);

        return $photo->only(['id', 'caption']) + ['media' => $media];
    }
}
