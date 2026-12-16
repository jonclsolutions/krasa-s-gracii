/**
 * @file web-content.service.ts
 * @path src/app/apps/web/public/web-content.service.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Content of the public website managed in the admin (web/edit-website, tab FAQ): the
 * FAQ (`public/web/faq`). Every text comes in all languages (`{ cz: '...', en: '...' }`, a language
 * without text has no key); the pages pick the current language with `localizedText()` /
 * `optionalText()`. The list is loaded once per page load and shared by all components.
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
import { TextEditorContentSection } from '../../../public/text-editor/text-editor-protocol';
import { MISSING_TEXT } from '../../../shared/utils/missing-text';

/** Text per language code. */
export type I18nText = Record<string, string>;

/** Placeholder of a text missing in the current language. */
// the text in place of a missing one - shared by every public page (and the visual text editor)
export { MISSING_TEXT };

/** One FAQ category (tab) with its questions. */
export interface PublicFaqCategory {
  id: number;
  name: I18nText;
  items: { id: number; question: I18nText; answer: I18nText }[];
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

/**
 * @description Text of an optional field (one that may stay empty).
 * @param text Text per language.
 * @param lang Current language code.
 * @returns null when the field is empty in every language (not shown at all); otherwise as
 *   localizedText().
 */
export function optionalText(text: I18nText | null | undefined, lang: string): string | null {
  const filled = Object.values(text ?? {}).some(value => typeof value === 'string' && value.trim() !== '');
  return filled ? localizedText(text, lang) : null;
}

@Injectable({ providedIn: 'root' })
export class WebContentService {
  private readonly publicData = inject(PublicDataService);
  private readonly textEditor = inject(PublicTextEditorService);

  /** Shared requests (one per page load; a failed one is tried again next time). */
  private faq$: Observable<PublicFaqCategory[]> | null = null;

  /**
   * @description FAQ categories with their questions in the order of the website.
   * @returns {Observable<PublicFaqCategory[]>} [] when it cannot be loaded.
   */
  faq(): Observable<PublicFaqCategory[]> {
    if (!this.faq$) {
      this.faq$ = this.load<PublicFaqCategory[]>('public/web/faq', 'faq', () => (this.faq$ = null));
    }
    return this.faq$;
  }

  /**
   * @description Loads a list once and shares it; an error gives [] and forgets the request.
   * @param endpoint Public endpoint.
   * @param section Its part of the admin (marks of the visual text editor).
   * @param forget Drops the shared request (after an error).
   */
  private load<T extends unknown[]>(endpoint: string, section: TextEditorContentSection, forget: () => void): Observable<T> {
    return this.publicData.get<T>(endpoint).pipe(
      map(list => this.textEditor.markContent(list, section, MISSING_TEXT)),
      catchError(() => {
        forget();
        return of([] as unknown as T);
      }),
      shareReplay({ bufferSize: 1, refCount: false })
    );
  }
}
