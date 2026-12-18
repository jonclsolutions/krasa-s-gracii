/**
 * @file home-sections.ts
 * @path src/app/apps/web/public/home/home-sections.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Sections of the one-page website the menu leads to, in their order: the id is the anchor
 *   in the address (`/#sluzby`), the label a key of the translations `navigation`, the tone the
 *   background of the page while the section is being read.
 * @usage `@for (section of HOME_SECTIONS …) <a routerLink="/" [fragment]="section.id">`.
 * @dependencies none
 * @note The anchors are public addresses (links people share) - do not rename them without a reason.
 */

/** Anchor of the opening section; the header is in its full size only there. */
export const INTRO_SECTION = 'uvod';

/** Anchor of the last section with the contact; the contact bar of a phone is not needed there. */
export const CONTACT_SECTION = 'kontakt';

/** Background of the page with the colours of the texts on it (home.component.css, `data-tone`). */
export type HomeTone = 'cream' | 'rose' | 'dark';

/** Anchor of a section of the menu. */
export type HomeSectionId = 'uvod' | 'o-znacce' | 'sluzby' | 'jak-to-probiha' | 'cenik' | 'o-mne' | 'galerie' | 'reference' | 'faq' | 'kontakt';

/** Section of the page, an item of the menu unless it is a part of another one that is on the page. */
export interface HomeSection {
  id: HomeSectionId;
  /** Key in the translations `navigation`. */
  labelKey: string;
  /** Background of the page while the section is being read. */
  tone: HomeTone;
  /** Section whose item of the menu covers this one too; without that section it has its own item. */
  partOf?: HomeSectionId;
}

/** Sections in the order of the page. */
export const HOME_SECTIONS: readonly HomeSection[] = [
  { id: INTRO_SECTION, labelKey: 'intro', tone: 'cream' },
  { id: 'o-znacce', labelKey: 'brand', tone: 'rose' },
  { id: 'sluzby', labelKey: 'services', tone: 'dark' },
  { id: 'jak-to-probiha', labelKey: 'services', tone: 'cream', partOf: 'sluzby' },
  { id: 'cenik', labelKey: 'price_list', tone: 'dark' },
  { id: 'o-mne', labelKey: 'about_me', tone: 'cream' },
  { id: 'galerie', labelKey: 'gallery', tone: 'dark' },
  { id: 'reference', labelKey: 'references', tone: 'rose', partOf: 'galerie' },
  { id: 'faq', labelKey: 'faq', tone: 'cream' },
  { id: CONTACT_SECTION, labelKey: 'contact', tone: 'dark' },
];
