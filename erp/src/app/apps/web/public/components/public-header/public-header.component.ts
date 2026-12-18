/**
 * @file public-header.component.ts
 * @path src/app/apps/web/public/components/public-header/public-header.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2025
 * @description Header of the website, always at the top edge of the screen: the logo with the name of the
 *   brand, the menu of the sections of the home page and the phone. The section being read is marked by
 *   a marker that slides from item to item; after the introduction the header gets smaller. On a narrow
 *   screen the menu unrolls under the header and its button shows the section being read.
 * @dependencies
 * - BasePublicComponent (translations `navigation`, the logo and the phone of the company profile).
 * - HomeSectionsService: the sections on the page, the one being read, leaving the introduction.
 * @note The links lead to the home page with an anchor (`/#sluzby`), so they work on the privacy policy
 *   and the 404 page too; the scrolling is done by the router (anchorScrolling, app.config.ts).
 * @note The header gets smaller by a transform - its place in the layout, and with it the sections
 *   under it, never move.
 */

import { ChangeDetectionStrategy, Component, DestroyRef, ElementRef, afterRenderEffect, computed, inject, signal, viewChild } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { HomeSectionsService } from '../../home/home-sections.service';

/** Place of the marker in the menu (px). */
interface Marker {
  left: number;
  width: number;
}

/**
 * @description Navigation of the public website.
 * @usage `<app-public-header>` at the top of WebLayoutComponent.
 * @note Outside the home page no section is being read: no marker, the full size.
 */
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
  /** The section being read (undefined outside the home page). */
  protected readonly current = computed(() => this.sections.menu().find(section => section.id === this.sections.marked()));
  /** Place of the marker under the marked link; null = nothing is marked. */
  protected readonly marker = signal<Marker | null>(null);

  private readonly menuButton = viewChild<ElementRef<HTMLButtonElement>>('menuButton');
  private readonly menuList = viewChild.required<ElementRef<HTMLElement>>('menuList');

  constructor() {
    super();
    // the place of the link also changes without a new section: a font, a text, the width of the page
    const resize = new ResizeObserver(() => this.placeMarker());
    afterRenderEffect(() => {
      this.current();
      resize.observe(this.menuList().nativeElement);
      this.placeMarker();
    });
    inject(DestroyRef).onDestroy(() => resize.disconnect());
  }

  /**
   * @description Text of the section being read.
   * @returns The text, undefined outside the home page or when the website has no such text yet.
   */
  protected get currentLabel(): string | undefined {
    const section = this.current();

    return section && this.t?.[section.labelKey];
  }

  /**
   * @description Name of the button of the menu; it starts with the section the button shows, so the
   *   button can be called by what is written on it.
   * @returns 'Služby – Otevřít menu', or only the action when no section is shown.
   */
  protected get buttonLabel(): string {
    const action = this.menuOpen() ? this.t?.menu_close : this.t?.menu_open;

    return this.currentLabel ? `${this.currentLabel} – ${action}` : action;
  }

  /**
   * @description Phone as written in the header: a Czech number without the code of the country, so it fits
   *   beside the menu on a smaller screen too. The link and the contact section keep the whole number.
   * @returns '600 000 000' for '+420600000000'; a number of another shape as it is in the company profile.
   */
  protected get phoneText(): string {
    const phone: string = this.settings.contact_phone;
    const parts = /^(?:\+|00)420(\d{3})(\d{3})(\d{3})$/.exec(phone.replace(/\s/g, ''));

    return parts ? parts.slice(1).join(' ') : phone;
  }

  /** @description Opens / closes the menu of a narrow screen. */
  toggleMenu(): void {
    this.menuOpen.update(open => !open);
  }

  /** @description Closes the menu (a link was chosen, the page beside the menu touched). */
  closeMenu(): void {
    this.menuOpen.set(false);
  }

  /** @description Escape closes the open menu and returns the focus to its button. */
  protected onEscape(): void {
    if (!this.menuOpen()) return;
    this.closeMenu();
    this.menuButton()?.nativeElement.focus();
  }

  /** @description Puts the marker under the marked link (its place in the layout, without transforms). */
  private placeMarker(): void {
    const link = this.menuList().nativeElement.querySelector<HTMLElement>('.menu-link--active');
    const item = link?.parentElement;
    const marker = item ? { left: item.offsetLeft, width: item.offsetWidth } : null;
    const now = this.marker();
    if (marker?.left !== now?.left || marker?.width !== now?.width) this.marker.set(marker);
  }
}
