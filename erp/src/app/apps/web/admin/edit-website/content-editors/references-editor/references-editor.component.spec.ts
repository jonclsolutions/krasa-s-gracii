/**
 * @file references-editor.component.spec.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/references-editor/references-editor.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of ReferencesEditorComponent: loading, a new reference without the consent, the
 *   photo (chosen, scaled down, refused, removed, discarded), saving the whole list, empty names and texts
 *   marked instead of sent, read-only mode.
 * @dependencies
 * - src/testing/admin-test-helpers.ts (DataHandler / permission / i18n / alert stubs); canvas of the browser.
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';

import { ReferencesEditorComponent } from './references-editor.component';
import { AdminTestContext, createAdminTestContext } from '../../../../../../../testing/admin-test-helpers';

describe('ReferencesEditorComponent', () => {
  let ctx: AdminTestContext;
  let fixture: ComponentFixture<ReferencesEditorComponent>;
  let component: ReferencesEditorComponent;
  const el = () => fixture.nativeElement as HTMLElement;
  const put = () => (ctx.dataHandler as any).put as jasmine.Spy;
  const PHOTO = 'data:image/gif;base64,R0lGODlhAQABAAAAACwAAAAAAQABAAA=';
  const rows = () => [
    { id: 1, name: 'Jana', detail: 'Praha', text: 'Děkuji', consent: true, photo_url: PHOTO },
    { id: 2, name: 'Petra', detail: null, text: 'Skvělé', consent: false, photo_url: null },
  ];

  /** Creates the editor with the given rows of the API. */
  function create(list: unknown[] = rows()): void {
    (ctx.dataHandler as any).get.and.returnValue(of(list));
    fixture = TestBed.createComponent(ReferencesEditorComponent);
    component = fixture.componentInstance;
    fixture.componentRef.setInput('hostLanguages', [{ code: 'cz', name: 'Čeština', active: true }]);
    fixture.detectChanges();
  }

  /** PNG file of the given size. */
  async function png(width: number, height: number): Promise<File> {
    const canvas = document.createElement('canvas');
    Object.assign(canvas, { width, height });
    canvas.getContext('2d')!.fillRect(0, 0, width, height);
    const blob = await new Promise<Blob>(resolve => canvas.toBlob(result => resolve(result!), 'image/png'));
    return new File([blob], 'photo.png', { type: 'image/png' });
  }

  /** `change` of the file input with the given files. */
  const picked = (...files: File[]) => ({ target: { files, value: 'C:\\fakepath' } }) as unknown as Event;

  beforeEach(async () => {
    ctx = createAdminTestContext();
    await TestBed.configureTestingModule({ imports: [ReferencesEditorComponent], providers: ctx.providers }).compileComponents();
  });

  /**
   * @description Loads web/references only; a reference without the consent says it is not on the website.
   * @input two references, the second one without the consent, a detail and a photo.
   * @output one GET; both collapsed; one note; nothing unsaved.
   */
  it('loads the references', () => {
    create();
    expect((ctx.dataHandler as any).get.calls.allArgs()).toEqual([['web/references']]);
    expect(Array.from(el().querySelectorAll('.ce-entry-title')).map(title => title.textContent)).toEqual(['Jana', 'Petra']);
    expect(el().querySelectorAll('.reference-hidden').length).toBe(1);
    expect(el().querySelector('.ce-entry-body')).toBeNull();
    expect([component.isDirty, component.entries[1].detail]).toEqual([false, '']);
  });

  /**
   * @description A new reference starts without the consent; the whole list is sent at once in the order of
   *   the page, an unchanged photo only as its address.
   * @input addReference filled in, moved to the top; the photo of Jana removed; save.
   * @output PUT { references }; the state of the answer; not dirty.
   */
  it('adds a reference and saves the whole list', () => {
    create();
    component.addReference();
    const added = component.entries[2];
    expect([added.consent, added.open, component.nameOf(added)]).toEqual([false, true, 'web-content-editor.reference_unnamed']);
    Object.assign(added, { name: 'Eva', text: 'Moc hezké', consent: true });
    component.move(component.entries, 2, -1);
    component.setPhoto(component.entries[0], null);

    put().and.returnValue(of(rows()));
    component.save();
    expect(put().calls.mostRecent().args).toEqual(['web/references', { references: [
      { id: 1, name: 'Jana', detail: 'Praha', text: 'Děkuji', consent: true, photo: null },
      { id: null, name: 'Eva', detail: '', text: 'Moc hezké', consent: true, photo_url: null },
      { id: 2, name: 'Petra', detail: '', text: 'Skvělé', consent: false, photo_url: null },
    ] }]);
    expect(component.isDirty).toBeFalse();
  });

  /**
   * @description A chosen photo is scaled down and shown at once; a discard returns the saved one.
   * @input PNG 1600 × 1200 for Jana; discard; no file.
   * @output a data URL of an image 683 × 512 in the payload and the preview; the saved address; no change.
   */
  it('takes a photo', async () => {
    create();
    component.toggle(component.entries[0]);
    await component.choosePhoto(component.entries[0], picked(await png(1600, 1200)));
    fixture.detectChanges();
    const photo = component.entries[0].photo!;
    expect(photo).toMatch(/^data:image\/(webp|png);base64,/);
    expect(el().querySelector<HTMLImageElement>('.reference-photo img')!.src).toBe(photo);
    const image = new Image();
    image.src = photo;
    await image.decode();
    expect([image.naturalWidth, image.naturalHeight]).toEqual([683, 512]);
    expect(component.isDirty).toBeTrue();

    component.discard();
    expect([component.entries[0].photoUrl, component.isDirty]).toEqual([PHOTO, false]);
    await component.choosePhoto(component.entries[0], picked());
    expect(component.isDirty).toBeFalse();
  });

  /**
   * @description Another type and a file that is no image are refused with a message.
   * @input a text file; a text named as a PNG.
   * @output two warnings; no change.
   */
  it('refuses what is not a photo', async () => {
    create();
    await component.choosePhoto(component.entries[0], picked(new File(['x'], 'a.txt', { type: 'text/plain' })));
    await component.choosePhoto(component.entries[0], picked(new File(['x'], 'a.png', { type: 'image/png' })));
    expect(ctx.alert.open.calls.allArgs()).toEqual(Array(2).fill(['web-content-editor.reference_photo_error_title', 'web-content-editor.reference_photo_error', 'warning']));
    expect(component.isDirty).toBeFalse();
  });

  /**
   * @description A reference without a name or a text is not sent: Save expands it and marks the fields.
   * @input the name and the text of the collapsed second reference emptied; save.
   * @output no PUT; the reference open, two marked fields, the warning.
   */
  it('marks the empty fields instead of saving', () => {
    create();
    Object.assign(component.entries[1], { name: ' ', text: '' });
    component.changed();
    component.save();
    fixture.detectChanges();
    expect(put()).not.toHaveBeenCalled();
    expect(el().querySelectorAll('[aria-invalid="true"]').length).toBe(2);
    expect(el().querySelector('.ce-warning')!.getAttribute('role')).toBe('alert');
  });

  /**
   * @description Without the update permission nothing can be changed; an empty list says so.
   * @input view permission only, the first reference expanded; then no reference.
   * @output read-only fields, the consent disabled, no buttons; the empty text.
   */
  it('is read-only without the update permission', () => {
    ctx.permissions.granted = new Set(['web-edit-website-view']);
    create();
    component.toggle(component.entries[0]);
    fixture.detectChanges();
    expect(Array.from(el().querySelectorAll<HTMLInputElement>('.ce-input')).map(input => input.readOnly)).toEqual([true, true, true]);
    expect(el().querySelector('.ce-add-btn, .ce-icon-btn, .ce-btn, input[type="file"]')).toBeNull();

    create([]);
    expect(el().querySelector('.ce-empty')).not.toBeNull();
  });
});
