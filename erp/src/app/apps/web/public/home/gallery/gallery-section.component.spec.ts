/**
 * @file gallery-section.component.spec.ts
 * @path src/app/apps/web/public/home/gallery/gallery-section.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of the photo gallery: the tiles of the collage fill the grid for any number of
 *   photos, the names of the tiles, the window with the enlarged photo (buttons, arrow keys, swipe, closing)
 *   and the gallery in the visual text editor.
 * @dependencies createPublicPageContext (translations), PublicTextEditorService.
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';

import { GallerySectionComponent } from './gallery-section.component';
import { TileSize, collage } from './collage';
import { PublicTextEditorService } from '../../../../../public/text-editor/public-text-editor.service';
import { createPublicPageContext } from '../../../../../../testing/public-test-helpers';

describe('collage', () => {
  /**
   * @description Any number of photos fills whole blocks of the grid - 8 cells, only a photo alone takes 4 -
   *   and the big tiles change sides.
   * @input 0 to 40 photos; 10 photos.
   * @output a tile per photo, a multiple of 8 cells; big tiles left, right.
   */
  it('has no hole', () => {
    const cells: Record<TileSize, number> = { big: 4, tall: 2, small: 1, single: 4 };
    for (let count = 0; count <= 40; count++) {
      const tiles = collage(count);
      expect(tiles.length).toBe(count);
      if (count !== 1) expect(tiles.reduce((sum, tile) => sum + cells[tile.size], 0) % 8).toBe(0);
    }
    expect(collage(1)).toEqual([{ size: 'single', right: false }]);
    expect(collage(10).filter(tile => tile.size === 'big').map(tile => tile.right)).toEqual([false, true]);
  });
});

describe('GallerySectionComponent', () => {
  let fixture: ComponentFixture<GallerySectionComponent>;
  const el = () => fixture.nativeElement as HTMLElement;
  const photo = (id: number, caption: string, variants: object[] = []) => ({ id, caption, media: { type: 'image' as const, path: `media/web/${id}.webp`, variants, poster_path: null, width: 800, height: 600 } });
  const PHOTOS = [photo(1, 'Wedding', [{ width: 480, path: 'media/web/1-480.webp' }, { width: 800, path: 'media/web/1.webp' }]), photo(2, ''), photo(3, 'Day')];
  const dialog = () => el().querySelector('dialog')!;
  const shown = () => { fixture.detectChanges(); return dialog().open ? el().querySelector('.viewer-count')!.textContent : null; };
  const open = (index: number) => el().querySelectorAll<HTMLButtonElement>('.tile-button')[index].click();
  const press = (selector: string) => el().querySelector<HTMLButtonElement>(selector)!.click();

  /** Creates the gallery with the given photos, optionally in the visual text editor. */
  function create(photos: unknown[] = PHOTOS, editor = false): void {
    const ctx = createPublicPageContext({ translations: { gallery: { heading: 'Photos', lead: 'Work', open: 'Enlarge photo', close: 'Close', previous: 'Previous', next: 'Next' } } });
    TestBed.configureTestingModule({ imports: [GallerySectionComponent], providers: ctx.providers });
    if (editor) Object.defineProperty(TestBed.inject(PublicTextEditorService), 'active', { value: true });
    fixture = TestBed.createComponent(GallerySectionComponent);
    fixture.componentRef.setInput('photos', photos);
    document.body.appendChild(fixture.nativeElement);
    fixture.detectChanges();
  }

  afterEach(() => {
    if (dialog().open) dialog().close();
    fixture.destroy();
  });

  /**
   * @description A tile per photo: the widths of the photo, the description when there is one, a name of
   *   the button with the number.
   * @input three photos, the first one in two widths, the second one without a description.
   * @output sizes big, tall, tall; srcset only of the first one; two descriptions; the names.
   */
  it('shows the collage', () => {
    create();
    expect(Array.from(el().querySelectorAll('.tile')).map(tile => tile.className.match(/tile--\w+/)![0])).toEqual(['tile--big', 'tile--tall', 'tile--tall']);
    expect(Array.from(el().querySelectorAll('.tile-photo')).map(image => !!image.getAttribute('srcset'))).toEqual([true, false, false]);
    expect(Array.from(el().querySelectorAll('.tile-caption')).map(caption => caption.textContent)).toEqual(['Wedding', 'Day']);
    expect(Array.from(el().querySelectorAll('.tile-button')).map(button => button.getAttribute('aria-label'))).toEqual(['Enlarge photo 1: Wedding', 'Enlarge photo 2', 'Enlarge photo 3: Day']);
  });

  /**
   * @description The window goes through the photos in a circle by the buttons and the arrow keys and is closed
   *   by its button or by a click beside the photo (not on it).
   * @input open the 2nd; next; next; the key ArrowLeft twice, ArrowRight; a click on the photo, beside it;
   *   open again, the button.
   * @output 2, 3, 1, 3 and back; still open; closed; closed.
   */
  it('goes through the photos in the window', () => {
    create();
    open(1);
    expect(shown()).toBe('2 / 3');
    expect(el().querySelector('.viewer-caption')).toBeNull();
    press('.viewer-button--next');
    expect(shown()).toBe('3 / 3');
    press('.viewer-button--next');
    expect(shown()).toBe('1 / 3');
    press('.viewer-button--previous');
    expect([shown(), el().querySelector('.viewer-caption')!.textContent]).toEqual(['3 / 3', 'Day']);
    const key = (name: string) => dialog().dispatchEvent(new KeyboardEvent('keydown', { key: name }));
    key('ArrowLeft');
    expect(shown()).toBe('2 / 3');
    key('ArrowRight');
    expect(shown()).toBe('3 / 3');
    press('.viewer-photo');
    expect(shown()).toBe('3 / 3');
    press('.viewer-stage');
    expect(dialog().open).toBeFalse();
    open(0);
    expect(shown()).toBe('1 / 3');
    press('.viewer-button--close');
    expect(dialog().open).toBeFalse();
  });

  /**
   * @description A swipe to the left shows the next photo, to the right the previous one; a short movement and
   *   a mouse do nothing. The wheel does not scroll the page behind.
   * @input pointer events with 100, -100, 20 px of a finger and 100 px of a mouse; a wheel event.
   * @output 2, 1, 1, 1; the wheel cancelled.
   */
  it('follows a swipe', () => {
    create();
    open(0);
    const swipe = (distance: number, pointerType = 'touch') => {
      dialog().dispatchEvent(new PointerEvent('pointerdown', { clientX: 200, pointerType }));
      dialog().dispatchEvent(new PointerEvent('pointerup', { clientX: 200 - distance, pointerType }));
      return shown();
    };
    expect([swipe(100), swipe(-100), swipe(20), swipe(100, 'mouse')]).toEqual(['2 / 3', '1 / 3', '1 / 3', '1 / 3']);
    const wheel = new WheelEvent('wheel', { cancelable: true });
    dialog().dispatchEvent(wheel);
    expect(wheel.defaultPrevented).toBeTrue();
  });

  /**
   * @description One photo has no buttons to another one.
   * @input one photo, opened.
   * @output only the button to close.
   */
  it('has nowhere to go with one photo', () => {
    create([photo(1, '')]);
    open(0);
    expect(shown()).toBe('1 / 1');
    expect(el().querySelectorAll('.viewer-button').length).toBe(1);
  });

  /**
   * @description In the visual text editor a click chooses a text, the window stays closed.
   * @input editor mode; a click on a tile.
   * @output closed.
   */
  it('stays closed in the visual text editor', () => {
    create(PHOTOS, true);
    open(0);
    expect(shown()).toBeNull();
  });
});
