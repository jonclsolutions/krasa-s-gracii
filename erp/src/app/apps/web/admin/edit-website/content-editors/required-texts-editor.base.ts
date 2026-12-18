/**
 * @file required-texts-editor.base.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/required-texts-editor.base.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Shared logic of the content editors with texts of one language (price list, references):
 *   an entry with an empty required text is never sent - Save marks the empty fields instead, expands
 *   their entries and gives the focus to the first one.
 * @usage `class PriceListEditorComponent extends RequiredTextsEditorBase<PriceCategoryDraft>` - the
 *   subclass says how many required texts of an entry are empty (blankIn); the template marks a field with
 *   `showBlank && isBlank(…)` in `aria-invalid`.
 * @dependencies I18nContentEditorBase (loading, save / discard, order of the entries).
 */

import { Directive, ElementRef, Injector, afterNextRender, inject } from '@angular/core';
import { ContentEntry, I18nContentEditorBase } from './i18n-content-editor.base';
import { I18nText } from './content-editor.model';

/** @returns The text of an API value ('' for anything else). */
export const textOf = (value: unknown): string => typeof value === 'string' ? value : '';

@Directive()
export abstract class RequiredTextsEditorBase<T extends ContentEntry> extends I18nContentEditorBase<T> {
  /** Save was pressed with an empty required text - the empty fields are marked. */
  showBlank = false;

  protected readonly injector = inject(Injector);
  private readonly element = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;

  /**
   * @param entry Entry of the editor.
   * @returns Number of its parts with an empty required text.
   */
  protected abstract blankIn(entry: T): number;

  /** @description Nothing is translated here. */
  protected checkedTexts(): I18nText[] {
    return [];
  }

  /**
   * @description Saves the list, unless a required text is empty: then the empty fields are marked, their
   *   entries expanded and the first one gets the focus (it may be far from the button).
   */
  override save(): void {
    this.showBlank = this.blankCount > 0;
    if (!this.showBlank) {
      super.save();
      return;
    }
    this.entries.filter(entry => this.blankIn(entry)).forEach(entry => (entry.open = true));
    this.cd.markForCheck();
    afterNextRender({ read: () => this.element.querySelector<HTMLElement>('[aria-invalid="true"]')!.focus() }, { injector: this.injector });
  }

  /** @returns Number of the empty parts of the whole list. */
  get blankCount(): number {
    return this.entries.reduce((count, entry) => count + this.blankIn(entry), 0);
  }

  /**
   * @param text Required text.
   * @returns Whether nothing is written in it.
   */
  isBlank(text: string): boolean {
    return !text.trim();
  }
}
