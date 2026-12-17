/**
 * @file price-list-section.component.ts
 * @path src/app/apps/web/public/home/price-list/price-list-section.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Section of the price list: the groups of the database (admin: Texty webu → Ceník) one under
 *   another, each on a wide card with its heading and note beside the items, and the button to the
 *   contact.
 * @usage `<app-price-list-section [categories]="…" />` inside the section `#cenik` of the home page -
 *   rendered only when there is an item.
 * @dependencies BasePublicComponent (translations `price_list`), RevealDirective, RevealWordsDirective,
 *   ZipDirective.
 * @note A list of terms (`dl`): a screen reader reads every service with its price; the dotted line
 *   between them is a decoration.
 */

import { ChangeDetectionStrategy, Component, input } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { RevealDirective } from '../../reveal/reveal.directive';
import { RevealWordsDirective } from '../../reveal/reveal-words.directive';
import { ZipDirective } from '../../reveal/zip.directive';
import { PublicPriceCategory } from '../../web-content.service';

/**
 * @description Price list of the website.
 * @usage Home page between the services and the part about me.
 * @note The texts are plain text - the line breaks of a note are kept, never HTML.
 */
@Component({
  selector: 'app-price-list-section',
  standalone: true,
  imports: [RouterLink, RevealDirective, RevealWordsDirective, ZipDirective],
  templateUrl: './price-list-section.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', './price-list-section.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class PriceListSectionComponent extends BasePublicComponent {
  protected readonly translationKey = 'price_list';

  /** Groups with at least one item. */
  readonly categories = input.required<PublicPriceCategory[]>();
}
