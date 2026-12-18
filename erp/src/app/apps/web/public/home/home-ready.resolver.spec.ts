/**
 * @file home-ready.resolver.spec.ts
 * @path src/app/apps/web/public/home/home-ready.resolver.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of homeReadyResolver: the home page waits for the FAQ and the font, a failed
 *   font does not hold it and it never waits longer than HOME_READY_TIMEOUT_MS.
 * @dependencies WebContentService stub (faq), document.fonts.load spied, fakeAsync.
 */

import { TestBed, fakeAsync, flushMicrotasks, tick } from '@angular/core/testing';
import { NEVER, Observable, of } from 'rxjs';

import { HOME_READY_TIMEOUT_MS, homeReadyResolver } from './home-ready.resolver';
import { WebContentService } from '../web-content.service';

describe('homeReadyResolver', () => {
  let load: jasmine.Spy;
  let results: boolean[];

  beforeEach(() => {
    load = spyOn(document.fonts, 'load').and.resolveTo([]);
    results = [];
  });

  /** Runs the resolver with the given FAQ and price list. */
  function run(faq: Observable<unknown[]>, priceList: Observable<unknown[]> = of([])): void {
    TestBed.configureTestingModule({ providers: [{ provide: WebContentService, useValue: { faq: () => faq, priceList: () => priceList, gallery: () => of([]), references: () => of([]) } }] });
    (TestBed.runInInjectionContext(() => homeReadyResolver({} as never, {} as never)) as Observable<boolean>).subscribe(value => results.push(value));
  }

  /**
   * @description The page renders once both weights of the font and the FAQ are there.
   * @input FAQ at once, the font loaded.
   * @output two fonts asked for with a Czech letter; nothing before the font, then true.
   */
  it('waits for the FAQ and the font', fakeAsync(() => {
    run(of([]));
    expect(load.calls.allArgs()).toEqual([['400 1em "Source Sans Pro"', 'aě'], ['600 1em "Source Sans Pro"', 'aě']]);
    expect(results).toEqual([]);
    flushMicrotasks();
    expect(results).toEqual([true]);
  }));

  /**
   * @description A font that cannot be loaded does not hold the page.
   * @input FAQ at once, the font rejected.
   * @output true.
   */
  it('renders without the font when it fails', fakeAsync(() => {
    load.and.rejectWith(new Error('offline'));
    run(of([]));
    flushMicrotasks();
    expect(results).toEqual([true]);
  }));

  /**
   * @description A slow answer does not hold the page.
   * @input the price list never comes.
   * @output nothing just before the limit; true at the limit.
   */
  it('renders after the limit', fakeAsync(() => {
    run(of([]), NEVER);
    tick(HOME_READY_TIMEOUT_MS - 1);
    expect(results).toEqual([]);
    tick(1);
    expect(results).toEqual([true]);
  }));
});
