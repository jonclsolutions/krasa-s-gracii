/**
 * @file hour-course.component.spec.ts
 * @path src/app/apps/web/public/home/hour-course/hour-course.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit test of the course of the free hour: the points in their order with a drawing each, the
 *   decorations hidden from screen readers, a missing text.
 * @dependencies none
 */

import { TestBed } from '@angular/core/testing';

import { HourCourseComponent } from './hour-course.component';

describe('HourCourseComponent', () => {
  /**
   * @description Four points in an ordered list, whatever the order of the texts is.
   * @input texts of the purchase, the place and the trial; the one of the demonstration is missing.
   * @output the titles in the order of the hour with an empty second one; four different drawings; the
   *   ribbons and the tiles hidden from screen readers.
   */
  it('shows the points in their order', () => {
    const text = (title: string) => ({ title, text: `${title} text` });
    const fixture = TestBed.createComponent(HourCourseComponent);
    fixture.componentRef.setInput('points', { purchase: text('Buy'), place: text('Home'), try: text('Try') });
    fixture.detectChanges();
    const all = (selector: string) => Array.from((fixture.nativeElement as HTMLElement).querySelectorAll(`ol ${selector}, svg${selector}`));

    expect(all('.point-title').map(title => title.textContent)).toEqual(['Home', '', 'Try', 'Buy']);
    expect(all('.point-text').map(body => body.textContent)).toEqual(['Home text', '', 'Try text', 'Buy text']);
    expect(new Set(all('.point-tile').map(tile => tile.innerHTML)).size).toBe(4);
    expect([...all('.point-tile'), ...all('.ribbon')].map(node => node.getAttribute('aria-hidden'))).toEqual(Array(6).fill('true'));
  });
});
