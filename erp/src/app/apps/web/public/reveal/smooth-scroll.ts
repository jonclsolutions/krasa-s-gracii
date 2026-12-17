/**
 * @file smooth-scroll.ts
 * @path src/app/apps/web/public/reveal/smooth-scroll.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Scroll position that follows the real one softly, for the scenes tied to the scroll: the
 *   steps of a mouse wheel become a continuous movement. The page itself scrolls natively.
 * @usage `const scroll = new SmoothScroll(window, () => render(scroll.value)); scroll.listen(signal);`
 *   `scroll.start()` after measuring, `scroll.stop()` before it and at the end.
 * @dependencies none
 * @note One animation frame at a time, none while nothing moves or the scene is stopped.
 */

/** Share of the remaining way made in one frame. */
const SMOOTHING = 0.16;
/** Remaining way that is not visible any more (px). */
const SETTLED = 0.5;

/** @returns The nearest number of the range 0-1. */
export const clamp01 = (value: number): number => Math.min(1, Math.max(0, value));

export class SmoothScroll {
  /** Followed scroll position (px). */
  value = 0;
  private running = false;
  private frame = 0;

  /**
   * @param window Window that scrolls.
   * @param render Draws the scene for the current `value`.
   */
  constructor(private readonly window: Window, private readonly render: () => void) {}

  /**
   * @description Follows the scrolling of the page (call it outside the Angular zone).
   * @param signal Ends the listening.
   */
  listen(signal: AbortSignal): void {
    this.window.addEventListener('scroll', () => this.schedule(), { passive: true, signal });
  }

  /** @description Draws the scene for the real position at once and follows it from now on. */
  start(): void {
    this.running = true;
    this.value = this.window.scrollY;
    this.render();
  }

  /** @description Stops following; the planned frame is dropped. */
  stop(): void {
    this.running = false;
    this.window.cancelAnimationFrame(this.frame);
    this.frame = 0;
  }

  /** @description Plans the next frame (at most one). */
  private schedule(): void {
    if (this.frame || !this.running) return;
    this.frame = this.window.requestAnimationFrame(() => {
      this.frame = 0;
      const rest = this.window.scrollY - this.value;
      const settled = Math.abs(rest) < SETTLED;
      this.value += settled ? rest : rest * SMOOTHING;
      this.render();
      if (!settled) this.schedule();
    });
  }
}
