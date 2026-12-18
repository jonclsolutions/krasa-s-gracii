/**
 * @file beauty-icon.component.ts
 * @path src/app/apps/web/public/home/beauty-icon/beauty-icon.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Line icons of the website (care, make-up, values) drawn for it: one thin stroke in the
 *   colour of the text around them.
 * @usage `<app-beauty-icon name="lipstick" />`; the size is the one of the parent (1em by default).
 * @dependencies none
 * @note Always a decoration (`aria-hidden`) - the meaning is in the text beside it.
 */

import { ChangeDetectionStrategy, Component, input } from '@angular/core';

/** Paths of the icons in a 32 × 32 box. */
const ICONS = {
  drop: ['M16 4.5c4.6 5.4 8 9.7 8 13.9a8 8 0 0 1-16 0c0-4.2 3.4-8.5 8-13.9Z', 'M12.2 19.2a4 4 0 0 0 3.3 3.6'],
  heart: ['M16 26.5S5 20.3 5 12.7A5.9 5.9 0 0 1 16 9.8a5.9 5.9 0 0 1 11 2.9c0 7.6-11 13.8-11 13.8Z'],
  flower: ['M16 13.2c-3.6-2.7-3.6-7.2 0-9.2 3.6 2 3.6 6.5 0 9.2Z', 'M18.7 15.1c1.4-4.2 5.7-5.6 8.7-2.9-.8 3.9-5 5.4-8.7 2.9Z', 'M17.7 18.3c4.4 0 7.1 3.7 5.4 7.4-4-.4-6.7-3.9-5.4-7.4Z', 'M14.3 18.3c1.3 3.5-1.4 7-5.4 7.4-1.7-3.7 1-7.4 5.4-7.4Z', 'M13.3 15.1c-3.7 2.5-7.9 1-8.7-2.9 3-2.7 7.3-1.3 8.7 2.9Z', 'M18.6 16a2.6 2.6 0 1 1-5.2 0 2.6 2.6 0 0 1 5.2 0Z'],
  feather: ['M6 26c2-9.5 8-18.5 20-21-.3 9.6-5.6 16.6-14.6 17.3', 'M6 26 19 12', 'M14.5 17h6.3', 'M18 13.2h6'],
  lipstick: ['M12 15.5V8.6c0-.6.3-1.1.8-1.4l4.8-3c1-.6 2.4.1 2.4 1.3v10', 'M10.5 15.5h11V21h-11z', 'M9 21h14v6.5H9z'],
  brush: ['M19.5 12.5 25.8 5a1.5 1.5 0 0 1 2.2 2.2l-7.5 6.3', 'm15.6 12.2 5.2 5.2-2.6 2.6-5.2-5.2z', 'M13 14.8c-5 1.2-3.2 7.6-9 10.2 6.2 2.6 13.7 1 14.2-5'],
  jar: ['M8 6h16v5.5H8z', 'M6.5 11.5h19V23a3.5 3.5 0 0 1-3.5 3.5H10A3.5 3.5 0 0 1 6.5 23z', 'M11.5 17h9v4.5h-9z'],
  perfume: ['M13.5 4.5h5v4h-5z', 'M14.5 8.5v3M17.5 8.5v3', 'M11 11.5h10a4 4 0 0 1 4 4v8a4 4 0 0 1-4 4H11a4 4 0 0 1-4-4v-8a4 4 0 0 1 4-4Z', 'M7 19.5c3-1.8 6 1.8 9 0s6-1.8 9 0'],
} as const;

/** Name of an icon. */
export type BeautyIconName = keyof typeof ICONS;

/**
 * @description One line icon.
 * @usage Tiles of the introduction, values of the brand, steps, contacts.
 * @note Drawn with `currentColor`, so the parent decides the colour.
 */
@Component({
  selector: 'app-beauty-icon',
  standalone: true,
  template: `
    <svg viewBox="0 0 32 32" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.5"
         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      @for (path of icons[name()]; track $index) { <path [attr.d]="path" /> }
    </svg>`,
  styles: ':host, svg { display: block; }',
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class BeautyIconComponent {
  readonly name = input.required<BeautyIconName>();
  protected readonly icons: Record<BeautyIconName, readonly string[]> = ICONS;
}
