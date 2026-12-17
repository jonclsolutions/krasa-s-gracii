/**
 * @file home-sections.service.ts
 * @path src/app/apps/web/public/home/home-sections.service.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description State of the sections of the home page shared by the page and the menu: which section the
 *   visitor is reading, which ones exist - the FAQ and the price list only when the admin has filled them - and
 *   whether the visitor has left the introduction.
 * @usage HomeComponent sets `active` and reads `tone()`; PublicHeaderComponent reads `visible()`,
 *   `active()` and `pastIntro()`.
 * @dependencies WebContentService (the FAQ and the price list of the database, one request each per page
 *   load).
 */

import { Injectable, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { WebContentService } from '../web-content.service';
import { HOME_SECTIONS, HomeTone, INTRO_SECTION } from './home-sections';

@Injectable({ providedIn: 'root' })
export class HomeSectionsService {
  private readonly content = inject(WebContentService);
  private readonly faq = toSignal(this.content.faq(), { initialValue: [] });

  /** Groups of the price list (only the ones with an item). */
  readonly priceList = toSignal(this.content.priceList(), { initialValue: [] });

  /** Categories of the FAQ with at least one question. */
  readonly faqCategories = computed(() => this.faq().filter(category => category.items?.length > 0));

  /** Sections of the menu that are on the page. */
  readonly visible = computed(() => HOME_SECTIONS.filter(section =>
    (section.id !== 'faq' || this.faqCategories().length > 0) && (section.id !== 'cenik' || this.priceList().length > 0)));

  /** Anchor of the section in the middle of the screen, null outside the home page. */
  readonly active = signal<string | null>(null);

  /** Background of the page for the section being read (cream before any is known). */
  readonly tone = computed<HomeTone>(() => HOME_SECTIONS.find(section => section.id === this.active())?.tone ?? 'cream');

  /** The visitor reads a section after the introduction (false outside the home page). */
  readonly pastIntro = computed(() => this.active() !== null && this.active() !== INTRO_SECTION);
}
