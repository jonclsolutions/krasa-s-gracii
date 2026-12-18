/**
 * @file home-ready.resolver.ts
 * @path src/app/apps/web/public/home/home-ready.resolver.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Holds the home page until the things that change its height are known: the FAQ,
 *   the price list, the gallery and the references (their sections exist only with content) and the font of the website. A link to an anchor (`/#faq`,
 *   `/#kontakt`) then scrolls to the right place and the text does not jump.
 * @usage `resolve: { ready: homeReadyResolver }` of the home route.
 * @dependencies WebContentService (the same request the page and the menu read), document.fonts.
 * @note The page never waits longer than HOME_READY_TIMEOUT_MS - a late content or font is used once it
 *   comes.
 */

import { DOCUMENT, inject } from '@angular/core';
import { ResolveFn } from '@angular/router';
import { catchError, forkJoin, from, map, of, timeout } from 'rxjs';
import { WebContentService } from '../web-content.service';

/** Longest wait of the home page (ms). */
export const HOME_READY_TIMEOUT_MS = 1500;

/** Weights of the website font (theme.css, `--ff`) the page is laid out with. */
const FONTS = ['400 1em "Source Sans Pro"', '600 1em "Source Sans Pro"'];
/** One character of each subset of the font (latin, latin-ext) - both files are loaded. */
const FONT_SAMPLE = 'aě';

/**
 * @description Resolver of the home route (see the file header).
 * @returns true once the page may render.
 */
export const homeReadyResolver: ResolveFn<boolean> = () => {
  const fonts = inject(DOCUMENT).fonts;
  const content = inject(WebContentService);

  return forkJoin([
    content.faq(),
    content.priceList(),
    content.gallery(),
    content.references(),
    from(Promise.all(FONTS.map(font => fonts.load(font, FONT_SAMPLE)))).pipe(catchError(() => of(null))),
  ]).pipe(map(() => true), timeout({ first: HOME_READY_TIMEOUT_MS, with: () => of(true) }));
};
