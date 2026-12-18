/**
 * @file price-list-editor.component.spec.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/price-list-editor/price-list-editor.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of PriceListEditorComponent: loading, adding groups and items, moving, the choice
 *   of the drawing, saving the whole list, empty names and prices marked instead of sent, read-only mode. The shared logic
 *   (discard, errors, ends of the lists) is tested with the FAQ editor.
 * @dependencies
 * - src/testing/admin-test-helpers.ts (DataHandler / permission / i18n / alert stubs).
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';

import { PriceListEditorComponent } from './price-list-editor.component';
import { PRICE_ARTS } from '../../../../public/home/price-list/price-art/price-art.component';
import { AdminTestContext, createAdminTestContext } from '../../../../../../../testing/admin-test-helpers';

describe('PriceListEditorComponent', () => {
  let ctx: AdminTestContext;
  let fixture: ComponentFixture<PriceListEditorComponent>;
  let component: PriceListEditorComponent;
  const el = () => fixture.nativeElement as HTMLElement;
  const put = () => (ctx.dataHandler as any).put as jasmine.Spy;
  const rows = () => [
    { id: 1, name: 'Líčení', note: null, art: 'make_up', items: [{ id: 10, name: 'Denní', price: '1000' }, { id: 11, name: 'Večerní', price: '1590' }] },
    { id: 2, name: '', note: 'Poznámka', items: [{ id: 20, name: 'Kurz', price: 'od 500 Kč' }] },
  ];

  /** Creates the editor with the given rows of the API. */
  function create(list: unknown[] = rows()): void {
    (ctx.dataHandler as any).get.and.returnValue(of(list));
    fixture = TestBed.createComponent(PriceListEditorComponent);
    component = fixture.componentInstance;
    fixture.componentRef.setInput('hostLanguages', [{ code: 'cz', name: 'Čeština', active: true }]);
    fixture.detectChanges();
  }

  beforeEach(async () => {
    ctx = createAdminTestContext();
    await TestBed.configureTestingModule({ imports: [PriceListEditorComponent], providers: ctx.providers }).compileComponents();
  });

  /**
   * @description Loads web/price-list only; the first group is expanded with a row per item; nothing is
   *   unsaved and nothing is a missing translation.
   * @input two groups, the second one without a heading.
   * @output one GET; 2 rows with their values; the heading or the text that it has none; no warning.
   */
  it('loads the price list', () => {
    create();
    expect((ctx.dataHandler as any).get.calls.allArgs()).toEqual([['web/price-list']]);
    expect(el().querySelectorAll('.price-row').length).toBe(2);
    expect(component.entries.map(category => component.nameOf(category))).toEqual(['Líčení', 'web-content-editor.price_unnamed_category']);
    expect(component.entries.map(category => category.note)).toEqual(['', 'Poznámka']);
    expect(component.itemCount(component.entries[0])).toBe('web-content-editor.price_item_count');
    expect([component.isDirty, component.missingCount('cz'), el().querySelector('.ce-warning')]).toEqual([false, 0, null]);
  });

  /**
   * @description A new group comes with one empty item; items are added, moved to another group and
   *   removed; everything is sent at once in the order of the page.
   * @input addCategory filled in; addItem; Večerní moved to the second group; save.
   * @output PUT { categories } with ids of the kept rows and null of the new ones; not dirty afterwards.
   */
  it('edits the structure and saves the whole list', () => {
    create();
    component.addCategory();
    const added = component.entries[2];
    expect([added.items.length, added.open]).toEqual([1, true]);
    added.name = 'Svatba';
    Object.assign(added.items[0], { name: 'Nevěsta', price: '3000' });
    component.addItem(component.entries[1]);
    component.remove(component.entries[1].items, 1);
    component.moveItemTo(component.entries[0], 1, component.entries[1].key);
    expect(component.isDirty).toBeTrue();

    put().and.returnValue(of(rows()));
    component.save();
    expect(put().calls.mostRecent().args).toEqual(['web/price-list', { categories: [
      { id: 1, name: 'Líčení', note: '', art: 'make_up', items: [{ id: 10, name: 'Denní', price: '1000' }] },
      { id: 2, name: '', note: 'Poznámka', art: null, items: [{ id: 20, name: 'Kurz', price: 'od 500 Kč' }, { id: 11, name: 'Večerní', price: '1590' }] },
      { id: null, name: 'Svatba', note: '', art: null, items: [{ id: null, name: 'Nevěsta', price: '3000' }] },
    ] }]);
    expect(component.isDirty).toBeFalse();
  });

  /**
   * @description The drawing of a group: a radio button for none and for every drawing of the website, each
   *   with its name; the chosen one is sent.
   * @input the expanded group with make_up; another drawing, then none chosen; save.
   * @output 9 named radio buttons, the saved one checked, 8 tiles; PUT with `art` null.
   */
  it('chooses the drawing of a group', async () => {
    create();
    await fixture.whenStable();
    const radios = () => Array.from(el().querySelectorAll<HTMLInputElement>('.price-art input'));
    expect(radios().map(radio => radio.getAttribute('aria-label'))).toEqual(['none', ...PRICE_ARTS].map(key => `web-content-editor.price_art_${key}`));
    expect(radios().findIndex(radio => radio.checked)).toBe(1 + PRICE_ARTS.indexOf('make_up'));
    expect(el().querySelectorAll('.price-art app-price-art').length).toBe(PRICE_ARTS.length);

    radios()[4].click();
    expect([component.entries[0].art, component.isDirty]).toEqual(['wedding', true]);
    radios()[0].click();
    put().and.returnValue(of(rows()));
    component.save();
    expect(put().calls.mostRecent().args[1].categories[0].art).toBeNull();
  });

  /**
   * @description An item without a name or a price is not sent: Save expands its group, marks the empty
   *   fields and says why; once filled in, the list is saved.
   * @input the price of the collapsed second group emptied + save; filled in + save.
   * @output no PUT, the group open, 1 marked field with the focus, the warning; then a PUT and no mark.
   */
  it('marks the empty fields instead of saving', () => {
    create();
    document.body.appendChild(el());
    component.entries[1].items[0].price = '  ';
    component.changed();
    component.save();
    fixture.detectChanges();
    TestBed.tick(); // the focus comes after the rendering of the application
    expect(put()).not.toHaveBeenCalled();
    expect(component.entries[1].open).toBeTrue();
    expect(el().querySelectorAll('.ce-input--missing').length).toBe(1);
    expect(Array.from(el().querySelectorAll('[aria-invalid="true"]'))).toEqual([document.activeElement!]);
    expect(el().querySelector('.ce-warning')!.getAttribute('role')).toBe('alert');

    component.entries[1].items[0].price = '600 Kč';
    component.changed();
    put().and.returnValue(of(rows()));
    component.save();
    fixture.detectChanges();
    expect(put()).toHaveBeenCalledTimes(1);
    expect(el().querySelector('.ce-input--missing, .ce-warning')).toBeNull();
  });

  /**
   * @description Without the update permission nothing can be changed; an empty list says so.
   * @input view permission only; then no group.
   * @output read-only fields, no buttons of the list; the empty text.
   */
  it('is read-only without the update permission', () => {
    ctx.permissions.granted = new Set(['web-edit-website-view']);
    create();
    expect(Array.from(el().querySelectorAll<HTMLInputElement>('.ce-input')).every(input => input.readOnly)).toBeTrue();
    expect(el().querySelector<HTMLFieldSetElement>('.price-arts')!.disabled).toBeTrue();
    expect(el().querySelector('.ce-add-btn, .ce-icon-btn, .ce-btn')).toBeNull();

    create([]);
    expect(el().querySelector('.ce-empty')).not.toBeNull();
  });
});
