/**
 * @file reveal.spec.ts
 * @path src/app/apps/web/public/reveal/reveal.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of RevealDirective and RevealWordsDirective: waiting and seen elements, a
 *   browser without IntersectionObserver, the words of a heading written as text.
 * @dependencies
 * - IntersectionObserver spy.
 */

import { Component, DOCUMENT, signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';

import { RevealDirective } from './reveal.directive';
import { RevealWordsDirective } from './reveal-words.directive';

@Component({
  standalone: true,
  imports: [RevealDirective, RevealWordsDirective],
  template: '<h2 appReveal [appRevealWords]="text()"></h2>',
  styles: 'h2 { color: red; }',
})
class HostComponent {
  readonly text = signal<string | null>('Krása  nemá\nvěk');
}

/** The same heading without styles - its elements carry no style scope. */
@Component({ standalone: true, imports: [RevealWordsDirective], template: '<h2 appRevealWords="a b"></h2>' })
class PlainComponent {}

describe('RevealDirective, RevealWordsDirective', () => {
  /**
   * @description The element waits until it is seen, once; the observer ends then and with the page.
   * @input observer reporting "not yet", then "in view"; destroy.
   * @output class reveal; is-visible only after the second; disconnect each time.
   */
  it('marks the element once it is seen', () => {
    const disconnect = jasmine.createSpy('disconnect');
    let report!: (entries: object[]) => void;
    spyOn(window, 'IntersectionObserver').and.callFake(function (callback: typeof report) {
      report = callback;
      return { observe: () => {}, disconnect };
    } as any);
    const fixture = TestBed.createComponent(HostComponent);
    fixture.detectChanges();
    const classes = (fixture.nativeElement.querySelector('h2') as HTMLElement).classList;
    expect(classes).toContain('reveal');
    report([{ isIntersecting: false }]);
    expect(classes).not.toContain('is-visible');
    report([{ isIntersecting: true }]);
    expect(classes).toContain('is-visible');
    expect(disconnect).toHaveBeenCalledTimes(1);
    fixture.destroy();
    expect(disconnect).toHaveBeenCalledTimes(2);
  });

  /**
   * @description A browser without IntersectionObserver shows everything at once.
   * @input document whose window has no observer.
   * @output no class reveal.
   */
  it('hides nothing without IntersectionObserver', () => {
    TestBed.configureTestingModule({ providers: [{ provide: DOCUMENT, useValue: new Proxy(document, {
      get: (doc, key) => {
        if (key === 'defaultView') return {};
        const value = Reflect.get(doc, key);
        return typeof value === 'function' ? value.bind(doc) : value;
      },
    }) }] });
    const fixture = TestBed.createComponent(HostComponent);
    fixture.detectChanges();
    expect(fixture.nativeElement.querySelector('h2').classList).not.toContain('reveal');
  });

  /**
   * @description The words are spans in their order with the style scope of the host, the text stays
   *   whole and is never HTML; a non-breaking space keeps two words together.
   * @input text with spaces and a line; HTML with a non-breaking space; nothing; a host without styles.
   * @output spans with --i; the text; no element <b>; an empty heading; spans without a scope.
   */
  it('writes a heading word by word', () => {
    const fixture = TestBed.createComponent(HostComponent);
    fixture.detectChanges();
    const heading = fixture.nativeElement.querySelector('h2') as HTMLElement;
    const words = () => Array.from(heading.querySelectorAll<HTMLElement>('.word'));
    expect(heading.textContent).toBe('Krása nemá věk');
    expect(words().map(word => word.style.getPropertyValue('--i'))).toEqual(['0', '1', '2']);
    expect(getComputedStyle(words()[0]).display).toBe('inline');
    expect(words()[0].getAttributeNames().some(name => name.startsWith('_ngcontent-'))).toBeTrue();

    fixture.componentInstance.text.set('<b>s\u00a0grácií</b> x');
    fixture.detectChanges();
    expect(words().map(word => word.textContent)).toEqual(['<b>s\u00a0grácií</b>', 'x']);
    expect(heading.querySelector('b')).toBeNull();

    fixture.componentInstance.text.set(null);
    fixture.detectChanges();
    expect(heading.childNodes.length).toBe(0);

    const plain = TestBed.createComponent(PlainComponent);
    plain.detectChanges();
    expect(plain.nativeElement.querySelector('.word').getAttributeNames()).toEqual(['class', 'style']);
  });
});
