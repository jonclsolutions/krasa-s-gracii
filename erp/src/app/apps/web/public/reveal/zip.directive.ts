/**
 * @file zip.directive.ts
 * @path src/app/apps/web/public/reveal/zip.directive.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Blocks closing like a zip while the page is scrolled: each one slides in from its side as
 *   it enters the screen from below and slides back when the visitor scrolls up. A block in the left
 *   part of the group comes from the left, one in the right part from the right, blocks over the whole
 *   width take turns.
 * @usage `<ul appZip><li data-zip>…</li><li data-zip>…</li></ul>` - services, price list, about me, FAQ,
 *   contact.
 * @dependencies smooth-scroll.ts, DOCUMENT, NgZone.
 * @note Only `transform` is written, outside the Angular zone; a block in its place has none. The blocks
 *   stay solid on the way - their text is readable in every moment. The class `zip` tells the CSS that
 *   the entrance of `appReveal` must not move the block too.
 * @note A block is in its place soon after it has entered the screen, at the latest at the end of the page.
 *   With reduced motion nothing moves; a change of the system setting applies at once.
 */

import { DOCUMENT, DestroyRef, Directive, ElementRef, NgZone, afterNextRender, inject } from '@angular/core';
import { SmoothScroll, clamp01 } from './smooth-scroll';

const ZIP_CLASS = 'zip';
/** Part of the screen (from its bottom edge) over which a block slides to its place. */
const RANGE = 0.28;
/** Distance from which a block comes: share of the width of the screen, at most (px). */
const DISTANCE = 0.36;
const MAX_DISTANCE = 420;
/** Tilt of a block at the start (degrees). */
const TILT = 2.5;
/** A block whose middle is nearer to the middle of the group (share of its width) has no side. */
const MIDDLE = 0.05;

/** A block with the side it comes from and the scroll positions of its movement. */
interface Block {
  element: HTMLElement;
  side: -1 | 1;
  start: number;
  end: number;
}

/**
 * @description Moves the blocks `[data-zip]` of its host.
 * @usage Attribute `appZip` on the parent of the blocks.
 * @note Measured again whenever the height of the page changes (an opened answer, a font, a photo).
 */
@Directive({ selector: '[appZip]', standalone: true })
export class ZipDirective {
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
  private readonly document = inject(DOCUMENT);
  private readonly window = this.document.defaultView!;
  private readonly reduced = this.window.matchMedia('(prefers-reduced-motion: reduce)');
  private readonly scroll = new SmoothScroll(this.window, () => this.render());
  private blocks: Block[] = [];

  constructor() {
    const zone = inject(NgZone);
    const ended = new AbortController();
    const resize = new ResizeObserver(() => this.measure());
    afterNextRender(() => zone.runOutsideAngular(() => {
      this.scroll.listen(ended.signal);
      this.window.addEventListener('resize', () => this.measure(), { signal: ended.signal });
      this.reduced.addEventListener('change', () => this.measure(), { signal: ended.signal });
      resize.observe(this.document.body);
      this.measure();
    }));
    inject(DestroyRef).onDestroy(() => {
      ended.abort();
      resize.disconnect();
      this.scroll.stop();
    });
  }

  /** @description Reads the places of the blocks in the layout and shows them for the current position. */
  private measure(): void {
    const position = this.window.scrollY;
    this.scroll.stop();
    this.blocks.forEach(({ element }) => element.style.removeProperty('transform'));
    const elements = Array.from(this.host.querySelectorAll<HTMLElement>('[data-zip]'));
    elements.forEach(element => element.classList.toggle(ZIP_CLASS, !this.reduced.matches));
    this.blocks = [];
    if (this.reduced.matches) return;

    const group = this.host.getBoundingClientRect();
    const screen = this.window.innerHeight;
    const last = this.document.documentElement.scrollHeight - screen;
    this.blocks = elements.map((element, index) => {
      const rect = element.getBoundingClientRect();
      const offset = (rect.left + rect.width / 2 - group.left) / group.width - 0.5;
      const turn = index % 2 ? 1 : -1;
      const end = Math.min(rect.top + position - screen * (1 - RANGE), last);

      return { element, side: Math.abs(offset) < MIDDLE ? turn : offset < 0 ? -1 : 1, start: end - screen * RANGE, end };
    });
    this.scroll.start();
  }

  /** @description Writes the place of every block for the followed scroll position. */
  private render(): void {
    const distance = Math.min(MAX_DISTANCE, this.window.innerWidth * DISTANCE);
    for (const { element, side, start, end } of this.blocks) {
      const rest = (1 - clamp01((this.scroll.value - start) / (end - start))) ** 3;
      element.style.transform = rest
        ? `translate3d(${(side * distance * rest).toFixed(1)}px, 0, 0) rotate(${(side * TILT * rest).toFixed(2)}deg)`
        : '';
    }
  }
}
