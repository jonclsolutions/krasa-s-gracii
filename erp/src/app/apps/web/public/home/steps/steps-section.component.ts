/**
 * @file steps-section.component.ts
 * @path src/app/apps/web/public/home/steps/steps-section.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Three steps from the first message to the chosen care: round mirrors with a drawing, between
 *   them an arrow painted by a lipstick and by a brush.
 * @usage `<app-steps-section />` inside the section `#jak-to-probiha` of the home page.
 * @dependencies BasePublicComponent (translations `home.steps`), RevealDirective, RevealWordsDirective,
 *   BeautyIconComponent (the tools painting the arrows).
 * @note An ordered list: a screen reader reads the number of every step; the drawings and the arrows are
 *   decorations.
 */

import { ChangeDetectionStrategy, Component } from '@angular/core';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { RevealDirective } from '../../reveal/reveal.directive';
import { RevealWordsDirective } from '../../reveal/reveal-words.directive';
import { BeautyIconComponent, BeautyIconName } from '../beauty-icon/beauty-icon.component';

/** Keys of the texts `home.steps.items` in their order, with the tool painting the arrow to the next one. */
const STEPS: readonly { key: 'contact' | 'meeting' | 'choice'; tool?: BeautyIconName }[] = [
  { key: 'contact', tool: 'lipstick' },
  { key: 'meeting', tool: 'brush' },
  { key: 'choice' },
];

@Component({
  selector: 'app-steps-section',
  standalone: true,
  imports: [RevealDirective, RevealWordsDirective, BeautyIconComponent],
  templateUrl: './steps-section.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', '../../shared-styles/drawing.css', './steps-section.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class StepsSectionComponent extends BasePublicComponent {
  protected readonly translationKey = 'home';
  protected readonly steps = STEPS;
}
