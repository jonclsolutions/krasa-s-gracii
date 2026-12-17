/**
 * @file reveal-words.directive.ts
 * @path src/app/apps/web/public/reveal/reveal-words.directive.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Writes a heading word by word, each word in its own span with its order (`--i`), so the
 *   CSS can bring the words in one after another (shared-styles/section.css, `.word`).
 * @usage `<h2 class="section-title" appReveal [appRevealWords]="t.heading"></h2>` - the host has no other
 *   content in the template.
 * @dependencies none
 * @note The text is written as text, never as HTML, and stays whole in the page for screen readers,
 *   search engines and the visual text editor (its marks stay with the first and the last word).
 */

import { Directive, ElementRef, effect, inject, input } from '@angular/core';

/** Space between words; a non-breaking space keeps its two words in one span. */
const WORD_GAP = /[ \t\r\n]+/;

/**
 * @description Renders a text as a row of word spans.
 * @usage Attribute `[appRevealWords]` with the text; the entrance itself starts with `appReveal`.
 * @note The spans get the style scope of the host, otherwise the component styles would not reach them.
 */
@Directive({ selector: '[appRevealWords]', standalone: true })
export class RevealWordsDirective {
  /** Text of the heading (translation); nothing is shown without it. */
  readonly appRevealWords = input.required<string | null | undefined>();

  constructor() {
    const host = inject<ElementRef<HTMLElement>>(ElementRef).nativeElement;
    effect(() => {
      const scope = host.getAttributeNames().find(name => name.startsWith('_ngcontent-'));
      const words = (this.appRevealWords() ?? '').split(WORD_GAP).filter(Boolean);
      host.replaceChildren(...words.flatMap((word, index) => {
        const span = host.ownerDocument.createElement('span');
        span.className = 'word';
        span.textContent = word;
        span.style.setProperty('--i', String(index));
        if (scope) span.setAttribute(scope, '');
        return index ? [' ', span] : [span];
      }));
    });
  }
}
