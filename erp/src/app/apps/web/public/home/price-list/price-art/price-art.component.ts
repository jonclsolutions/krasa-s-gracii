/**
 * @file price-art.component.ts
 * @path src/app/apps/web/public/home/price-list/price-art/price-art.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Drawings of the groups of the price list on a tilted tile. The admin chooses one for a group
 *   (Texty webu → Ceník), so the editor shows the same tiles as the website.
 * @usage `<app-price-art kind="make_up" />` - the size of the tile is the font size of its place.
 * @dependencies ../../../shared-styles/theme.css (tokens), ../../../shared-styles/drawing.css (colours).
 * @note A decoration (`aria-hidden`) without any brand of a product; what it belongs to is always written
 *   beside it.
 */

import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/**
 * Drawings in the order of the choice in the admin.
 * @note The API accepts the same keys (WebPriceCategory::ARTS); the labels of the admin are
 *   `price_art_{key}`.
 */
export const PRICE_ARTS = ['skin_care', 'make_up', 'course', 'wedding', 'brushes', 'lashes', 'nails', 'perfume'] as const;

/** Key of a drawing. */
export type PriceArtKind = typeof PRICE_ARTS[number];

/**
 * @description One drawing on its tile.
 * @usage Headings of the price list and the choice in its editor.
 * @note Brings its own tokens - it looks the same in the admin.
 */
@Component({
  selector: 'app-price-art',
  standalone: true,
  templateUrl: './price-art.component.html',
  styleUrls: ['../../../shared-styles/theme.css', '../../../shared-styles/drawing.css', './price-art.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { 'aria-hidden': 'true' },
})
export class PriceArtComponent {
  readonly kind = input.required<PriceArtKind>();
}
