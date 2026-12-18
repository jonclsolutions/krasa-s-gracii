/**
 * @file price-art.component.spec.ts
 * @path src/app/apps/web/public/home/price-list/price-art/price-art.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit test of the drawings of the price list: every key has its own one, hidden from screen
 *   readers.
 * @dependencies none
 */

import { TestBed } from '@angular/core/testing';

import { PRICE_ARTS, PriceArtComponent } from './price-art.component';

describe('PriceArtComponent', () => {
  /**
   * @description A drawing for every key of the choice, none twice.
   * @input every key of PRICE_ARTS.
   * @output as many different drawings with shapes; aria-hidden.
   */
  it('draws every key', () => {
    const fixture = TestBed.createComponent(PriceArtComponent);
    const drawings = PRICE_ARTS.map(kind => {
      fixture.componentRef.setInput('kind', kind);
      fixture.detectChanges();
      return (fixture.nativeElement as HTMLElement).querySelector('svg')!.innerHTML;
    });
    expect(new Set(drawings).size).toBe(PRICE_ARTS.length);
    expect(drawings.every(drawing => drawing.includes('<path'))).toBeTrue();
    expect(fixture.nativeElement.getAttribute('aria-hidden')).toBe('true');
  });
});
