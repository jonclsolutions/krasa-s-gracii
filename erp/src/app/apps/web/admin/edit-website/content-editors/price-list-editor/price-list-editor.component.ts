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
 * - RequiredTextsEditorBase (loading, save / discard, order of the entries, marks of the empty fields).
 * @note An item without a name or a price is never sent: Save marks the empty fields instead.
 */

import { ChangeDetectionStrategy, Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { StickyBarDirective } from '../../../../../../shared/directives/sticky-bar.directive';
import { RequiredTextsEditorBase, textOf } from '../required-texts-editor.base';
import { PriceCategoryDraft, PriceItemDraft } from '../content-editor.model';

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
export class PriceListEditorComponent extends RequiredTextsEditorBase<PriceCategoryDraft> {
  protected readonly endpoint = 'web/price-list';
  protected readonly payloadKey = 'categories';

  /** Same limits as the API (WebPriceListController). */
  readonly MAX_CATEGORY_NAME = 120;
  readonly MAX_NOTE = 1000;
  readonly MAX_NAME = 200;
  readonly MAX_PRICE = 60;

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
  protected blankIn(category: PriceCategoryDraft): number {
    return category.items.filter(item => this.isBlank(item.name) || this.isBlank(item.price)).length;
  }

  /** @returns Draft of an API item. */
  private itemOf(item: { id?: number; name?: unknown; price?: unknown }): PriceItemDraft {
    return { key: this.newKey(), id: item.id ?? null, name: textOf(item.name), price: textOf(item.price) };
  }
}
