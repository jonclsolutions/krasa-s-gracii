/**
 * @file public-header.component.ts
 * @path src/app/apps/web/public/components/public-header/public-header.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2025
 * @description Header of the website: the logo with the name of the brand and the menu of the sections of
 *   the home page. It stays at the top while scrolling; the section being read is marked. On a narrow
 *   screen the menu opens under the header.
 * @dependencies
 * - BasePublicComponent (translations `navigation`, the logo of the company profile).
 * - HomeSectionsService: the sections on the page and the one being read.
 * @note The links lead to the home page with an anchor (`/#sluzby`), so they work on the privacy policy
 *   and the 404 page too; the scrolling is done by the router (anchorScrolling, app.config.ts).
 */

import { ChangeDetectionStrategy, Component, ElementRef, inject, signal, viewChild } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { HomeSectionsService } from '../../home/home-sections.service';

@Component({
  selector: 'app-public-header',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './public-header.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', './public-header.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { '(document:keydown.escape)': 'onEscape()' },
})
export class PublicHeaderComponent extends BasePublicComponent {
  protected readonly translationKey = 'navigation';
  protected override readonly loadSiteSettings = true;

  protected readonly sections = inject(HomeSectionsService);
  /** The menu of a narrow screen is open. */
  protected readonly menuOpen = signal(false);
  private readonly menuButton = viewChild<ElementRef<HTMLButtonElement>>('menuButton');

  /** @description Opens / closes the menu of a narrow screen. */
  toggleMenu(): void {
    this.menuOpen.update(open => !open);
  }

  /** @description Closes the menu (a link was chosen). */
  closeMenu(): void {
    this.menuOpen.set(false);
  }

  /** @description Escape closes the open menu and returns the focus to its button. */
  protected onEscape(): void {
    if (!this.menuOpen()) return;
    this.closeMenu();
    this.menuButton()?.nativeElement.focus();
  }
}
