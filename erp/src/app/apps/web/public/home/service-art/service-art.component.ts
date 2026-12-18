/**
 * @file service-art.component.ts
 * @path src/app/apps/web/public/home/service-art/service-art.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Drawings on the cards of the services: a clock among products (the free introductory hour), a
 *   shelf with a daily care, a make-up palette and a
 *   row of products of which only a few are chosen. Their parts come in one after another once the
 *   card is seen (`appReveal` on the card).
 * @usage `<app-service-art kind="skin_care" />` inside a card with `appReveal`.
 * @dependencies ../../shared-styles/theme.css (tokens - the drawings have only the colours of the brand)
 * @note A decoration (`aria-hidden`) without any brand of a product.
 */

import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/** Service the drawing belongs to (key of `home.services.items`). */
export type ServiceArtKind = 'beauty_hour' | 'skin_care' | 'make_up' | 'products';

/** Pans of the palette: their place and how much wine is in the colour (%). */
const PANS = [8, 22, 38, 16, 48, 66, 30, 58, 84, 44, 74, 100].map((wine, index) => ({
  x: 62 + (index % 3) * 78,
  y: 66 + Math.floor(index / 3) * 78,
  color: `color-mix(in srgb, var(--accent) ${wine}%, var(--surface-2))`,
}));

/** Outlines of the products standing on the line y = 150 and the chosen ones among them. */
const PRODUCTS = [
  { x: 18, path: 'M0 150V96h30v54zM7 96V78h16v18z', chosen: false },
  { x: 68, path: 'M0 150v-34h44v34zM4 116v-12h36v12z', chosen: true },
  { x: 132, path: 'M2 150 0 70h28l-2 80zM6 70V58h16v12z', chosen: false },
  { x: 180, path: 'M0 150V92c0-6 4-10 10-10h14c6 0 10 4 10 10v58zM12 82V64h10v18z', chosen: false },
  { x: 234, path: 'M0 150v-40h22v40zM3 110V86l16-10v34z', chosen: true },
  { x: 276, path: 'M0 150v-28h50v28zM5 122v-10h40v10z', chosen: false },
  { x: 346, path: 'M0 150V84h26v66zM8 84V60h10v24z', chosen: true },
  { x: 392, path: 'M0 150v-46h36v46zM8 104V90h20v14z', chosen: false },
];

/**
 * @description One drawing of a service.
 * @usage Cards of the section Služby.
 * @note Nothing moves after the entrance.
 */
@Component({
  selector: 'app-service-art',
  standalone: true,
  templateUrl: './service-art.component.html',
  styleUrls: ['../../shared-styles/drawing.css', './service-art.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ServiceArtComponent {
  readonly kind = input.required<ServiceArtKind>();
  protected readonly pans = PANS;
  protected readonly products = PRODUCTS;
}
