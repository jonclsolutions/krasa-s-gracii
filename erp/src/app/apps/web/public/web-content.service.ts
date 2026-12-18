/**
 * @file web-content.service.ts
 * @path src/app/apps/web/public/web-content.service.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Content of the public website managed in the admin (web/edit-website, tabs FAQ,
 * Ceník, Galerie and Reference): the FAQ (`public/web/faq`), the price list (`public/web/price-list`), the gallery
 * (`public/web/gallery`) and the references (`public/web/references`) - all but the FAQ with plain texts of one language. A text of the FAQ comes in all languages (`{ cz: '...', en: '...' }`, a language without
 * text has no key); a component picks the current language with `localizedText()`. Each list is loaded
 * once per page load and shared by all components.
 * @note A text missing in the current language shows MISSING_TEXT ('Cannot load text', the same
 * placeholder as the localization services) - the admin warns about every missing translation.
 * @note In the visual text editor of the admin every text of the content is marked with its part
 * of the admin (PublicTextEditorService.markContent - blue outline, a click points to that part).
 * @dependencies
 * - PublicDataService: the GET requests (envelope unwrapped).
 * - PublicTextEditorService: marks of the content in the editor.
 */

import { Injectable, inject } from '@angular/core';
import { Observable, of } from 'rxjs';
import { catchError, map, shareReplay } from 'rxjs/operators';
import { PublicDataService } from '../../../shared/services/public-data.service';
import { PublicTextEditorService } from '../../../public/text-editor/public-text-editor.service';
import { MediaPayload } from '../../../public/media/media.models';
import { MISSING_TEXT } from '../../../shared/utils/missing-text';
import type { PriceArtKind } from './home/price-list/price-art/price-art.component';

/** Text per language code. */
export type I18nText = Record<string, string>;

/** Placeholder of a text missing in the current language. */
// the text in place of a missing one - shared by every public page (and the visual text editor)
export { MISSING_TEXT };

/** One FAQ category with its questions. */
export interface PublicFaqCategory {
  id: number;
  name: I18nText;
  items: { id: number; question: I18nText; answer: I18nText }[];
}

/** One group of the price list; a group without a heading has the name '', one without a drawing null. */
export interface PublicPriceCategory {
  id: number;
  name: string;
  note: string;
  art: PriceArtKind | null;
  items: { id: number; name: string; price: string }[];
}

/** One photo of the gallery; '' = no description. */
export interface PublicGalleryPhoto {
  id: number;
  caption: string;
  media: MediaPayload;
}

/** Photo as the API sends it. */
type GalleryRow = Omit<PublicGalleryPhoto, 'caption'> & { caption: string | null };

/** One published reference of a customer; '' = no detail, null = no photo. */
export interface PublicReference {
  id: number;
  name: string;
  detail: string;
  text: string;
  photo_url: string | null;
}

/** Reference as the API sends it. */
type ReferenceRow = Omit<PublicReference, 'detail'> & { detail: string | null };

/** Group of the price list as the API sends it. */
type PriceCategoryRow = Omit<PublicPriceCategory, 'note'> & { note: string | null };

/** Text of one language in the shape the marks of the visual text editor know (per language). */
const asMarkable = (text: string | null): I18nText => ({ cz: text ?? '' });

/**
 * @description Price as shown on the website: a bare number gets its thousands divided and the currency; a
 *   number and its currency inside a text never break into two lines.
 * @param price Price written in the admin.
 * @returns `10000` → `10 000 Kč`, `od 1 500 Kč` → the same with non-breaking spaces in `1 500 Kč`.
 */
export function priceText(price: string): string {
  const digits = price.replace(/\s/g, '');
  if (/^\d+$/.test(digits)) return `${digits.replace(/\B(?=(\d{3})+$)/g, '\u00a0')}\u00a0Kč`;

  return price.replace(/(\d)\s(?=\d{3}(?!\d)|Kč)/g, '$1\u00a0');
}

/**
 * @description Text of the current language.
 * @param text Text per language.
 * @param lang Current language code.
 * @returns The text; MISSING_TEXT when the language has none.
 */
export function localizedText(text: I18nText | null | undefined, lang: string): string {
  const value = text?.[lang];
  return typeof value === 'string' && value.trim() !== '' ? value : MISSING_TEXT;
}

@Injectable({ providedIn: 'root' })
export class WebContentService {
  private readonly publicData = inject(PublicDataService);
  private readonly textEditor = inject(PublicTextEditorService);

  /** Shared requests (one per page load; a failed one is tried again next time). */
  private faq$: Observable<PublicFaqCategory[]> | null = null;
  private priceList$: Observable<PublicPriceCategory[]> | null = null;
  private gallery$: Observable<PublicGalleryPhoto[]> | null = null;
  private references$: Observable<PublicReference[]> | null = null;

  /**
   * @description FAQ categories with their questions in the order of the website.
   * @returns {Observable<PublicFaqCategory[]>} [] when it cannot be loaded.
   */
  faq(): Observable<PublicFaqCategory[]> {
    if (!this.faq$) {
      this.faq$ = this.load<PublicFaqCategory[], PublicFaqCategory[]>('public/web/faq', () => (this.faq$ = null),
        rows => this.textEditor.markContent(rows, 'faq', MISSING_TEXT));
    }
    return this.faq$;
  }

  /**
   * @description Price list in the order of the website, only the groups with an item.
   * @returns {Observable<PublicPriceCategory[]>} [] when it cannot be loaded.
   */
  priceList(): Observable<PublicPriceCategory[]> {
    if (!this.priceList$) {
      this.priceList$ = this.load<PriceCategoryRow[], PublicPriceCategory[]>('public/web/price-list', () => (this.priceList$ = null), rows => {
        const marked = this.textEditor.markContent(rows.map(row => ({
          id: row.id, name: asMarkable(row.name), note: asMarkable(row.note), art: row.art,
          items: row.items.map(item => ({ id: item.id, name: asMarkable(item.name), price: asMarkable(priceText(item.price)) })),
        })), 'price_list');

        return marked.map(row => ({
          id: row.id, name: row.name['cz'], note: row.note['cz'], art: row.art,
          items: row.items.map(item => ({ id: item.id, name: item.name['cz'], price: item.price['cz'] })),
        }));
      });
    }
    return this.priceList$;
  }

  /**
   * @description Photos of the gallery in the order of the website.
   * @returns {Observable<PublicGalleryPhoto[]>} [] when it cannot be loaded.
   */
  gallery(): Observable<PublicGalleryPhoto[]> {
    if (!this.gallery$) {
      this.gallery$ = this.load<GalleryRow[], PublicGalleryPhoto[]>('public/web/gallery', () => (this.gallery$ = null), rows => {
        const captions = this.textEditor.markContent(rows.map(row => asMarkable(row.caption)), 'gallery');

        return rows.map((row, index) => ({ ...row, caption: captions[index]['cz'] }));
      });
    }
    return this.gallery$;
  }

  /**
   * @description References published with the consent of the customer, in the order of the website.
   * @returns {Observable<PublicReference[]>} [] when it cannot be loaded.
   */
  references(): Observable<PublicReference[]> {
    if (!this.references$) {
      this.references$ = this.load<ReferenceRow[], PublicReference[]>('public/web/references', () => (this.references$ = null), rows =>
        this.textEditor.markContent(rows.map(row => ({
          ...row, name: asMarkable(row.name), detail: asMarkable(row.detail), text: asMarkable(row.text),
        })), 'references').map(row => ({ ...row, name: row.name['cz'], detail: row.detail['cz'], text: row.text['cz'] })));
    }
    return this.references$;
  }

  /**
   * @description Loads a list once and shares it; an error gives [] and forgets the request.
   * @param endpoint Public endpoint.
   * @param forget Drops the shared request (after an error).
   * @param prepare The list as the page shows it, with the marks of the visual text editor.
   */
  private load<R extends unknown[], T extends unknown[]>(endpoint: string, forget: () => void, prepare: (rows: R) => T): Observable<T> {
    return this.publicData.get<R>(endpoint).pipe(
      map(prepare),
      catchError(() => {
        forget();
        return of([] as unknown as T);
      }),
      shareReplay({ bufferSize: 1, refCount: false })
    );
  }
}
