/**
 * @file references-section.component.ts
 * @path src/app/apps/web/public/home/references/references-section.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Section of the references: cards with the text of the customer, her photo in a circle (the
 *   silhouette without one), the name and an optional detail; under them the note where the references come
 *   from and the button to the contact.
 * @usage `<app-references-section [references]="…" />` inside the section `#reference` of the home page -
 *   rendered only when there is a reference.
 * @dependencies BasePublicComponent (translations `references`), RevealDirective, RevealWordsDirective,
 *   ZipDirective.
 * @note The note is required by law: a website with references has to say whether and how it makes sure they
 *   come from real customers (Directive 2005/29/EC, art. 7(6); zákon č. 634/1992 Sb.) - do not remove it.
 * @note The texts are plain text - the line breaks are kept, never HTML.
 */

import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { RevealDirective } from '../../reveal/reveal.directive';
import { RevealWordsDirective } from '../../reveal/reveal-words.directive';
import { ZipDirective } from '../../reveal/zip.directive';
import { PublicReference } from '../../web-content.service';

@Component({
  selector: 'app-references-section',
  standalone: true,
  imports: [RouterLink, RevealDirective, RevealWordsDirective, ZipDirective],
  templateUrl: './references-section.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', './references-section.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ReferencesSectionComponent extends BasePublicComponent {
  protected readonly translationKey = 'references';

  /** References in the order of the website. */
  readonly references = input.required<PublicReference[]>();
}
