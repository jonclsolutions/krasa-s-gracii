/**
 * @file references-editor.component.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/references-editor/references-editor.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Editor of the references of the customers on the public website (web/edit-website, tab
 *   Reference; API web/references): name, an optional detail, the text, an optional photo and the consent of
 *   the customer; add, reorder, remove - saved at once, also with the photos.
 * @usage `<app-references-editor (dirtyChange)="setTabDirty('references', $event)"></app-references-editor>`
 * @dependencies
 * - RequiredTextsEditorBase (loading, save / discard, order of the entries, marks of the empty fields).
 * - media-slots.models: the photo is scaled down in the browser before it is sent.
 * - UserAvatarComponent: preview of the photo, the silhouette without one.
 * @note GDPR: the consent is never ticked in advance and a reference without it stays off the website; it
 *   can be saved as a draft meanwhile.
 */

import { ChangeDetectionStrategy, Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { StickyBarDirective } from '../../../../../../shared/directives/sticky-bar.directive';
import { UserAvatarComponent } from '../../../../../../admin/components/user-avatar/user-avatar.component';
import { mediaImageTooLarge, prepareMediaImage, readImageSize } from '../../../../../../admin/components/media-slots/media-slots.models';
import { RequiredTextsEditorBase, textOf } from '../required-texts-editor.base';
import { ReferenceDraft } from '../content-editor.model';

/** Place of the photo: a circle; sent twice as large as it is stored, at most 1000 kB (WebReferenceController). */
const PHOTO_BOX = { width: 1, height: 1, maxWidth: 512 };
const PHOTO_MAX_KB = 1000;
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/**
 * @description Tab of the references on the texts page.
 * @usage Panel of the tab `references` (EditWebsiteComponent).
 * @note Read-only without the permission web-edit-website-update.
 */
@Component({
  selector: 'app-references-editor',
  standalone: true,
  imports: [FormsModule, StickyBarDirective, UserAvatarComponent],
  templateUrl: './references-editor.component.html',
  styleUrls: ['../content-editor.css', './references-editor.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ReferencesEditorComponent extends RequiredTextsEditorBase<ReferenceDraft> {
  protected readonly endpoint = 'web/references';
  protected readonly payloadKey = 'references';

  /** Same limits as the API (WebReferenceController). */
  readonly MAX_NAME = 80;
  readonly MAX_DETAIL = 120;
  readonly MAX_TEXT = 1000;

  readonly accept = PHOTO_TYPES.join(',');

  protected fromApi(rows: any[]): ReferenceDraft[] {
    return rows.map(row => ({
      key: this.newKey(),
      id: row.id,
      name: textOf(row.name),
      detail: textOf(row.detail),
      text: textOf(row.text),
      consent: row.consent === true,
      photoUrl: row.photo_url ?? null,
      open: false,
    }));
  }

  /** @description Rows to save; an unchanged photo is only its address (the API ignores it, a discard needs it). */
  protected toPayload(entries: ReferenceDraft[]): unknown[] {
    return entries.map(({ id, name, detail, text, consent, photo, photoUrl }) => ({
      id, name, detail, text, consent, ...(photo === undefined ? { photo_url: photoUrl } : { photo }),
    }));
  }

  protected blankIn(reference: ReferenceDraft): number {
    return [reference.name, reference.text].filter(text => this.isBlank(text)).length;
  }

  /** @description Adds an empty reference at the end (expanded, without the consent). */
  addReference(): void {
    this.entries.push({ key: this.newKey(), id: null, name: '', detail: '', text: '', consent: false, photoUrl: null, open: true });
    this.changed();
  }

  /**
   * @param reference The reference.
   * @returns Its name, or that it has none.
   */
  nameOf(reference: ReferenceDraft): string {
    return reference.name.trim() || this.strings.reference_unnamed;
  }

  /**
   * @description Takes a chosen photo: scaled down in the browser, shown at once, sent with Save.
   * @param reference The reference.
   * @param event `change` of the file input.
   */
  async choosePhoto(reference: ReferenceDraft, event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';   // the same file can be picked again
    if (!file) return;

    const size = PHOTO_TYPES.includes(file.type) ? await readImageSize(file) : null;
    const photo = size && !mediaImageTooLarge(size) ? await prepareMediaImage(file, size, PHOTO_BOX, PHOTO_MAX_KB) : null;
    if (!photo) {
      this.alertDialog.open(this.strings.reference_photo_error_title, this.strings.reference_photo_error, 'warning');
      return;
    }
    this.setPhoto(reference, await dataUrlOf(photo));
  }

  /**
   * @description Sets or removes the photo (saved with Save).
   * @param reference The reference.
   * @param photo Data URL, null = the silhouette.
   */
  setPhoto(reference: ReferenceDraft, photo: string | null): void {
    reference.photo = photo;
    reference.photoUrl = photo;
    this.changed();
  }
}

/** @returns The file as a data URL. */
function dataUrlOf(file: File): Promise<string> {
  return new Promise(resolve => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result as string);
    reader.readAsDataURL(file);
  });
}
