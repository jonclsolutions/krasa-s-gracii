/**
 * @file opening-scene.spec.ts
 * @path src/app/apps/web/public/home/opening/opening-scene.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of the opening scene: the arithmetic of the poses and OpeningSceneDirective
 *   (measuring, frames, landing / vanishing tiles, leaning, reduced motion, missing parts, the end).
 * @dependencies
 * - a small host with fixed positions; spies of window.scrollY, requestAnimationFrame, matchMedia.
 */

import { Component, signal } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { OpeningSceneDirective } from './opening-scene.directive';
import { Flight, MIRROR_START_SCALE, SWING_PEAK, mirrorPose, sceneProgress, tilePose } from './opening-scene';

@Component({
  standalone: true,
  imports: [OpeningSceneDirective],
  template: `
    <div appOpeningScene [style.top.px]="top()" style="position: absolute; left: 0; width: 1000px; height: 3000px">
      @if (complete()) {
        <div data-above-mirror style="position: absolute; top: 100px; left: 0; width: 10px; height: 20px"></div>
        <div data-tiles style="position: absolute; top: 0; left: 0">
          <i data-tile="care" style="position: absolute; top: 200px; left: 100px; width: 80px; height: 80px"></i>
          <i data-tile="grace" style="position: absolute; top: 200px; left: 800px; width: 80px; height: 80px"></i>
          <i data-tile="jar" style="position: absolute; top: 100px; left: 300px; width: 80px; height: 80px"></i>
        </div>
        <section style="position: absolute; top: 2000px; left: 0; width: 1000px; height: 1000px">
          <b data-mirror style="position: absolute; top: 100px; left: 400px; width: 200px; height: 300px; transform-origin: 50% 0"></b>
          <u data-landing="care" style="position: absolute; top: 400px; left: 60px; width: 40px; height: 40px"></u>
          <u data-landing="grace" style="position: absolute; top: 400px; left: 700px; width: 40px; height: 40px"></u>
        </section>
      }
    </div>`,
})
class HostComponent {
  readonly complete = signal(true);
  /** Place of the scene on the screen (a scrolled page has it higher). */
  readonly top = signal(0);
}

describe('opening scene', () => {
  const flight: Flight = { x: 100, y: 200, scale: 0.5, vanishes: false, swing: 30 };

  /**
   * @description Share of the scene and the pose of the mirror at its ends.
   * @input scroll before, inside, after the scene; a page with nothing to scroll.
   * @output 0, 0.5, 1, 1; peeking and bigger at 0, in its place at 1.
   */
  it('moves the mirror from the edge of the screen to its place', () => {
    expect([sceneProgress(-5, 100), sceneProgress(50, 100), sceneProgress(500, 100), sceneProgress(0, 0)]).toEqual([0, 0.5, 1, 1]);
    expect(mirrorPose(0, -300)).toEqual({ x: 0, y: -300, scale: MIRROR_START_SCALE, opacity: 1 });
    expect(mirrorPose(1, -300)).toEqual({ x: 0, y: -0, scale: 1, opacity: 1 });
  });

  /**
   * @description A landing tile waits, swings to the side and ends exactly at its goal; a vanishing
   *   one is invisible at the end; a later tile is behind an earlier one.
   * @input progress 0, between, 1; index 0 and 5.
   * @output poses as described.
   */
  it('flies the tiles to their goals', () => {
    expect(tilePose(0, 0, flight)).toEqual({ x: 0, y: 0, scale: 1, opacity: 1 });
    const end = tilePose(1, 7, flight);
    expect([Math.round(end.x), end.y, end.scale, end.opacity]).toEqual([100, 200, 0.5, 1]);
    expect(tilePose(1, 0, { ...flight, vanishes: true }).opacity).toBe(0);
    expect(tilePose(0.5, 5, flight).y).toBeLessThan(tilePose(0.5, 0, flight).y);
    const peak = Array.from({ length: 101 }, (_, i) => tilePose(i / 100, 0, flight)).reduce((a, b) => b.x - b.y / 2 > a.x - a.y / 2 ? b : a);
    expect(peak.x - peak.y / 2).toBeCloseTo(30, 0);
    expect(peak.y / 200).toBeCloseTo(SWING_PEAK, 1);
  });
});

describe('OpeningSceneDirective', () => {
  let fixture: ComponentFixture<HostComponent>;
  let scrollY: number;
  let frames: (() => void)[];
  let reduced: boolean;
  let wide: boolean;
  let reducedChange: () => void;
  let resized: () => void;
  let host: HTMLElement;
  const find = (selector: string) => host.querySelector<HTMLElement>(selector)!;
  const centre = (selector: string) => {
    const rect = find(selector).getBoundingClientRect();
    return [Math.round(rect.left + rect.width / 2), Math.round(rect.top + rect.height / 2)];
  };
  /** Runs the planned frames until the scene rests. */
  const settle = () => {
    let count = 0;
    while (frames.length && count < 500) {
      frames.shift()!();
      count++;
    }
    return count;
  };
  const scrollTo = (y: number) => {
    scrollY = y;
    window.dispatchEvent(new Event('scroll'));
  };

  /** Creates the host, the page scrolled by `scrollY`. */
  function create(complete = true): void {
    fixture = TestBed.createComponent(HostComponent);
    fixture.componentInstance.complete.set(complete);
    fixture.componentInstance.top.set(-scrollY);
    fixture.detectChanges();
    host = fixture.nativeElement.querySelector('[appOpeningScene]');
  }

  beforeEach(() => {
    scrollY = 0;
    frames = [];
    reduced = false;
    wide = true;
    spyOnProperty(window, 'scrollY').and.callFake(() => scrollY);
    spyOn(window, 'requestAnimationFrame').and.callFake((run: FrameRequestCallback) => frames.push(() => run(0)));
    spyOn(window, 'cancelAnimationFrame').and.callFake(() => { frames = []; });
    // only the resize the tests ask for
    spyOn(window, 'ResizeObserver').and.callFake(function (callback: () => void) {
      resized = callback;
      return { observe: () => {}, disconnect: () => {} };
    } as any);
    spyOn(window, 'matchMedia').and.callFake((query: string) => ({
      get matches() { return query.includes('reduced') ? reduced : wide; },
      addEventListener: (_: string, listener: () => void) => { reducedChange = listener; },
    }) as any);
    TestBed.configureTestingModule({ imports: [HostComponent] });
  });

  /**
   * @description At the top the mirror peeks at the bottom of the screen, bigger, the tiles wait; at the
   *   end everything is in its place and the tiles of the values are exactly on them.
   * @input scrollY 0, then past the end.
   * @output top of the mirror at 76 % of the screen; then no shift, the centres equal, the jar invisible.
   */
  it('carries the mirror and the tiles to the next section', () => {
    create();
    expect(host.className).toContain('opening--live');
    expect(host.className).toContain('opening--landing');
    const top = host.getBoundingClientRect().top;
    expect(Math.round(find('[data-mirror]').getBoundingClientRect().top)).toBe(Math.round(Math.max(window.innerHeight * 0.76, top + 160)));
    expect(find('[data-mirror]').style.transform).toContain('scale(1.3)');
    expect(centre('[data-tile="care"]')[1]).toBe(Math.round(top + 240));

    scrollTo(5000);
    scrollTo(5000);
    expect(frames.length).withContext('one frame at a time').toBe(1);
    expect(settle()).toBeGreaterThan(5);
    expect(find('[data-mirror]').style.transform).toContain('scale(1)');
    for (const name of ['care', 'grace']) expect(centre(`[data-tile="${name}"]`)).toEqual(centre(`[data-landing="${name}"]`));
    expect(find('[data-tile="jar"]').style.opacity).toBe('0');
  });

  /**
   * @description On a narrow page the values keep their icons and every tile disappears behind the
   *   mirror; opened in the middle of the page the scene starts finished.
   * @input (min-width) not matching, scrollY past the end before the start; then a resize of
   *   the window; a wide page and a new size of the content.
   * @output no landing class; every tile invisible without a frame, also after the resize; the landing class.
   */
  it('hides every tile behind the mirror on a narrow page', () => {
    wide = false;
    scrollY = 5000;
    create();
    expect(host.className).not.toContain('opening--landing');
    const opacities = () => Array.from(host.querySelectorAll<HTMLElement>('[data-tile]'), tile => tile.style.opacity);
    expect(opacities()).toEqual(['0', '0', '0']);
    window.dispatchEvent(new Event('resize'));
    expect(opacities()).toEqual(['0', '0', '0']);
    wide = true;
    resized();
    expect(host.className).toContain('opening--landing');
    expect(opacities()).toEqual(['1', '1', '0']);
    expect(frames).toEqual([]);
  });

  /**
   * @description The tiles lean after a mouse, never after a finger.
   * @input pointermove of a touch, then of a mouse in the corner of the screen.
   * @output no variable; then -1 / -1.
   */
  it('leans the tiles after the mouse', () => {
    create();
    const move = (pointerType: string) => host.dispatchEvent(new PointerEvent('pointermove', { pointerType, clientX: 0, clientY: 0 }));
    const lean = () => [find('[data-tiles]').style.getPropertyValue('--lean-x'), find('[data-tiles]').style.getPropertyValue('--lean-y')];
    move('touch');
    expect(lean()).toEqual(['', '']);
    move('mouse');
    expect(lean()).toEqual(['-1.000', '-1.000']);
  });

  /**
   * @description Reduced motion, switched on while the page is open, puts everything to its place;
   *   scrolling and the mouse then do nothing.
   * @input running scene; the change of the setting; scroll, pointermove.
   * @output no class, no transform, no frame.
   */
  it('stops with reduced motion', () => {
    create();
    reduced = true;
    reducedChange();
    expect(host.className).not.toContain('opening--live');
    expect([find('[data-mirror]').style.transform, find('[data-tile]').style.transform, find('[data-tile]').style.opacity]).toEqual(['', '', '']);
    scrollTo(500);
    host.dispatchEvent(new PointerEvent('pointermove', { pointerType: 'mouse' }));
    expect(frames).toEqual([]);
    expect(find('[data-tiles]').style.getPropertyValue('--lean-x')).toBe('');
  });

  /**
   * @description Without its parts the scene does not run; after the page is closed no listener stays.
   * @input host without content; a running scene destroyed, then a scroll.
   * @output no class; no frame.
   */
  it('needs its parts and ends with the page', () => {
    create(false);
    expect(host.className).not.toContain('opening--live');
    fixture.destroy();

    create();
    fixture.destroy();
    scrollTo(300);
    expect(frames).toEqual([]);
  });
});
