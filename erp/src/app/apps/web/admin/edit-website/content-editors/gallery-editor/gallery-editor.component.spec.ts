/**
 * @file gallery-editor.component.spec.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/gallery-editor/gallery-editor.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of GalleryEditorComponent: loading, uploading more photos with the consent (a file
 *   that is no photo left out), order and descriptions saved at once and one after another, deleting after a
 *   confirmation, loading again after a refused change, read-only mode.
 * @dependencies
 * - src/testing/admin-test-helpers.ts (DataHandler / permission / i18n / dialog stubs); canvas of the browser.
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { Subject, of, throwError } from 'rxjs';

import { GalleryEditorComponent } from './gallery-editor.component';
import { AdminTestContext, createAdminTestContext } from '../../../../../../../testing/admin-test-helpers';

describe('GalleryEditorComponent', () => {
  let ctx: AdminTestContext;
  let fixture: ComponentFixture<GalleryEditorComponent>;
  let component: GalleryEditorComponent;
  let api: Record<'get' | 'put' | 'delete' | 'upload', jasmine.Spy>;
  const el = () => fixture.nativeElement as HTMLElement;
  const row = (id: number, caption: string | null = null) => ({ id, caption, media: { type: 'image', path: `${id}.webp`, variants: [], poster_path: null, width: 8, height: 6 } });
  const ids = () => component.photos.map(photo => photo.id);

  /** Creates the editor with the given photos. */
  function create(rows: unknown[] = [row(1, 'První'), row(2), row(3)]): void {
    api.get.and.returnValue(of(rows));
    fixture = TestBed.createComponent(GalleryEditorComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  }

  /** `change` of the file input with the given files. */
  const picked = (...files: File[]) => ({ target: { files, value: 'x' } }) as unknown as Event;

  /** A small PNG file. */
  async function png(): Promise<File> {
    const canvas = document.createElement('canvas');
    Object.assign(canvas, { width: 8, height: 6 });
    const blob = await new Promise<Blob>(resolve => canvas.toBlob(result => resolve(result!), 'image/png'));
    return new File([blob], 'photo.png', { type: 'image/png' });
  }

  beforeEach(async () => {
    ctx = createAdminTestContext();
    api = ctx.dataHandler as any;
    await TestBed.configureTestingModule({ imports: [GalleryEditorComponent], providers: ctx.providers }).compileComponents();
  });

  /**
   * @description Loads web/gallery; photos can be added only after the consent is ticked.
   * @input three photos; the check box.
   * @output three cards; the button disabled, then enabled.
   */
  it('loads the gallery and asks for the consent', () => {
    create();
    expect(api.get.calls.allArgs()).toEqual([['web/gallery']]);
    expect(Array.from(el().querySelectorAll<HTMLImageElement>('.gallery-preview')).map(image => image.alt)).toEqual(['První', '', '']);
    const add = () => el().querySelector<HTMLButtonElement>('.gallery-add .ce-btn')!.disabled;
    expect([component.consent, add()]).toEqual([false, true]);
    el().querySelector<HTMLInputElement>('.gallery-consent input')!.click();
    fixture.detectChanges();
    expect([component.consent, add()]).toEqual([true, false]);
  });

  /**
   * @description The chosen photos go one after another with the confirmed consent; a file that is no photo
   *   only says so. The consent is asked again for the next choice.
   * @input a photo, a text file, a photo; an empty choice.
   * @output progress of 3; two uploads with file + consent, the new photos at the end; one message; the
   *   consent off; no upload running.
   */
  it('uploads the chosen photos', async () => {
    create([row(1)]);
    component.consent = true;
    let next = 10;
    api.upload.and.callFake(() => of(row(next++)));
    component.addPhotos(picked(await png(), new File(['x'], 'notes.txt', { type: 'text/plain' }), await png()));
    expect([component.consent, component.upload]).toEqual([false, { done: 0, count: 3 }]);
    expect(component.uploadText).toBe('web-content-editor.gallery_uploading');
    await new Promise<void>(resolve => {
      const timer = setInterval(() => { if (!component.upload) { clearInterval(timer); resolve(); } }, 10);
    });
    expect(ids()).toEqual([1, 10, 11]);
    const form = api.upload.calls.first().args[1] as FormData;
    expect([api.upload.calls.first().args[0], (form.get('file') as File).name, form.get('consent')]).toEqual(['web/gallery', 'photo.png', '1']);
    expect(ctx.alert.open).toHaveBeenCalledOnceWith('notes.txt', 'web-content-editor.gallery_photo_error', 'warning');

    component.addPhotos(picked());
    expect(component.upload).toBeNull();
  });

  /**
   * @description Moves and descriptions are saved at once; a change waits for the one before it and sends the
   *   state of its turn.
   * @input the third photo forward; a description while the first answer is not back yet.
   * @output one PUT with the new order; the second one only after the first answer, with the description.
   */
  it('saves the order and the descriptions one after another', () => {
    create();
    const answer = new Subject<unknown>();
    api.put.and.returnValue(answer);
    component.move(2, -1);
    expect(ids()).toEqual([1, 3, 2]);
    component.photos[1].caption = 'Druhá';
    component.save();
    expect(api.put).toHaveBeenCalledTimes(1);
    answer.next([]);
    answer.complete();
    expect(api.put).toHaveBeenCalledTimes(2);
    expect(api.put.calls.mostRecent().args).toEqual(['web/gallery', { photos: [{ id: 1, caption: 'První' }, { id: 3, caption: 'Druhá' }, { id: 2, caption: '' }] }]);
  });

  /**
   * @description A photo is deleted only after the confirmation.
   * @input refused; confirmed.
   * @output nothing; DELETE web/gallery/2, the photo gone.
   */
  it('deletes a photo after a confirmation', async () => {
    create();
    api.delete.and.returnValue(of(null));
    ctx.confirm.open.and.resolveTo(false);
    await component.remove(component.photos[1]);
    expect(api.delete).not.toHaveBeenCalled();
    ctx.confirm.open.and.resolveTo(true);
    await component.remove(component.photos[1]);
    expect(api.delete).toHaveBeenCalledOnceWith('web/gallery/2');
    expect(ids()).toEqual([1, 3]);
  });

  /**
   * @description After a refused change the gallery is loaded again and further changes work.
   * @input PUT fails (another admin added a photo); a next move; the loading itself fails.
   * @output the fresh list; a second PUT; the error text.
   */
  it('loads the gallery again after a refused change', () => {
    create();
    api.get.and.returnValue(of([row(1), row(2), row(3), row(4)]));
    api.put.and.returnValue(throwError(() => new Error('422')));
    component.move(0, 1);
    expect(ids()).toEqual([1, 2, 3, 4]);
    api.get.and.returnValue(throwError(() => new Error('down')));
    component.move(0, 1);
    expect(api.put).toHaveBeenCalledTimes(2);
    fixture.detectChanges();
    expect(el().querySelector('.ce-error')).not.toBeNull();
  });

  /**
   * @description Without the update permission nothing can be changed; an empty and a full gallery say so.
   * @input view permission only; no photo; as many photos as possible with the permission.
   * @output read-only descriptions, no buttons; the empty text; no row for adding.
   */
  it('is read-only without the update permission', () => {
    ctx.permissions.granted = new Set(['web-edit-website-view']);
    create();
    expect(Array.from(el().querySelectorAll<HTMLInputElement>('.ce-input')).every(input => input.readOnly)).toBeTrue();
    expect(el().querySelector('button, input[type="file"]')).toBeNull();
    create([]);
    expect(el().querySelector('.ce-empty')).not.toBeNull();

    ctx.permissions.granted = new Set(['web-edit-website-update']);
    create(Array.from({ length: component.MAX_PHOTOS }, (_, index) => row(index + 1)));
    expect(el().querySelector('.gallery-add')).toBeNull();
  });
});
