/**
 * @file opening-scene.directive.ts
 * @path src/app/apps/web/public/home/opening/opening-scene.directive.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The one scroll scene of the website, over the introduction and the section O značce: the
 *   mirror with the photo peeks from the bottom of the first screen and settles in the middle of the
 *   next one, while the tiles around the slogan fly to the values of the brand (they become their
 *   icons) or disappear behind the mirror. The tiles also lean a little after the pointer.
 * @usage `<div appOpeningScene>` around both sections with: `[data-mirror]` in the second one,
 *   `[data-above-mirror]` (the last thing the peeking mirror must not cover), `[data-tiles]` with
 *   `[data-tile="name"]`, `[data-landing="name"]` at a value.
 * @dependencies opening-scene.ts (the arithmetic), ../../reveal/smooth-scroll.ts, DOCUMENT, NgZone.
 * @note Only `transform` and `opacity` are written, in one animation frame, outside the Angular zone; the
 *   page scrolls by itself - nothing is pinned and the wheel is never taken over.
 * @note With reduced motion, or without the parts above, every element stays where the layout puts
 *   it; a change of the system setting applies at once.
 */

import { DOCUMENT, DestroyRef, Directive, ElementRef, NgZone, afterNextRender, inject } from '@angular/core';
import { Flight, Pose, SWING_PEAK, mirrorPose, sceneProgress, tilePose } from './opening-scene';
import { SmoothScroll } from '../../reveal/smooth-scroll';

/** Classes of the host: the scene runs / the tiles become the icons of the values. */
const LIVE_CLASS = 'opening--live';
const LANDING_CLASS = 'opening--landing';
/** The values stand around the mirror from this width on; on a narrower page they are far below it. */
const LANDING_QUERY = '(min-width: 1001px)';
const REDUCED_QUERY = '(prefers-reduced-motion: reduce)';
/** Visible part of the peeking mirror (share of the screen) and the least gap above it (px). */
const PEEK = 0.24;
const GAP = 40;
/** Size of a tile hidden behind the mirror. */
const VANISHED_SCALE = 0.4;

/** How deep behind the edge of the mirror the tiles of the right side go (px). */
const BEHIND_MIRROR = 40;

/** @returns The middle of a rectangle. */
const center = (rect: DOMRect) => ({ x: rect.left + rect.width / 2, y: rect.top + rect.height / 2 });

/** A tile with its way to the goal. */
interface Tile {
  element: HTMLElement;
  flight: Flight;
}

/**
 * @description Runs the scene of its host.
 * @usage Attribute `appOpeningScene` on the wrapper of the two sections of the home page.
 * @note Measured again after every change of the size of the host (a font, a longer text, a photo).
 */
@Directive({ selector: '[appOpeningScene]', standalone: true })
export class OpeningSceneDirective {
  private readonly host = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
  private readonly window = inject(DOCUMENT).defaultView!;
  private readonly reduced = this.window.matchMedia(REDUCED_QUERY);
  private readonly landing = this.window.matchMedia(LANDING_QUERY);

  private mirror: HTMLElement | null = null;
  private layer: HTMLElement | null = null;
  private tiles: Tile[] = [];
  /** Distance of the peeking mirror from its place and the scroll position at the end of the scene. */
  private shift = 0;
  private end = 0;
  private readonly scroll = new SmoothScroll(this.window, () => this.render());

  constructor() {
    const zone = inject(NgZone);
    const ended = new AbortController();
    const resize = new ResizeObserver(() => this.measure());
    afterNextRender(() => zone.runOutsideAngular(() => {
      const options = { passive: true, signal: ended.signal };
      this.scroll.listen(ended.signal);
      this.window.addEventListener('resize', () => this.measure(), options);
      this.host.addEventListener('pointermove', event => this.lean(event), options);
      this.reduced.addEventListener('change', () => this.measure(), options);
      resize.observe(this.host);
      this.measure();
    }));
    inject(DestroyRef).onDestroy(() => {
      ended.abort();
      resize.disconnect();
      this.scroll.stop();
    });
  }

  /**
   * @description Reads the places of the layout (with the scene switched off) and shows the pose for
   *   the current scroll position at once, without the way to it.
   */
  protected measure(): void {
    this.clear();
    this.mirror = this.host.querySelector<HTMLElement>('[data-mirror]');
    this.layer = this.host.querySelector<HTMLElement>('[data-tiles]');
    const above = this.host.querySelector('[data-above-mirror]');
    const section = this.mirror?.closest('section');
    if (!this.mirror || !section || !above || this.reduced.matches) return;

    // the classes change the height of the introduction - they come before the measuring
    this.host.classList.add(LIVE_CLASS);
    this.host.classList.toggle(LANDING_CLASS, this.landing.matches);
    const screen = this.window.innerHeight;
    const scroll = this.window.scrollY;
    const mirror = this.mirror.getBoundingClientRect();
    const start = Math.max(screen * (1 - PEEK), above.getBoundingClientRect().bottom + scroll + GAP);
    this.shift = Math.min(0, start - (mirror.top + scroll));
    // at the latest where the link of the menu leads, so the scene is whole after it
    this.end = scroll + Math.min(section.getBoundingClientRect().top, mirror.top + mirror.height / 2 - screen / 2);
    this.tiles = Array.from(this.host.querySelectorAll<HTMLElement>('[data-tile]'), element => ({ element, flight: this.flight(element, mirror) }));

    this.scroll.start();
  }

  /**
   * @description Way of a tile: to the value of its name, otherwise behind the middle of the mirror. A
   *   value on the left is reached along the edge of the page, one on the right from behind the mirror.
   * @param element The tile in its place.
   * @param mirror Place of the mirror.
   * @returns The way.
   */
  private flight(element: HTMLElement, mirror: DOMRect): Flight {
    const from = center(element.getBoundingClientRect());
    const value = this.landing.matches ? this.host.querySelector(`[data-landing="${element.dataset['tile']}"]`)?.getBoundingClientRect() : null;
    const to = center(value ?? mirror);
    const x = to.x - from.x;
    const y = to.y - from.y;
    if (!value) return { x, y, scale: VANISHED_SCALE, vanishes: true, swing: 0 };

    const side = value.left < mirror.left ? value.left / 2 : mirror.right - BEHIND_MIRROR;

    return { x, y, scale: value.width / element.offsetWidth, vanishes: false, swing: side - (from.x + x * SWING_PEAK) };
  }

  /** @description Writes the poses of the mirror and of the tiles for the followed scroll position. */
  private render(): void {
    const progress = sceneProgress(this.scroll.value, this.end);
    this.pose(this.mirror!, mirrorPose(progress, this.shift));
    this.tiles.forEach((tile, index) => this.pose(tile.element, tilePose(progress, index, tile.flight)));
    this.layer?.style.setProperty('--lean', String(1 - progress));
  }

  /**
   * @description Writes a pose to an element.
   * @param element Mirror or tile.
   * @param pose Its pose.
   */
  private pose(element: HTMLElement, { x, y, scale, opacity }: Pose): void {
    element.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) scale(${scale.toFixed(3)})`;
    element.style.opacity = String(opacity);
  }

  /**
   * @description The tiles lean after a mouse (not after a finger): its distance from the middle of
   *   the screen, -1 to 1, for the CSS of the tiles.
   * @param event Movement over the host.
   */
  private lean(event: PointerEvent): void {
    if (event.pointerType !== 'mouse' || !this.host.classList.contains(LIVE_CLASS)) return;
    this.layer?.style.setProperty('--lean-x', (event.clientX / this.window.innerWidth * 2 - 1).toFixed(3));
    this.layer?.style.setProperty('--lean-y', (event.clientY / this.window.innerHeight * 2 - 1).toFixed(3));
  }

  /** @description Puts everything back to its place in the layout. */
  private clear(): void {
    this.scroll.stop();
    this.host.classList.remove(LIVE_CLASS, LANDING_CLASS);
    for (const element of [this.mirror, ...this.tiles.map(tile => tile.element)]) {
      element?.style.removeProperty('transform');
      element?.style.removeProperty('opacity');
    }
    this.tiles = [];
  }
}
