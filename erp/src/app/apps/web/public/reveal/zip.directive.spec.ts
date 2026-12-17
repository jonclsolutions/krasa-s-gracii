/**
 * @file zip.directive.spec.ts
 * @path src/app/apps/web/public/reveal/zip.directive.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of ZipDirective: the sides of the blocks, the movement tied to the scroll in both
 *   directions, the end of the page, reduced motion, a change of the layout, the end. SmoothScroll is
 *   tested here and with the opening scene.
 * @dependencies
 * - a small host with fixed positions; spies of window.scrollY, requestAnimationFrame, matchMedia.
 */

import { Component, signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ZipDirective } from './zip.directive';

@Component({
  standalone: true,
  imports: [ZipDirective],
  template: `
    <div [style.top.px]="top()" style="position: absolute; left: 0; width: 1000px; height: 4000px">
      <div appZip style="position: absolute; top: 2000px; left: 0; width: 1000px; height: 600px">
        <i data-zip style="position: absolute; top: 0; left: 0; width: 600px; height: 100px"></i>
        <i data-zip style="position: absolute; top: 0; left: 620px; width: 380px; height: 100px"></i>
        <i data-zip style="position: absolute; top: 200px; left: 0; width: 1000px; height: 100px"></i>
        <i data-zip style="position: absolute; top: 400px; left: 0; width: 1000px; height: 100px"></i>
      </div>
    </div>`,
})
class HostComponent {
  /** Place of the page on the screen (a scrolled page is higher). */
  readonly top = signal(0);
}

describe('ZipDirective', () => {
  let fixture: ComponentFixture<HostComponent>;
  let scrollY: number;
  let frames: (() => void)[];
  let reduced: boolean;
  let reducedChange: () => void;
  let resized: () => void;
  const blocks = () => Array.from((fixture.nativeElement as HTMLElement).querySelectorAll<HTMLElement>('[data-zip]'));
  /** Shifts of the blocks to the side (0 = in its place). */
  const shifts = () => blocks().map(block => parseFloat(block.style.transform.slice('translate3d('.length)) || 0);

  /** Creates the host on a page scrolled by `y`. */
  function create(y = 0): void {
    scrollY = y;
    fixture = TestBed.createComponent(HostComponent);
    fixture.componentInstance.top.set(-y);
    fixture.detectChanges();
  }

  /** Scrolls and runs the planned frames until the blocks rest. */
  function scrollTo(y: number): void {
    scrollY = y;
    window.dispatchEvent(new Event('scroll'));
    for (let i = 0; frames.length && i < 500; i++) frames.shift()!();
  }

  beforeEach(() => {
    frames = [];
    reduced = false;
    spyOnProperty(window, 'scrollY').and.callFake(() => scrollY);
    spyOn(window, 'requestAnimationFrame').and.callFake((run: FrameRequestCallback) => frames.push(() => run(0)));
    spyOn(window, 'cancelAnimationFrame').and.callFake(() => { frames = []; });
    spyOn(window, 'ResizeObserver').and.callFake(function (callback: () => void) {
      resized = callback;
      return { observe: () => {}, disconnect: () => {} };
    } as any);
    spyOn(window, 'matchMedia').and.returnValue({
      get matches() { return reduced; },
      addEventListener: (_: string, listener: () => void) => { reducedChange = listener; },
    } as any);
    TestBed.configureTestingModule({ imports: [HostComponent] });
  });

  /**
   * @description Under the screen the left and the right block wait on their sides, the blocks over the whole
   *   width by turns. Once they are well on the screen they are in
   *   their place without any style; scrolling up opens the zip again.
   * @input the top of the page; a scroll past the blocks; back to the top.
   * @output shifts - + - +; nothing left; the shifts again.
   */
  it('closes and opens with the scroll', () => {
    create();
    const waiting = shifts();
    expect(waiting.map(Math.sign)).toEqual([-1, 1, -1, 1]);
    expect(blocks().every(block => block.classList.contains('zip'))).toBeTrue();

    scrollTo(2600);
    expect(blocks().map(block => block.style.transform)).toEqual(['', '', '', '']);
    scrollTo(0);
    expect(shifts()).toEqual(waiting);
  });

  /**
   * @description Half-way a block is nearer; the one under it is still farther.
   * @input the scroll at which the first block is in the middle of its way.
   * @output 0 < shift of the first < shift of the third.
   */
  it('follows the scroll on the way', () => {
    create();
    const full = Math.abs(shifts()[0]);
    scrollTo(2000 - window.innerHeight * 0.86);
    const [first, , third] = shifts().map(Math.abs);
    expect(first).toBeGreaterThan(0);
    expect(first).toBeLessThan(full);
    expect(third).toBeGreaterThanOrEqual(first);
  });

  /**
   * @description At the end of the page every block is in its place, also one that never gets higher.
   * @input a page ending right under the blocks (its height reported so), opened at its end.
   * @output no shift at once, without a frame.
   */
  it('is closed at the end of the page', () => {
    const last = 2000;
    spyOnProperty(document.documentElement, 'scrollHeight').and.returnValue(last + window.innerHeight);
    create(last);
    expect(shifts()).toEqual([0, 0, 0, 0]);
    expect(frames).toEqual([]);
  });

  /**
   * @description A change of the page measures again from the places of the layout, not from the moved
   *   ones; a resize of the window too.
   * @input waiting blocks; a reported change of the size; resize.
   * @output the same shifts.
   */
  it('measures the layout again', () => {
    create();
    const waiting = shifts();
    resized();
    expect(shifts()).toEqual(waiting);
    window.dispatchEvent(new Event('resize'));
    expect(shifts()).toEqual(waiting);
  });

  /**
   * @description Reduced motion, also switched on later, leaves the blocks in their place; after the page
   *   is closed nothing follows the scroll.
   * @input the setting changed; scroll; a new page destroyed, scroll.
   * @output no style, no class, no frame.
   */
  it('stops with reduced motion and with the page', () => {
    create();
    reduced = true;
    reducedChange();
    expect(shifts()).toEqual([0, 0, 0, 0]);
    expect(blocks().some(block => block.classList.contains('zip'))).toBeFalse();
    scrollY = 900;
    window.dispatchEvent(new Event('scroll'));
    expect(frames).toEqual([]);
    fixture.destroy();

    reduced = false;
    create();
    fixture.destroy();
    window.dispatchEvent(new Event('scroll'));
    expect(frames).toEqual([]);
  });
});
