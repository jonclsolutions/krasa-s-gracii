/**
 * @file content-editor.model.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/content-editor.model.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Types of the content editors of the public website (web/edit-website, tabs FAQ,
 *   Ceník and Reference; API web/faq, web/price-list, web/references). Texts of the FAQ are stored per
 *   language (`{ cz: '...', en: '...' }`), the price list and the references have plain texts of one language.
 * @dependencies PriceArtKind (drawings of the website)
 */

import type { PriceArtKind } from '../../../public/home/price-list/price-art/price-art.component';

/** Text per language code; the editor keeps '' for every language of the module. */
export type I18nText = Record<string, string>;

/** Language of the public web module (`languages/web`). */
export interface ContentLang {
  code: string;
  name: string;
  iconUrl?: string | null;
  active: boolean;
  isBuiltIn?: boolean;
}

/** One FAQ question (`key` = client-side identity for the lists, never sent). */
export interface FaqItemDraft {
  key: number;
  id: number | null;
  question_i18n: I18nText;
  answer_i18n: I18nText;
}

/** One FAQ category with its questions; `open` = expanded in the editor (not sent). */
export interface FaqCategoryDraft {
  key: number;
  id: number | null;
  name_i18n: I18nText;
  items: FaqItemDraft[];
  open: boolean;
}

/** One service of the price list with its price. */
export interface PriceItemDraft {
  key: number;
  id: number | null;
  name: string;
  price: string;
}

/** One group of the price list: optional heading, note and drawing (null = none), its items; `open` = expanded (not sent). */
export interface PriceCategoryDraft {
  key: number;
  id: number | null;
  name: string;
  note: string;
  art: PriceArtKind | null;
  items: PriceItemDraft[];
  open: boolean;
}

/** One reference of a customer; `open` = expanded (not sent). */
export interface ReferenceDraft {
  key: number;
  id: number | null;
  name: string;
  detail: string;
  text: string;
  consent: boolean;
  /** Photo to save: a data URL = a new one, null = none, undefined = unchanged. */
  photo?: string | null;
  /** Address of the shown photo (saved or just chosen), null = the silhouette. */
  photoUrl: string | null;
  open: boolean;
}
