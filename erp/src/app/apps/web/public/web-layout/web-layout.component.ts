/**
 * @file web-layout.component.ts
 * @path src/app/apps/web/public/web-layout/web-layout.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2025
 * @description Layout container for all public-facing web pages, providing a consistent structure with shared header and footer components.
 * @dependencies
 * - PublicHeaderComponent: Displays top-level navigation.
 * - PublicFooterComponent: Displays site-wide legal and contact information.
 * - SeoService: meta description, canonical, og:* and JSON-LD from the site settings.
 * @note No cookie bar and no measuring of the visits: the website sets no cookie that needs a
 *   consent (config/core_pages.php, switch `cookies`). Only in Czech - no offer of a language.
 */

import { Component, OnInit, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { PublicHeaderComponent } from '../components/public-header/public-header.component';
import { PublicFooterComponent } from '../components/public-footer/public-footer.component';
import { SeoService } from '../../../../shared/services/seo.service';

/**
 * @description Main layout wrapper for the web application's public pages.
 * @usage Used in app.routes.ts to define the structure for all children routes under the root path.
 * @note Implements logic to manage global scrolling state based on navigation menu visibility.
 */
@Component({
  selector: 'app-web-layout',
  standalone: true,
  imports: [
    RouterOutlet,
    PublicHeaderComponent,
    PublicFooterComponent,
  ],
  templateUrl: './web-layout.component.html',
})
export class WebLayoutComponent implements OnInit {

  private seoService = inject(SeoService);

  ngOnInit(): void {
    this.seoService.init();
  }
}
