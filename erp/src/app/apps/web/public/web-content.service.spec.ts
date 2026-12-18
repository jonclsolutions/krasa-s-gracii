/**
 * @file web-content.service.spec.ts
 * @path src/app/apps/web/public/web-content.service.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of WebContentService: one shared request of the FAQ, a failed
 *   request gives [] and is tried again next time; localizedText, priceText picks the current
 *   language ('Cannot load text' when missing).
 * @dependencies
 * - PublicDataService stub (get).
 */

import { TestBed } from '@angular/core/testing';
import { of, throwError } from 'rxjs';

import { MISSING_TEXT, WebContentService, localizedText, priceText } from './web-content.service';
import { PublicDataService } from '../../../shared/services/public-data.service';
import { PublicTextEditorService } from '../../../public/text-editor/public-text-editor.service';
import { scanMarks } from '../../../public/text-editor/text-editor-markers';

describe('WebContentService', () => {
  let service: WebContentService;
  let get: jasmine.Spy;

  beforeEach(() => {
    get = jasmine.createSpy('get');
    TestBed.configureTestingModule({ providers: [{ provide: PublicDataService, useValue: { get } }] });
    service = TestBed.inject(WebContentService);
  });

  /**
   * @description The list is requested once and shared by every subscriber.
   * @input faq() twice.
   * @output GET public/web/faq once; the answer passed on twice.
   */
  it('shares one request', () => {
    get.and.returnValue(of([{ id: 1 }]));
    const results: unknown[] = [];
    service.faq().subscribe(r => results.push(r));
    service.faq().subscribe(r => results.push(r));

    expect(get.calls.allArgs()).toEqual([['public/web/faq']]);
    expect(results).toEqual([[{ id: 1 }], [{ id: 1 }]]);
  });

  /**
   * @description A failed request answers [] and is not cached.
   * @input GET fails, then succeeds.
   * @output [] then the list; two requests.
   */
  it('answers [] after an error and tries again', () => {
    get.and.returnValue(throwError(() => new Error('down')));
    let first: unknown;
    service.faq().subscribe(r => (first = r));
    expect(first).toEqual([]);

    get.and.returnValue(of([{ id: 2 }]));
    let second: unknown;
    service.faq().subscribe(r => (second = r));
    expect(second).toEqual([{ id: 2 }]);
    expect(get).toHaveBeenCalledTimes(2);
  });

  /**
   * @description Text of the current language; missing / blank = placeholder.
   * @input { cz, en: ' ' } in cz / en; null in de.
   * @output text; MISSING_TEXT twice.
   */
  it('picks the text of the current language', () => {
    const text = { cz: 'Ahoj', en: ' ' };
    expect(localizedText(text, 'cz')).toBe('Ahoj');
    expect(localizedText(text, 'en')).toBe(MISSING_TEXT);
    expect(localizedText(null, 'de')).toBe(MISSING_TEXT);
  });

  /**
   * @description In the visual text editor of the admin the texts of the content are marked with
   *   their part of the admin (blue outline); identifiers stay.
   * @input editor mode; GET public/web/faq answers a category
   * @output name.cz marked as content of faq; id unchanged
   */
  it('marks the content for the visual text editor', () => {
    const editor = TestBed.inject(PublicTextEditorService);
    Object.defineProperty(editor, 'active', { value: true });
    get.and.returnValue(of([{ id: 4, name: { cz: 'Obecné' }, items: [] }]));
    let list: any[] = [];
    service.faq().subscribe(r => (list = r));
    const marks = scanMarks(list[0].name.cz);
    expect(editor.entry(marks[0].index!)).toEqual({ kind: 'content', section: 'faq' });
    expect(list[0].id).toBe(4);
  });

  /**
   * @description A bare number becomes a price; inside a text a number keeps together with its currency.
   * @input '10000', ' 1 590 ', '500', a text with two prices, a text without a number.
   * @output thousands divided + Kč; the text with non-breaking spaces; the text unchanged.
   */
  it('writes a price', () => {
    const plain = (price: string) => priceText(price).replace(/\u00a0/g, '~');
    expect(['10000', ' 1 590 ', '500', '1234567'].map(plain)).toEqual(['10~000~Kč', '1~590~Kč', '500~Kč', '1~234~567~Kč']);
    expect(plain('3 000 Kč + zkouška 1 000 Kč')).toBe('3~000~Kč + zkouška 1~000~Kč');
    expect(plain('dohodou')).toBe('dohodou');
  });

  /**
   * @description The price list is requested once, its prices are written; in the visual editor its texts
   *   are marked with their part of the admin, a missing note stays empty.
   * @input GET public/web/price-list, twice; the same in the editor mode.
   * @output one request; the list; marks of price_list in the name and the price, the key of the drawing
   *   without one, note ''.
   */
  it('loads the price list', () => {
    get.and.returnValue(of([{ id: 1, name: 'Líčení', note: null, art: 'make_up', items: [{ id: 2, name: 'Denní', price: '1000' }] }]));
    let list: any[] = [];
    service.priceList().subscribe(r => (list = r));
    service.priceList().subscribe();
    expect(get.calls.allArgs()).toEqual([['public/web/price-list']]);
    expect(list).toEqual([{ id: 1, name: 'Líčení', note: '', art: 'make_up', items: [{ id: 2, name: 'Denní', price: '1\u00a0000\u00a0Kč' }] }]);

    const editor = TestBed.inject(PublicTextEditorService);
    Object.defineProperty(editor, 'active', { value: true });
    get.and.returnValue(throwError(() => new Error('down')));
    const marked = TestBed.runInInjectionContext(() => new WebContentService());
    marked.priceList().subscribe(r => (list = r));
    expect(list).toEqual([]);
    get.and.returnValue(of([{ id: 1, name: 'Líčení', note: null, art: 'make_up', items: [{ id: 2, name: 'Denní', price: '1000' }] }]));
    marked.priceList().subscribe(r => (list = r));
    expect(list[0].art).toBe('make_up');
    for (const text of [list[0].name, list[0].items[0].name, list[0].items[0].price]) {
      expect(editor.entry(scanMarks(text)[0].index!)).toEqual({ kind: 'content', section: 'price_list' });
    }
    expect(list[0].note).toBe('');
  });

  /**
   * @description The gallery is requested once, a missing description is an empty text; in the visual editor
   *   the descriptions are marked with their part of the admin, the files stay.
   * @input GET public/web/gallery, twice; the same in the editor mode after a failed request.
   * @output one request; the list; the mark of gallery, '' without a description, the same medium.
   */
  it('loads the gallery', () => {
    const media = { type: 'image', path: 'media/web/a.webp', variants: [] };
    get.and.returnValue(of([{ id: 1, caption: 'Líčení', media }, { id: 2, caption: null, media }]));
    let list: any[] = [];
    service.gallery().subscribe(r => (list = r));
    service.gallery().subscribe();
    expect(get.calls.allArgs()).toEqual([['public/web/gallery']]);
    expect(list).toEqual([{ id: 1, caption: 'Líčení', media }, { id: 2, caption: '', media }]);

    const editor = TestBed.inject(PublicTextEditorService);
    Object.defineProperty(editor, 'active', { value: true });
    get.and.returnValue(throwError(() => new Error('down')));
    const marked = TestBed.runInInjectionContext(() => new WebContentService());
    marked.gallery().subscribe(r => (list = r));
    expect(list).toEqual([]);
    get.and.returnValue(of([{ id: 1, caption: 'Líčení', media }, { id: 2, caption: null, media }]));
    marked.gallery().subscribe(r => (list = r));
    expect(editor.entry(scanMarks(list[0].caption)[0].index!)).toEqual({ kind: 'content', section: 'gallery' });
    expect([list[1].caption, list[0].media]).toEqual(['', media]);
  });

  /**
   * @description The references are requested once, a missing detail is an empty text; in the visual editor
   *   their texts are marked with their part of the admin, the address of the photo stays.
   * @input GET public/web/references, twice; the same in the editor mode.
   * @output one request; the list; marks of references in the name and the text, the same address.
   */
  it('loads the references', () => {
    const row = { id: 1, name: 'Jana', detail: null, text: 'Děkuji', photo_url: '/api/photo' };
    get.and.returnValue(of([row]));
    let list: any[] = [];
    service.references().subscribe(r => (list = r));
    service.references().subscribe();
    expect(get.calls.allArgs()).toEqual([['public/web/references']]);
    expect(list).toEqual([{ ...row, detail: '' }]);

    const editor = TestBed.inject(PublicTextEditorService);
    Object.defineProperty(editor, 'active', { value: true });
    get.and.returnValue(throwError(() => new Error('down')));
    const marked = TestBed.runInInjectionContext(() => new WebContentService());
    marked.references().subscribe(r => (list = r));
    expect(list).toEqual([]);
    get.and.returnValue(of([row]));
    marked.references().subscribe(r => (list = r));
    for (const text of [list[0].name, list[0].text]) {
      expect(editor.entry(scanMarks(text)[0].index!)).toEqual({ kind: 'content', section: 'references' });
    }
    expect([list[0].detail, list[0].photo_url]).toEqual(['', '/api/photo']);
  });
});
