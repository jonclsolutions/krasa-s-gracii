/**
 * @file price-columns.ts
 * @path src/app/apps/web/public/home/price-list/price-columns.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Two columns of the price list as equally high as the groups allow: the first groups stand
 *   in the left one, the rest in the right one - the order of the admin stays, also on a phone where the
 *   columns lie one under the other.
 * @usage `priceColumns(categories)` in PriceListSectionComponent.
 * @dependencies PublicPriceCategory
 * @note The height is estimated from the content, so the page is right already in its first rendering.
 */

import { PublicPriceCategory } from '../../web-content.service';

/** Estimated heights in rows of the list: the heading, a line of the note, the space under a group. */
const HEADING = 1.8;
const NOTE_LINE = 0.55;
const GROUP_GAP = 1;
/** Characters on a line of a note. */
const LINE_LENGTH = 44;

/** Groups of the columns and the column with more free space at its end. */
export interface PriceColumns {
  columns: PublicPriceCategory[][];
  shorter: 'left' | 'right';
}

/** @returns Estimated height of a group. */
function heightOf({ name, note, art, items }: PublicPriceCategory): number {
  const lines = note ? note.split('\n').reduce((count, line) => count + Math.max(1, Math.ceil(line.length / LINE_LENGTH)), 0) : 0;

  return (name || art ? HEADING : 0) + lines * NOTE_LINE + items.length + GROUP_GAP;
}

/**
 * @description Splits the groups where the higher column is the lowest.
 * @param categories Groups in the order of the admin (at least one).
 * @returns Two columns, one with a single group.
 */
export function priceColumns(categories: PublicPriceCategory[]): PriceColumns {
  const heights = categories.map(heightOf);
  const total = heights.reduce((sum, height) => sum + height, 0);
  let left = 0;
  let split = 0;
  while (split < categories.length - 1 && (split === 0 || Math.max(left + heights[split], total - left - heights[split]) < Math.max(left, total - left))) {
    left += heights[split++];
  }

  return {
    columns: split ? [categories.slice(0, split), categories.slice(split)] : [categories],
    shorter: left <= total - left ? 'left' : 'right',
  };
}
