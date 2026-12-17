/**
 * @file public-footer.component.ts
 * @path src/app/apps/web/public/components/public-footer/public-footer.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2025
 * @description Footer of the website: the brand with its tagline, the identification of the operator (name,
 *   ID, address, entry in the register - § 435 of the Czech Civil Code), copyright, the privacy policy
 *   and the sign-in.
 * @note The tagline is the company profile text (companyText): a missing one is 'Cannot load text', a
 *   switched-off one is left out. The entry in the register is a text of the website
 *   (`footer.register_text`).
 * @note The copyright line is a text of the website (`footer.copyright_text`, Texty webu), shown
 *   unless switched off on that page (`show_footer_copyright` of web/public/status).
 * @note The author of the website (JonclSolutions) is written in the template - nobody changes it in the
 *   admin.
 * @dependencies BasePublicComponent, companyText
 */

import { ChangeDetectionStrategy, Component } from '@angular/core';
import { RouterLink } from '@angular/router';
import { takeUntil } from 'rxjs';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { companyText } from '../../../../../shared/utils/company-text';

@Component({
  selector: 'app-public-footer',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './public-footer.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', './public-footer.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class PublicFooterComponent extends BasePublicComponent {
  protected readonly translationKey = 'footer';
  protected override readonly loadSiteSettings = true;

  /** The copyright line is shown (web/public/status; shown until the answer comes). */
  showCopyright = true;

  /** @description Reads whether the copyright line is switched on (Texty webu). */
  protected override onInit(): void {
    this.publicDataService.get<{ show_footer_copyright?: boolean }>('web/public/status')
      .pipe(takeUntil(this.destroy$))
      .subscribe({
        next: status => {
          this.showCopyright = status?.show_footer_copyright !== false;
          this.cdr.markForCheck();
        },
        error: () => {},
      });
  }

  /**
   * @description Copyright line of the website texts ('{year}' replaced); '' when switched off on the
   *   texts page (the line is left out).
   * @returns The copyright text or ''.
   */
  get copyrightText(): string {
    const text = this.showCopyright ? this.t?.copyright_text : '';

    return typeof text === 'string' ? text.replace('{year}', String(new Date().getFullYear())) : '';
  }

  /**
   * @description Brand tagline of the company profile; '' when switched off in the admin.
   * @returns The tagline, the missing-text mark or ''.
   */
  get brandTagline(): string {
    return companyText(this.settings?.brand_tagline_i18n, this.localizationService.getCurrentLanguage());
  }
}
