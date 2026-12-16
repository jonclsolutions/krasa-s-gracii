/**
 * @file home-sections.ts
 * @path src/app/apps/web/public/home/home-sections.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Sections of the one-page website the menu leads to, in their order: the id is the anchor
 *   in the address (`/#sluzby`), the label a key of the translations `navigation`.
 * @usage `@for (section of HOME_SECTIONS …) <a routerLink="/" [fragment]="section.id">`.
 * @dependencies none
 * @note The anchors are public addresses (links people share) - do not rename them without a reason.
 */

/** Anchor of the opening section (no item of the menu - the logo leads there). */
export const INTRO_SECTION = 'uvod';

/** Anchor of a section of the menu. */
export type HomeSectionId = 'o-znacce' | 'sluzby' | 'o-mne' | 'faq' | 'kontakt';

/** Item of the menu. */
export interface HomeSection {
  id: HomeSectionId;
  /** Key in the translations `navigation`. */
  labelKey: string;
}

/** Sections of the menu in the order of the page. */
export const HOME_SECTIONS: readonly HomeSection[] = [
  { id: 'o-znacce', labelKey: 'brand' },
  { id: 'sluzby', labelKey: 'services' },
  { id: 'o-mne', labelKey: 'about_me' },
  { id: 'faq', labelKey: 'faq' },
  { id: 'kontakt', labelKey: 'contact' },
];
