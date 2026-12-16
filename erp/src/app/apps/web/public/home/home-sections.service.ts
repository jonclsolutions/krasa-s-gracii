/**
 * @file home-sections.service.ts
 * @path src/app/apps/web/public/home/home-sections.service.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description State of the sections of the home page shared by the page and the menu: which section the
 *   visitor is reading and which ones exist - the FAQ only when the admin has written a question.
 * @usage HomeComponent sets `active`; PublicHeaderComponent reads `visible()` and `active()`.
 * @dependencies WebContentService (the FAQ of the database, one request per page load).
 */

import { Injectable, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { WebContentService } from '../web-content.service';
import { HOME_SECTIONS } from './home-sections';

@Injectable({ providedIn: 'root' })
export class HomeSectionsService {
  private readonly faq = toSignal(inject(WebContentService).faq(), { initialValue: [] });

  /** Categories of the FAQ with at least one question. */
  readonly faqCategories = computed(() => this.faq().filter(category => category.items?.length > 0));

  /** Sections of the menu that are on the page. */
  readonly visible = computed(() => HOME_SECTIONS.filter(section => section.id !== 'faq' || this.faqCategories().length > 0));

  /** Anchor of the section in the middle of the screen, null outside the home page. */
  readonly active = signal<string | null>(null);
}
