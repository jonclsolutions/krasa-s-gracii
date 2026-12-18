/**
 * @file web-layout.component.ts
 * @path src/app/apps/web/public/web-layout/web-layout.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2025
 * @description Layout container for all public-facing web pages, providing a consistent structure with shared header and footer components.
 *   While it is shown, the root element carries the class of the website (its scrollbar, src/styles.css).
 * @dependencies
 * - PublicHeaderComponent: Displays top-level navigation.
 * - PublicFooterComponent: Displays site-wide legal and contact information.
 * - ContactBarComponent: Call / write at the bottom of a phone.
 * - SeoService: meta description, canonical, og:* and JSON-LD from the site settings.
 * @note No cookie bar and no measuring of the visits: the website sets no cookie that needs a
 *   consent (config/core_pages.php, switch `cookies`). Only in Czech - no offer of a language.
 */

import { Component, DOCUMENT, OnDestroy, OnInit, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { PublicHeaderComponent } from '../components/public-header/public-header.component';
import { PublicFooterComponent } from '../components/public-footer/public-footer.component';
import { ContactBarComponent } from '../components/contact-bar/contact-bar.component';
import { SeoService } from '../../../../shared/services/seo.service';

/** On the root element while a page of the public website is shown (src/styles.css). */
const PUBLIC_WEB_CLASS = 'public-web';

/**
 * @description Main layout wrapper for the web application's public pages.
 * @usage Used in app.routes.ts to define the structure for all children routes under the root path.
 * @note The administration and the sign-in are outside of it and keep their own scrollbar.
 */
@Component({
  selector: 'app-web-layout',
  standalone: true,
  imports: [
    RouterOutlet,
    PublicHeaderComponent,
    PublicFooterComponent,
    ContactBarComponent,
  ],
  templateUrl: './web-layout.component.html',
})
export class WebLayoutComponent implements OnInit, OnDestroy {

  private seoService = inject(SeoService);
  private readonly rootClasses = inject(DOCUMENT).documentElement.classList;

  ngOnInit(): void {
    this.seoService.init();
    this.rootClasses.add(PUBLIC_WEB_CLASS);
  }

  ngOnDestroy(): void {
    this.rootClasses.remove(PUBLIC_WEB_CLASS);
  }
}
