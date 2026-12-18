/**
 * @file home-sections.service.ts
 * @path src/app/apps/web/public/home/home-sections.service.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description State of the sections of the home page shared by the page and the menu: which section the
 *   visitor is reading, which ones exist - the FAQ, the price list, the gallery and the references only when the admin has filled them - and
 *   whether the visitor has left the introduction.
 * @usage HomeComponent sets `active` and reads `tone()`; PublicHeaderComponent reads `menu()`,
 *   `marked()` and `pastIntro()`.
 * @dependencies WebContentService (the FAQ, the price list, the gallery and the references of the database, one request
 *   each per page load).
 */

import { Injectable, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { WebContentService } from '../web-content.service';
import { HOME_SECTIONS, HomeSection, HomeSectionId, HomeTone, INTRO_SECTION } from './home-sections';

@Injectable({ providedIn: 'root' })
export class HomeSectionsService {
  private readonly content = inject(WebContentService);
  private readonly faq = toSignal(this.content.faq(), { initialValue: [] });

  /** Groups of the price list (only the ones with an item). */
  readonly priceList = toSignal(this.content.priceList(), { initialValue: [] });

  /** Photos of the gallery. */
  readonly gallery = toSignal(this.content.gallery(), { initialValue: [] });

  /** References published with the consent of the customer. */
  readonly references = toSignal(this.content.references(), { initialValue: [] });

  /** Categories of the FAQ with at least one question. */
  readonly faqCategories = computed(() => this.faq().filter(category => category.items?.length > 0));

  /** Sections that are on the page. */
  readonly visible = computed(() => {
    const content: Partial<Record<HomeSectionId, unknown[]>> = { cenik: this.priceList(), galerie: this.gallery(), reference: this.references(), faq: this.faqCategories() };

    return HOME_SECTIONS.filter(section => content[section.id]?.length !== 0);
  });

  /** Anchor of the section in the middle of the screen, null outside the home page. */
  readonly active = signal<string | null>(null);

  /** Sections with an item of the menu. */
  readonly menu = computed(() => this.visible().filter(section => this.itemOf(section) === section.id));

  /** Section marked in the menu (undefined outside the home page). */
  readonly marked = computed(() => {
    const read = this.visible().find(section => section.id === this.active());

    return read && this.itemOf(read);
  });

  /** Background of the page for the section being read (cream before any is known). */
  readonly tone = computed<HomeTone>(() => HOME_SECTIONS.find(section => section.id === this.active())?.tone ?? 'cream');

  /** The visitor reads a section after the introduction (false outside the home page). */
  readonly pastIntro = computed(() => this.active() !== null && this.active() !== INTRO_SECTION);

  /**
   * @param section Section of the page.
   * @returns The section whose item of the menu belongs to it (itself when the bigger one is not on the page).
   */
  private itemOf(section: HomeSection): HomeSectionId {
    return this.visible().find(other => other.id === section.partOf)?.id ?? section.id;
  }
}
