/**
 * @file price-list-editor.component.ts
 * @path src/app/apps/web/admin/edit-website/content-editors/price-list-editor/price-list-editor.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Editor of the price list of the public website (web/edit-website, tab Ceník; API
 *   web/price-list): groups with an optional heading and note and their items - a name and a price; add,
 *   reorder, move an item to another group, remove - saved at once.
 * @usage `<app-price-list-editor (dirtyChange)="setTabDirty('price_list', $event)"></app-price-list-editor>`
 * @dependencies
 * - I18nContentEditorBase (loading, save / discard, order of the entries). The texts are of one
 *   language, so its languages and missing translations are not used here.
 * @note An item without a name or a price is never sent: Save marks the empty fields instead.
 */

import { ChangeDetectionStrategy, Component, ElementRef, Injector, afterNextRender, inject } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { StickyBarDirective } from '../../../../../../shared/directives/sticky-bar.directive';
import { I18nContentEditorBase } from '../i18n-content-editor.base';
import { I18nText, PriceCategoryDraft, PriceItemDraft } from '../content-editor.model';

/** @returns The text of an API value ('' for anything else). */
const textOf = (value: unknown): string => typeof value === 'string' ? value : '';

/**
 * @description Price list tab of the texts page.
 * @usage Panel of the tab `price_list` (EditWebsiteComponent).
 * @note Read-only without the permission web-edit-website-update.
 */
@Component({
  selector: 'app-price-list-editor',
  standalone: true,
  imports: [FormsModule, StickyBarDirective],
  templateUrl: './price-list-editor.component.html',
  styleUrls: ['../content-editor.css', './price-list-editor.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class PriceListEditorComponent extends I18nContentEditorBase<PriceCategoryDraft> {
  protected readonly endpoint = 'web/price-list';
  protected readonly payloadKey = 'categories';

  /** Same limits as the API (WebPriceListController). */
  readonly MAX_CATEGORY_NAME = 120;
  readonly MAX_NOTE = 1000;
  readonly MAX_NAME = 200;
  readonly MAX_PRICE = 60;

  /** Save was pressed with an empty name or price - the empty fields are marked. */
  showBlank = false;

  private readonly element = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
  private readonly injector = inject(Injector);

  protected fromApi(rows: any[]): PriceCategoryDraft[] {
    return rows.map((row, index) => ({
      key: this.newKey(),
      id: row.id,
      name: textOf(row.name),
      note: textOf(row.note),
      items: row.items.map((item: any) => this.itemOf(item)),
      open: index === 0,
    }));
  }

  protected toPayload(entries: PriceCategoryDraft[]): unknown[] {
    return entries.map(({ id, name, note, items }) => ({
      id, name, note, items: items.map(item => ({ id: item.id, name: item.name, price: item.price })),
    }));
  }

  /** @description Nothing is translated here. */
  protected checkedTexts(): I18nText[] {
    return [];
  }

  /**
   * @description Saves the list, unless an item has no name or price: then the empty fields are marked,
   *   their groups expanded and the first one gets the focus (it may be far from the button).
   */
  override save(): void {
    this.showBlank = this.blankCount > 0;
    if (!this.showBlank) {
      super.save();
      return;
    }
    this.entries.filter(category => this.blankIn(category)).forEach(category => (category.open = true));
    this.cd.markForCheck();
    afterNextRender({ read: () => this.element.querySelector<HTMLElement>('[aria-invalid="true"]')!.focus() }, { injector: this.injector });
  }

  /** @returns Number of the items without a name or a price. */
  get blankCount(): number {
    return this.entries.reduce((count, category) => count + this.blankIn(category), 0);
  }

  /**
   * @param text Name or price.
   * @returns Whether nothing is written in it.
   */
  isBlank(text: string): boolean {
    return !text.trim();
  }

  /** @description Adds an empty group with one empty item at the end (expanded). */
  addCategory(): void {
    this.entries.push({ key: this.newKey(), id: null, name: '', note: '', items: [this.itemOf({})], open: true });
    this.changed();
  }

  /**
   * @description Adds an empty item at the end of a group.
   * @param category The group.
   */
  addItem(category: PriceCategoryDraft): void {
    category.items.push(this.itemOf({}));
    this.changed();
  }

  /**
   * @param category The group.
   * @returns "Položky: 3" of its header.
   */
  itemCount(category: PriceCategoryDraft): string {
    return (this.strings.price_item_count ?? '').replace('{count}', String(category.items.length));
  }

  /**
   * @param category The group.
   * @returns Its heading, or that it has none.
   */
  nameOf(category: PriceCategoryDraft): string {
    return category.name.trim() || this.strings.price_unnamed_category;
  }

  /** @returns Number of the items of a group without a name or a price. */
  private blankIn(category: PriceCategoryDraft): number {
    return category.items.filter(item => this.isBlank(item.name) || this.isBlank(item.price)).length;
  }

  /** @returns Draft of an API item. */
  private itemOf(item: { id?: number; name?: unknown; price?: unknown }): PriceItemDraft {
    return { key: this.newKey(), id: item.id ?? null, name: textOf(item.name), price: textOf(item.price) };
  }
}
