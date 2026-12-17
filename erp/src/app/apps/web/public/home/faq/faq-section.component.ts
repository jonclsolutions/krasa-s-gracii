/**
 * @file faq-section.component.ts
 * @path src/app/apps/web/public/home/faq/faq-section.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Section of the frequently asked questions: the questions of the database (admin: Texty
 *   webu → FAQ) grouped by their categories; an answer opens under its question.
 * @usage `<app-faq-section [categories]="…" />` inside the section `#faq` of the home page - rendered
 *   only when there is a question.
 * @dependencies BasePublicComponent (translations `faq`, current language), localizedText,
 *   RevealDirective, RevealWordsDirective, ZipDirective, SmoothDetailsDirective.
 * @note Native `<details>`: it works with the keyboard, readers of the screen and the search of the
 *   browser also without the animation. Answers are plain text - their line breaks are kept, never HTML.
 */

import { ChangeDetectionStrategy, Component, inject, input } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { LocalizationService } from '../../../../../shared/services/localization.service';
import { RevealDirective } from '../../reveal/reveal.directive';
import { RevealWordsDirective } from '../../reveal/reveal-words.directive';
import { ZipDirective } from '../../reveal/zip.directive';
import { SmoothDetailsDirective } from './smooth-details.directive';
import { PublicFaqCategory, localizedText } from '../../web-content.service';

@Component({
  selector: 'app-faq-section',
  standalone: true,
  imports: [RevealDirective, RevealWordsDirective, ZipDirective, SmoothDetailsDirective],
  templateUrl: './faq-section.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', './faq-section.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class FaqSectionComponent extends BasePublicComponent {
  protected readonly translationKey = 'faq';

  /** Categories with at least one question. */
  readonly categories = input.required<PublicFaqCategory[]>();

  protected readonly lang = toSignal(inject(LocalizationService).currentLanguage$, { initialValue: 'cz' });
  protected readonly text = localizedText;
}
