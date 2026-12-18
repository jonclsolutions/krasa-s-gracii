/**
 * @file hour-course.component.ts
 * @path src/app/apps/web/public/home/hour-course/hour-course.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Course of the free introductory hour on its card: four points on a ribbon that draws itself
 *   behind them, each with a drawing on a tilted tile. The tiles stand slightly higher and lower; on a narrow
 *   card the points are one under another and the ribbon leads down.
 * @usage `<app-hour-course [points]="t.services.items.beauty_hour.points" />`
 * @dependencies ../../shared-styles/theme.css (tokens), RevealDirective (the entrance).
 * @note An ordered list - the points follow one another in time. The ribbon and the drawings are decorations
 *   (`aria-hidden`). Drawn in SVG and CSS, no library: nothing more to download or to keep up to date.
 */

import { ChangeDetectionStrategy, Component, input } from '@angular/core';

import { RevealDirective } from '../../reveal/reveal.directive';

/** Keys of the texts `points` in the order in which they happen. */
const POINTS = ['place', 'demo', 'try', 'purchase'] as const;

/** Texts of the points (a text the website does not have yet is missing). */
export type HourCourseTexts = Partial<Record<typeof POINTS[number], { title: string; text: string }>>;

@Component({
  selector: 'app-hour-course',
  standalone: true,
  imports: [RevealDirective],
  templateUrl: './hour-course.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', '../../shared-styles/drawing.css', './hour-course.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class HourCourseComponent {
  readonly points = input.required<HourCourseTexts>();
  protected readonly keys = POINTS;
}
