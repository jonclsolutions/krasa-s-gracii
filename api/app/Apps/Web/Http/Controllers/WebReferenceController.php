<?php
/**
 * @file WebReferenceController.php
 * @path app/Apps/Web/Http/Controllers/WebReferenceController.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description References of the customers on the public website. The admin (web/edit-website, tab
 *   Reference) reads and saves the whole list at once, also with the photos; the website reads only the
 *   references with the consent of the customer.
 * @note A photo comes as a data URL (the admin scales it down first). It is decoded safely (MediaImage),
 *   cropped to a square and re-encoded: only the pixels are kept, no EXIF / GPS.
 * @note Texts are plain texts of one language - tags are removed, the text keeps its line breaks.
 * @dependencies WebReference, ContentTree (saving), I18nText (cleaning), MediaImage, UserAvatar::square(),
 *   LogsActivity.
 */

namespace App\Apps\Web\Http\Controllers;

use App\Apps\Web\Models\WebLog;
use App\Apps\Web\Models\WebReference;
use App\Apps\Web\Support\ContentTree;
use App\Apps\Web\Support\PlainText;
use App\Http\Controllers\Controller;
use App\Support\Images\UserAvatar;
use App\Support\Media\MediaFileException;
use App\Support\Media\MediaImage;
use App\Traits\LogsActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @description GET / PUT web/references (admin), GET public/web/references, GET web/references/{id}/photo.
 */
class WebReferenceController extends Controller
{
    use LogsActivity;

    /** @description Limits of one save (protection against oversized payloads). */
    private const MAX_REFERENCES = 30;
    private const MAX_PHOTO = 1_500_000;

    /** @description Maximum characters (the columns of the table). */
    private const MAX_NAME = 80;
    private const MAX_DETAIL = 120;
    private const MAX_TEXT = 1000;

    /**
     * @description Every reference for the admin.
     * @return JsonResponse { data: [{ id, name, detail, text, consent, photo_url }] }
     */
    public function index(): JsonResponse
    {
        return $this->respond($this->rows()->map(fn (WebReference $row) => [
            ...$row->only(['id', 'name', 'detail', 'text', 'consent']), 'photo_url' => $row->photoUrl(true),
        ])->all());
    }

    /**
     * @description Saves the whole list: the sent order wins, the rows that were not sent are deleted.
     *   `photo` of a row: a data URL = a new photo, null = none, left out = unchanged.
     * @param Request $request { references: [{ id?, name, detail?, text, consent, photo? }] }
     * @return JsonResponse The fresh list (as index()); 422 for an empty name / text, an unreadable photo or
     *   an id that does not exist any more.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'references'           => ['present', 'array', 'max:' . self::MAX_REFERENCES],
            'references.*'         => ['array'],
            'references.*.id'      => ['nullable', 'integer'],
            'references.*.name'    => ['required', 'string', 'max:' . self::MAX_NAME, PlainText::written()],
            'references.*.detail'  => ['nullable', 'string', 'max:' . self::MAX_DETAIL],
            'references.*.text'    => ['required', 'string', 'max:' . self::MAX_TEXT, PlainText::written()],
            'references.*.consent' => ['required', 'boolean'],
            'references.*.photo'   => ['nullable', 'string', 'max:' . self::MAX_PHOTO, 'regex:/^data:image\/(jpeg|png|webp);base64,/'],
        ]);

        $references = $request->input('references');
        try {
            foreach ($references as &$row) {
                if (is_string($row['photo'] ?? null)) {
                    $row['photo'] = self::storedPhoto($row['photo']);
                }
            }
            unset($row);
        } catch (MediaFileException) {
            return response()->json(['message' => 'The file is not a readable image.'], 422);
        }

        $saved = ContentTree::saveList(WebReference::class, $references, fn (array $row) => [
            'name'    => PlainText::clean($row['name'], self::MAX_NAME),
            'detail'  => PlainText::clean($row['detail'] ?? null, self::MAX_DETAIL) ?: null,
            'text'    => PlainText::clean($row['text'], self::MAX_TEXT, true),
            'consent' => (bool) $row['consent'],
            ...(array_key_exists('photo', $row) ? ['photo' => $row['photo']] : []),
        ]);
        if (!$saved) {
            return response()->json(['message' => 'The references were changed in the meantime. Reload the page.'], 422);
        }

        $this->logAction($request, WebLog::class, 'update', 'Web', 'Updated the references: ' . count($references), null, 'WebReference', ['references']);

        return $this->index();
    }

    /**
     * @description The references for the public website - only with the consent of the customer.
     * @return JsonResponse { data: [{ id, name, detail, text, photo_url }] }
     */
    public function publicIndex(): JsonResponse
    {
        return $this->respond($this->rows()->filter->consent->values()->map(fn (WebReference $row) => [
            ...$row->only(['id', 'name', 'detail', 'text']), 'photo_url' => $row->photoUrl(),
        ])->all());
    }

    /**
     * @description The photo - reachable only through the signed address of WebReference::photoUrl(). A
     *   withdrawn consent closes the public address at once.
     * @param Request $request `preview` of the signed address of the admin.
     * @param int $id Reference.
     * @return Response WebP, cached privately for a day; 404 without a photo or the consent.
     */
    public function photo(Request $request, int $id): Response
    {
        $reference = WebReference::find($id);
        abort_unless($reference?->photo && ($reference->consent || $request->boolean('preview')), 404);

        return response(base64_decode($reference->photo), 200, [
            'Content-Type'            => 'image/webp',
            'Cache-Control'           => 'private, max-age=86400',
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /**
     * @description References in the order of the website.
     * @return \Illuminate\Support\Collection<int, WebReference>
     */
    private function rows(): \Illuminate\Support\Collection
    {
        return WebReference::query()->orderBy('sort_order')->orderBy('id')->get()->toBase();
    }

    /**
     * @description The stored form of a sent photo.
     * @param string $dataUrl Validated data URL.
     * @return string Square WebP, base64.
     * @throws MediaFileException When it is not a readable image.
     */
    private static function storedPhoto(string $dataUrl): string
    {
        $binary = (string) base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1));

        return base64_encode(UserAvatar::square(MediaImage::decode($binary, 'photo')));
    }
}
