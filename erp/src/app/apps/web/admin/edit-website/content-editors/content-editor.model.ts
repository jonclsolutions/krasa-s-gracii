/**
 * @file content-editor.model.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/content-editor.model.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Types of the content editors of the public website (web/edit-website, tab FAQ;
 *   API web/faq). Every text is stored per language (`{ cz: '...', en: '...' }`).
 * @dependencies none
 */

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
