<?php

/**
 * @file AttachmentHandlingTest.php
 * @path api/tests/Integration/AttachmentHandlingTest.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The attachments of the records of an application and their history, checked on the
 *   second test application (the web takes no files of visitors): the AttachmentsTotalSize rule,
 *   the HandlesAttachments trait (several files, one replaced file, invalid uploads, deleting) and
 *   the history of a record with its attachment read under the permission of its detail.
 * @dependencies
 * - Tests\TestCase, SecondTestFixtures; Storage fake; core/record-history/{type}/{id}.
 */

namespace Tests\Integration;

use App\Models\Core\CoreAttachment;
use App\Models\Core\CoreRecordHistory;
use App\Rules\AttachmentsTotalSize;
use App\Support\Audit\Actor;
use App\Traits\HandlesAttachments;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Apps\SecondTestFixtures;
use Tests\TestCase;

/**
 * @description App\Rules\AttachmentsTotalSize, App\Traits\HandlesAttachments, history of a record.
 */
class AttachmentHandlingTest extends TestCase
{
    use SecondTestFixtures;

    /**
     * @description The second application with its records; a fake private disk.
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->useSecondApp();
        Storage::fake('private');
    }

    /**
     * @description Runs the rule and returns the failure messages.
     * @param mixed $value Validated value.
     * @param int $maxBytes Limit.
     * @return string[]
     */
    private function totalSize(mixed $value, int $maxBytes): array
    {
        $errors = [];
        (new AttachmentsTotalSize($maxBytes))->validate('attachments', $value, function (string $message) use (&$errors) {
            $errors[] = $message;
        });

        return $errors;
    }

    /**
     * @description The total-size rule ignores non-array values and non-file items, passes at
     *   the limit and fails above it with the limit in MB.
     * @input 'x'; [2 KB file, 'text'] with limit 2 KB; [2 × 600 KB] with limit 1 MB.
     * @output []; []; ['The total size of all attachments must not exceed 1 MB.'].
     */
    public function test_attachments_total_size_rule(): void
    {
        $this->assertSame([], $this->totalSize('x', 1));
        $this->assertSame([], $this->totalSize([UploadedFile::fake()->create('a.pdf', 2), 'text'], 2048));
        $this->assertSame(
            ['The total size of all attachments must not exceed 1 MB.'],
            $this->totalSize([UploadedFile::fake()->create('a.pdf', 600), UploadedFile::fake()->create('b.pdf', 600)], 1024 * 1024)
        );
    }

    /**
     * @description An object with the trait, its protected methods callable.
     * @return object
     */
    private function handler(): object
    {
        return new class {
            use HandlesAttachments;

            /** Proxies a protected trait method. */
            public function __call(string $method, array $args): mixed
            {
                return $this->{$method}(...$args);
            }
        };
    }

    /**
     * @description Uploads that did not arrive completely are skipped (multi and single), removing
     *   an empty id list is a no-op, removing an attachment deletes its file.
     * @input Request with attachments [partial upload, ok.pdf] and attachment = partial upload;
     *   deleteAttachmentsByIds([]), then with the id of ok.pdf.
     * @output Only ok.pdf stored; the single upload stores nothing; then nothing left, no file.
     */
    public function test_handles_attachments(): void
    {
        $partial = new UploadedFile(UploadedFile::fake()->create('p.pdf', 1)->getPathname(), 'p.pdf', 'application/pdf', UPLOAD_ERR_PARTIAL, true);
        $request = Request::create('/x', 'POST', [], [], ['attachments' => [$partial, UploadedFile::fake()->create('ok.pdf', 1)], 'attachment' => $partial]);
        $handler = $this->handler();
        $record = $this->secondRecord();
        $other = $this->secondRecord();

        $handler->storeAttachments($request, $record, 'second/records');
        $this->assertSame(['ok.pdf'], $record->attachments()->pluck('original_filename')->all());
        $handler->storeSingleAttachment($request, $other, 'second/records', 'attachment');
        $this->assertSame(0, $other->attachments()->count());

        $handler->deleteAttachmentsByIds($record, []);
        $this->assertSame(1, CoreAttachment::count());
        $attachment = $record->attachments()->sole();
        $this->assertTrue($attachment->attachable->is($record));
        $handler->deleteAttachmentsByIds($record, [$attachment->id]);
        $this->assertSame(0, CoreAttachment::count());
        Storage::disk('private')->assertMissing($attachment->path);
    }

    /**
     * @description A record with at most one file: a new upload replaces the former one, a request
     *   without a file changes nothing, deleting all removes also the file of the legacy column.
     * @input cv1.pdf, then cv2.pdf in `attachment`; a request without files; deleteAllAttachments()
     *   of the record with legacy_path on the public disk.
     * @output Only cv2.pdf left, the file of cv1.pdf deleted; unchanged; then no attachment, no file
     *   on either disk, legacy_path null.
     */
    public function test_a_single_attachment_is_replaced_and_everything_deleted(): void
    {
        Storage::fake('public');
        $handler = $this->handler();
        $record = $this->secondRecord();
        $upload = fn (string $name) => Request::create('/x', 'POST', [], [], ['attachment' => UploadedFile::fake()->create($name, 1)]);

        $handler->storeSingleAttachment($upload('cv1.pdf'), $record, 'second/records', 'attachment');
        $first = $record->attachments()->sole();
        Storage::disk('private')->assertExists($first->path);
        $handler->storeSingleAttachment($upload('cv2.pdf'), $record->fresh(), 'second/records', 'attachment');
        $second = $record->attachments()->sole();
        $this->assertSame('cv2.pdf', $second->original_filename);
        Storage::disk('private')->assertMissing($first->path);

        $record = $record->fresh();
        $handler->storeSingleAttachment(Request::create('/x', 'POST'), $record, 'second/records', 'attachment');
        $handler->storeAttachments(Request::create('/x', 'POST'), $record, 'second/records');
        $this->assertSame(['cv2.pdf'], $record->attachments()->pluck('original_filename')->all());

        $record->forceFill(['legacy_path' => 'old/cv.pdf'])->saveQuietly();
        Storage::disk('public')->put('old/cv.pdf', 'x');
        $handler->deleteAllAttachments($record);
        $this->assertSame(0, CoreAttachment::count());
        $this->assertNull($record->fresh()->legacy_path);
        Storage::disk('private')->assertMissing($second->path);
        Storage::disk('public')->assertMissing('old/cv.pdf');
    }

    /**
     * @description The history of a record of an application (issue #82): created by a visitor with
     *   an attachment, changed by an admin; the initial values list the empty fields too; only with
     *   the permission of its detail.
     * @input A record created as the public with cv.pdf, its state changed by an admin; GET its
     *   history with second-records-view and with another permission.
     * @output state new → done by the admin, the attachment and the record created by the public; note
     *   null among the initial values; 403 without the permission.
     */
    public function test_history_of_a_record(): void
    {
        $actor = app(Actor::class);
        $record = $actor->runAs(Actor::of(Actor::PUBLIC), function () {
            $record = $this->secondRecord(['note' => null]);
            $record->attachments()->create(['disk' => 'private', 'path' => 'x/cv.pdf', 'original_filename' => 'cv.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1]);

            return $record;
        });
        $admin = $this->userWith(['second-records-view']);
        $actor->runAs(Actor::ofUser($admin), fn () => $record->update(['state' => 'done']));

        $this->signIn($admin);
        $entries = $this->getJson("/api/core/record-history/second_record/{$record->id}")->assertOk()->assertJsonPath('meta.log_app', 'second')->json('data');
        $this->assertSame([
            ['second_record', 'updated', $admin->user_email],
            ['core_attachment', 'created', 'public'],
            ['second_record', 'created', 'public'],
        ], array_map(fn ($entry) => [$entry['record']['type'], $entry['event'], $entry['actor']['label']], $entries));
        $this->assertSame([['field' => 'state', 'old' => 'new', 'new' => 'done']], $entries[0]['changes']);
        $this->assertSame('cv.pdf', $entries[1]['record']['label']);

        $created = CoreRecordHistory::where('record_type', 'second_record')->where('event', 'created')->sole();
        $values = array_column($created->changes, 'new', 'field');
        $this->assertArrayHasKey('note', $values);
        $this->assertNull($values['note']);

        $this->signIn($this->userWith(['view-web']));
        $this->getJson("/api/core/record-history/second_record/{$record->id}")->assertForbidden();
    }
}
