/**
 * @file price-columns.spec.ts
 * @path src/app/apps/web/public/home/price-list/price-columns.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of priceColumns: where the groups are split and which column is the shorter one.
 * @dependencies none
 */

import { PublicPriceCategory } from '../../web-content.service';
import { priceColumns } from './price-columns';

describe('priceColumns', () => {
  /** A group with the given number of items, a heading and a note. */
  const group = (id: number, count: number, note = '', name = 'A'): PublicPriceCategory =>
    ({ id, name, note, art: null, items: Array.from({ length: count }, (_, index) => ({ id: index, name: 'B', price: '1' })) });
  /** Ids of the groups of the columns and the shorter one. */
  const split = (...groups: PublicPriceCategory[]) => {
    const { columns, shorter } = priceColumns(groups);
    return [columns.map(column => column.map(({ id }) => id)), shorter];
  };

  /**
   * @description The order of the groups stays, the columns are as equal as it allows; the lines of a note
   *   count too.
   * @input 2 + 4 + 2 items, a note of four lines in the first group; 1 + 1 + 6; 9 + 1 + 1; 2 + 2 + 2, a note of
   *   400 characters in the first group.
   * @output 1 | 2, 3 and 1, 2 | 3 with the free space on the left; twice 1 | 2, 3 with it on the right.
   */
  it('splits the groups in their order', () => {
    expect(split(group(1, 2, 'a\nb\nc\nd'), group(2, 4), group(3, 2))).toEqual([[[1], [2, 3]], 'left']);
    expect(split(group(1, 1), group(2, 1), group(3, 6))).toEqual([[[1, 2], [3]], 'left']);
    expect(split(group(1, 9), group(2, 1), group(3, 1))).toEqual([[[1], [2, 3]], 'right']);
    expect(split(group(1, 2, 'x'.repeat(400)), group(2, 2), group(3, 2))).toEqual([[[1], [2, 3]], 'right']);
  });

  /**
   * @description A single group stays in one column; two groups always have one each.
   * @input one group; a long and a short one without a heading.
   * @output one column; two columns.
   */
  it('keeps a single group in one column', () => {
    expect(split(group(1, 3))[0]).toEqual([[1]]);
    expect(split(group(1, 9), group(2, 1, '', ''))).toEqual([[[1], [2]], 'right']);
  });
});
