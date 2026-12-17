/**
 * @file smooth-details.directive.ts
 * @path src/app/apps/web/public/home/faq/smooth-details.directive.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unrolls and rolls up the content of a native `<details>` instead of showing it at once. A
 *   click in the middle of the movement turns it back from where it is.
 * @usage `<details appSmoothDetails><summary>…</summary><div style="overflow: hidden">…</div></details>` - one
 *   element after the summary. `is-closing` marks the element while it rolls up (its `open` is still set).
 * @dependencies DOCUMENT (matchMedia), Web Animations of the browser.
 * @note Only the click of the summary (also from the keyboard) is taken over; with reduced motion, or when
 *   the search of the browser opens the element, it works natively without the movement.
 * @note Height by a script, because the CSS way (`interpolate-size`) does not work in every browser.
 */

import { DOCUMENT, Directive, ElementRef, inject } from '@angular/core';

const CLOSING_CLASS = 'is-closing';
/** Duration of the movement (ms); closing is faster. */
const OPEN_MS = 420;
const CLOSE_MS = 280;
const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

/**
 * @description Animates the height of the content of its `<details>`.
 * @usage Questions of the FAQ.
 * @note The state of the element is the native one - nothing else has to know about the animation.
 */
@Directive({ selector: 'details[appSmoothDetails]', standalone: true, host: { '(click)': 'onClick($event)' } })
export class SmoothDetailsDirective {
  private readonly details = inject<ElementRef<HTMLDetailsElement>>(ElementRef).nativeElement;
  private readonly reduced = inject(DOCUMENT).defaultView!.matchMedia('(prefers-reduced-motion: reduce)');
  private animation: Animation | null = null;

  /**
   * @description A click of the summary starts the movement to the other state.
   * @param event Click inside the element (one in the content does nothing).
   */
  protected onClick(event: Event): void {
    const onSummary = (event.target as Element).closest('summary');
    if (!onSummary || this.reduced.matches) return;
    event.preventDefault();
    this.move(!this.details.open || this.details.classList.contains(CLOSING_CLASS));
  }

  /**
   * @description Moves the content from its current height to the full one or to nothing.
   * @param opens Whether it unrolls.
   */
  private move(opens: boolean): void {
    const content = this.details.lastElementChild as HTMLElement;
    const from = this.details.open ? content.offsetHeight : 0;
    this.animation?.cancel();
    this.details.open = true;
    this.details.classList.toggle(CLOSING_CLASS, !opens);

    const to = opens ? content.offsetHeight : 0;
    const animation = content.animate(
      { height: [`${from}px`, `${to}px`], opacity: opens ? [0.2, 1] : [1, 0] },
      { duration: opens ? OPEN_MS : CLOSE_MS, easing: EASING, fill: 'forwards' },
    );
    animation.onfinish = () => {
      this.details.open = opens;
      this.details.classList.remove(CLOSING_CLASS);
      animation.cancel();
      this.animation = null;
    };
    this.animation = animation;
  }
}
