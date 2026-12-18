/**
 * @file gallery-section.component.ts
 * @path src/app/apps/web/public/home/gallery/gallery-section.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Photo gallery: a collage of tiles of different sizes; a tile opens its photo whole in a window
 *   with the previous and the next one (buttons, arrow keys, a swipe).
 * @usage `<app-gallery-section [photos]="…" />` inside the section `#galerie` of the home page - rendered
 *   only when there is a photo.
 * @dependencies BasePublicComponent (translations `gallery`), collage.ts, media.models (addresses of the
 *   files), PublicTextEditorService, RevealDirective, RevealWordsDirective, ZipDirective.
 * @note The window is a native `<dialog>`: the focus stays in it, Escape closes it and the focus returns to
 *   the tile. In the visual text editor of the admin it stays closed - a click there chooses the text.
 */

import { ChangeDetectionStrategy, Component, ElementRef, computed, inject, input, signal, viewChild } from '@angular/core';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { mediaSrcset, mediaUrl } from '../../../../../public/media/media.models';
import { PublicTextEditorService } from '../../../../../public/text-editor/public-text-editor.service';
import { RevealDirective } from '../../reveal/reveal.directive';
import { RevealWordsDirective } from '../../reveal/reveal-words.directive';
import { ZipDirective } from '../../reveal/zip.directive';
import { PublicGalleryPhoto } from '../../web-content.service';
import { collage } from './collage';

/** Shortest swipe to another photo (px). */
const SWIPE = 45;

@Component({
  selector: 'app-gallery-section',
  standalone: true,
  imports: [RevealDirective, RevealWordsDirective, ZipDirective],
  templateUrl: './gallery-section.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', './gallery-section.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class GallerySectionComponent extends BasePublicComponent {
  protected readonly translationKey = 'gallery';

  /** Photos in the order of the website. */
  readonly photos = input.required<PublicGalleryPhoto[]>();

  /** Photos with their tiles and addresses. */
  protected readonly tiles = computed(() => {
    const tiles = collage(this.photos().length);

    return this.photos().map((photo, index) => ({ ...photo, ...tiles[index], src: mediaUrl(photo.media.path), srcset: mediaSrcset(photo.media) || null }));
  });
  /** Position of the enlarged photo, null = the window is closed. */
  protected readonly opened = signal<number | null>(null);
  protected readonly enlarged = computed(() => this.tiles()[this.opened() ?? -1]);

  private readonly textEditor = inject(PublicTextEditorService);
  private readonly dialog = viewChild.required<ElementRef<HTMLDialogElement>>('dialog');
  /** Where the finger touched the enlarged photo. */
  private touched = 0;

  /**
   * @description Opens a photo in the window.
   * @param index Position of the photo.
   */
  protected open(index: number): void {
    if (this.textEditor.active) return;
    this.opened.set(index);
    this.dialog().nativeElement.showModal();
  }

  /** @description Closes the window (a button, the area beside the photo). */
  protected close(): void {
    this.dialog().nativeElement.close();
  }

  /**
   * @description Shows the next / the previous photo; after the last one comes the first one.
   * @param step 1 or -1.
   */
  protected move(step: number): void {
    const count = this.photos().length;
    this.opened.update(index => (index! + step + count) % count);
  }

  /** @param event Finger or mouse pressed on the window. */
  protected touch(event: PointerEvent): void {
    this.touched = event.clientX;
  }

  /** @param event Finger lifted: a movement to the side is a swipe. */
  protected release(event: PointerEvent): void {
    const distance = event.clientX - this.touched;
    if (event.pointerType === 'touch' && Math.abs(distance) >= SWIPE) this.move(distance < 0 ? 1 : -1);
  }
}
