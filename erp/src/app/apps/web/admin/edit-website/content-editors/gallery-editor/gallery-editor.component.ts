/**
 * @file gallery-editor.component.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/gallery-editor/gallery-editor.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Editor of the photo gallery of the public website (web/edit-website, tab Galerie; API
 *   web/gallery): more photos added at once, their order and descriptions, deleting. Every change is saved at
 *   once - there is no Save button and no unsaved state.
 * @usage `<app-gallery-editor></app-gallery-editor>`
 * @dependencies
 * - DataHandler (API, shows the errors), PermissionService (web-edit-website-update), ConfirmDialogService
 *   (deleting), AlertDialogService, AdminLocalizationService (section `web-content-editor`).
 * - media-slots.models: a photo is scaled down in the browser before it is sent.
 * @note The changes run one after another in the order they were made, so two quick moves never overtake
 *   each other; after a refused one the gallery is loaded again.
 * @note GDPR: the confirmation of the consent belongs to one choice of photos - it is never ticked in advance.
 */

import { ChangeDetectionStrategy, ChangeDetectorRef, Component, OnInit, inject } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { FormsModule } from '@angular/forms';
import { EMPTY, Observable, Subject, defer, from } from 'rxjs';
import { catchError, concatMap, switchMap, tap } from 'rxjs/operators';
import { PermissionService } from '../../../../../../core/auth/services/permission.service';
import { AdminLocalizationService } from '../../../../../../core/services/admin-localization.service';
import { AlertDialogService } from '../../../../../../core/services/alert-dialog.service';
import { ConfirmDialogService } from '../../../../../../core/services/confirm-dialog.service';
import { DataHandler } from '../../../../../../core/services/data-handler.service';
import { MediaPayload, mediaSrcset, mediaUrl } from '../../../../../../public/media/media.models';
import { mediaImageTooLarge, prepareMediaImage, readImageSize } from '../../../../../../admin/components/media-slots/media-slots.models';
import { CONTENT_UPDATE_PERMISSION } from '../i18n-content-editor.base';

/** Photo of the gallery in the editor. */
interface GalleryPhoto {
  id: number;
  caption: string;
  media: MediaPayload;
}

const ENDPOINT = 'web/gallery';

/** Place of a photo: at most as wide as the widest stored one, at most 10 MB (WebGalleryController). */
const PHOTO_BOX = { width: 4, height: 3, maxWidth: 1600 };
const PHOTO_MAX_KB = 10240;
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * @description Tab of the gallery on the texts page.
 * @usage Panel of the tab `gallery` (EditWebsiteComponent).
 * @note Read-only without the permission web-edit-website-update.
 */
@Component({
  selector: 'app-gallery-editor',
  standalone: true,
  imports: [FormsModule],
  templateUrl: './gallery-editor.component.html',
  styleUrls: ['../content-editor.css', './gallery-editor.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class GalleryEditorComponent implements OnInit {
  /** Same limits as the API (WebGalleryController). */
  readonly MAX_PHOTOS = 60;
  readonly MAX_CAPTION = 150;

  readonly accept = PHOTO_TYPES.join(',');
  readonly mediaUrl = mediaUrl;
  readonly mediaSrcset = mediaSrcset;

  photos: GalleryPhoto[] = [];
  loading = true;
  loadError = false;
  /** The people in the photos about to be chosen agree (or nobody is in them). */
  consent = false;
  /** Running upload: how many photos of the choice are done. */
  upload: { done: number; count: number } | null = null;

  private readonly dataHandler = inject(DataHandler);
  private readonly permissionService = inject(PermissionService);
  private readonly alertDialog = inject(AlertDialogService);
  private readonly confirmDialog = inject(ConfirmDialogService);
  private readonly cd = inject(ChangeDetectorRef);
  private readonly i18n = inject(AdminLocalizationService);

  /** Changes waiting for their turn. */
  private readonly changes = new Subject<Observable<unknown>>();

  constructor() {
    this.changes.pipe(
      concatMap(change => change.pipe(catchError(() => {
        this.load();
        return EMPTY;
      }))),
      takeUntilDestroyed(),
    ).subscribe(() => this.cd.markForCheck());
    this.i18n.translations$.pipe(takeUntilDestroyed()).subscribe(() => this.cd.markForCheck());
  }

  ngOnInit(): void {
    this.load();
  }

  /** @description Texts of the editors (section `web-content-editor` + shared). */
  get strings(): any {
    return this.i18n.getMergedSection('web-content-editor');
  }

  get canUpdate(): boolean {
    return this.permissionService.hasPermission(CONTENT_UPDATE_PERMISSION);
  }

  /** @returns "Nahrávám fotku 2 z 5…" of the running upload. */
  get uploadText(): string {
    return (this.strings.gallery_uploading ?? '').replace('{number}', String(this.upload!.done + 1)).replace('{count}', String(this.upload!.count));
  }

  /** @description Loads the gallery. */
  load(): void {
    this.dataHandler.get<GalleryPhoto[]>(ENDPOINT).subscribe({
      next: photos => this.loaded(photos, false),
      error: () => this.loaded([], true),
    });
  }

  /**
   * @description Uploads the chosen photos one after another; a file that is no photo is left out with a
   *   message, the rest goes on.
   * @param event `change` of the file input.
   */
  addPhotos(event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []).slice(0, this.MAX_PHOTOS - this.photos.length);
    input.value = '';   // the same photos can be chosen again
    if (!files.length) return;

    this.consent = false;
    this.upload = { done: 0, count: files.length };
    files.forEach(file => this.changes.next(this.uploadOf(file).pipe(tap({ finalize: () => this.uploaded() }))));
  }

  /**
   * @description Moves a photo in the gallery.
   * @param index Position of the photo.
   * @param delta -1 = forward, 1 = back.
   */
  move(index: number, delta: number): void {
    const target = index + delta;
    [this.photos[index], this.photos[target]] = [this.photos[target], this.photos[index]];
    this.save();
  }

  /** @description Saves the order and the descriptions as they are when the change gets its turn. */
  save(): void {
    this.changes.next(defer(() => this.dataHandler.put(ENDPOINT, {
      photos: this.photos.map(({ id, caption }) => ({ id, caption })),
    } as any)));
  }

  /**
   * @description Deletes a photo after a confirmation.
   * @param photo The photo.
   */
  async remove(photo: GalleryPhoto): Promise<void> {
    if (!await this.confirmDialog.open(this.strings.gallery_remove, this.strings.gallery_remove_question)) return;
    this.changes.next(defer(() => this.dataHandler.delete(`${ENDPOINT}/${photo.id}`)).pipe(
      tap(() => (this.photos = this.photos.filter(other => other !== photo))),
    ));
  }

  /** @returns Scales a file down and uploads it; a file that is no photo only says so. */
  private uploadOf(file: File): Observable<unknown> {
    return defer(() => from(prepared(file))).pipe(switchMap(photo => {
      if (!photo) {
        this.alertDialog.open(file.name, this.strings.gallery_photo_error, 'warning');
        return EMPTY;
      }
      const form = new FormData();
      form.append('file', photo, photo.name);
      form.append('consent', '1');

      return this.dataHandler.upload<GalleryPhoto>(ENDPOINT, form).pipe(tap(added => this.photos.push({ ...added, caption: '' })));
    }));
  }

  /** @description A photo of the choice is finished (also a refused one). */
  private uploaded(): void {
    const done = this.upload!.done + 1;
    this.upload = done < this.upload!.count ? { ...this.upload!, done } : null;
    this.cd.markForCheck();
  }

  /** @description Shows the loaded gallery. */
  private loaded(photos: GalleryPhoto[], error: boolean): void {
    this.photos = photos.map(photo => ({ ...photo, caption: photo.caption ?? '' }));
    this.loading = false;
    this.loadError = error;
    this.cd.markForCheck();
  }
}

/** @returns The photo ready to be sent, null for a file that is no photo. */
async function prepared(file: File): Promise<File | null> {
  const size = PHOTO_TYPES.includes(file.type) ? await readImageSize(file) : null;

  return size && !mediaImageTooLarge(size) ? prepareMediaImage(file, size, PHOTO_BOX, PHOTO_MAX_KB) : null;
}
