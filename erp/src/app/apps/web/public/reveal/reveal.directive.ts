/**
 * @file reveal.directive.ts
 * @path src/app/apps/web/public/reveal/reveal.directive.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Entrance of an element when it scrolls into view: the directive only tells the CSS
 *   when - class `reveal` while the element waits, `is-visible` once it has been seen. How it comes
 *   is in shared-styles/section.css and in the component.
 * @usage `<li appReveal [style.--i]="$index">` - `--i` is the order in a group (its delay).
 * @dependencies DOCUMENT (IntersectionObserver of the browser).
 * @note Content is never lost: without IntersectionObserver no class is added and everything is
 *   visible at once; with reduced motion the CSS ignores the class `reveal`.
 */

import { DOCUMENT, DestroyRef, Directive, ElementRef, inject } from '@angular/core';

/** The element comes once its top edge is this far above the bottom of the screen. */
const REVEAL_MARGIN = '0px 0px -12% 0px';

/**
 * @description Marks its element as waiting and then, once, as seen.
 * @usage Attribute `appReveal` on any element of the public website.
 * @note One-shot: scrolling back never hides the element again.
 */
@Directive({ selector: '[appReveal]', standalone: true })
export class RevealDirective {
  constructor() {
    const element = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
    const Observer = inject(DOCUMENT).defaultView?.IntersectionObserver;
    if (!Observer) return;

    element.classList.add('reveal');
    const observer = new Observer(entries => {
      if (!entries.some(entry => entry.isIntersecting)) return;
      element.classList.add('is-visible');
      observer.disconnect();
    }, { rootMargin: REVEAL_MARGIN });
    observer.observe(element);
    inject(DestroyRef).onDestroy(() => observer.disconnect());
  }
}
