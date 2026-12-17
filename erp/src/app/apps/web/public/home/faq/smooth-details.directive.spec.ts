/**
 * @file smooth-details.directive.spec.ts
 * @path src/app/apps/web/public/home/faq/smooth-details.directive.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of SmoothDetailsDirective: opening, closing, a click in the middle of the
 *   movement, a click in the content, reduced motion.
 * @dependencies
 * - the Web Animations of the browser (finished by hand), matchMedia spy.
 */

import { Component } from '@angular/core';
import { TestBed } from '@angular/core/testing';

import { SmoothDetailsDirective } from './smooth-details.directive';

@Component({
  standalone: true,
  imports: [SmoothDetailsDirective],
  template: `<details appSmoothDetails><summary><span>Q</span></summary><div style="overflow: hidden"><p style="height: 100px; margin: 0">A</p></div></details>`,
})
class HostComponent {}

describe('SmoothDetailsDirective', () => {
  let details: HTMLDetailsElement;
  let content: HTMLElement;
  const click = () => details.querySelector<HTMLElement>('span')!.click();
  const running = () => content.getAnimations()[0];
  /** Jumps to the end of the movement and waits until the directive has finished it. */
  const finish = async () => {
    const animation = running();
    animation.finish();
    await new Promise(resolve => setTimeout(resolve, 50));
  };

  /** Creates the element in the page (the heights are real). */
  function create(): void {
    spyOn(window, 'matchMedia').and.returnValue({ matches: false } as MediaQueryList);
    const fixture = TestBed.createComponent(HostComponent);
    fixture.detectChanges();
    document.body.appendChild(fixture.nativeElement);
    details = fixture.nativeElement.querySelector('details');
    content = details.querySelector('div')!;
  }

  /**
   * @description The content unrolls from nothing to its height and rolls up again; the element is open
   *   until the end of the closing, nothing stays of the animation.
   * @input click, end of the movement; click, end.
   * @output open with the height 0 first, then 100; is-closing while still open; closed.
   */
  it('unrolls and rolls up the content', async () => {
    create();
    click();
    running().pause();
    running().currentTime = 0;
    expect([details.open, content.offsetHeight]).toEqual([true, 0]);
    await finish();
    expect([details.open, content.offsetHeight, content.getAnimations().length]).toEqual([true, 100, 0]);

    click();
    expect([details.open, details.classList.contains('is-closing')]).toEqual([true, true]);
    await finish();
    expect([details.open, details.classList.contains('is-closing'), content.getAnimations().length]).toEqual([false, false, 0]);
  });

  /**
   * @description A click in the middle of the movement turns it back from the current height.
   * @input opening paused half-way; click; click again; end.
   * @output one animation starting at the same height, closing; then opening; open at the end.
   */
  it('turns back in the middle of the movement', async () => {
    create();
    click();
    running().pause();
    running().currentTime = 80;
    const height = content.offsetHeight;
    expect(height).toBeGreaterThan(0);
    expect(height).toBeLessThan(100);

    click();
    running().pause();
    running().currentTime = 0;
    expect([content.getAnimations().length, content.offsetHeight]).toEqual([1, height]);
    expect(details.classList).toContain('is-closing');

    click();
    expect(details.classList).not.toContain('is-closing');
    await finish();
    expect(details.open).toBeTrue();
  });

  /**
   * @description A click in the content changes nothing; with reduced motion the element opens natively.
   * @input click in the open content; reduced motion + click.
   * @output still open, no animation; open at once, no animation.
   */
  it('leaves the content and reduced motion alone', async () => {
    create();
    details.open = true;
    content.click();
    expect([details.open, content.getAnimations().length]).toEqual([true, 0]);

    (window.matchMedia as jasmine.Spy).and.returnValue({ matches: true } as MediaQueryList);
    const fixture = TestBed.createComponent(HostComponent);
    fixture.detectChanges();
    const native = fixture.nativeElement.querySelector('details') as HTMLDetailsElement;
    native.querySelector<HTMLElement>('summary')!.click();
    expect([native.open, native.querySelector('div')!.getAnimations().length]).toEqual([true, 0]);
  });
});
