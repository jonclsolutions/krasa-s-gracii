/**
 * @file web-layout.component.spec.ts
 * @path src/app/apps/web/public/web-layout/web-layout.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of WebLayoutComponent: the parts of the layout around the page with the contact bar of a phone, no cookie
 *   bar and no measuring.
 * @dependencies
 * - createPublicPageContext; SeoService spy; header / footer rendered for real.
 */

import { TestBed } from '@angular/core/testing';
import { of } from 'rxjs';

import { WebLayoutComponent } from './web-layout.component';
import { SeoService } from '../../../../shared/services/seo.service';
import { createPublicPageContext } from '../../../../../testing/public-test-helpers';

describe('WebLayoutComponent', () => {
  /**
   * @description The layout starts the data for search engines and renders the header and the footer
   *   around the page; the website asks for no consent and loads no Google script.
   * @input detectChanges(); destroy.
   * @output SeoService.init once; header, main, footer and the contact bar; no cookie bar; nothing in the dataLayer; the
   *   class of the website on the root element only while it is shown.
   */
  it('renders the header and the footer without a cookie bar', () => {
    delete (window as any).dataLayer;
    const seo = jasmine.createSpyObj('SeoService', ['init']);
    const ctx = createPublicPageContext();
    ctx.publicData.get.and.callFake((endpoint: string) => of(endpoint === 'public/web/faq' ? [] : {}));
    TestBed.configureTestingModule({ imports: [WebLayoutComponent], providers: [...ctx.providers, { provide: SeoService, useValue: seo }] });
    const fixture = TestBed.createComponent(WebLayoutComponent);
    fixture.detectChanges();
    const el: HTMLElement = fixture.nativeElement;
    expect(seo.init).toHaveBeenCalledTimes(1);
    expect(Array.from(el.children).map(child => child.tagName)).toEqual(['APP-PUBLIC-HEADER', 'MAIN', 'APP-PUBLIC-FOOTER', 'APP-CONTACT-BAR']);
    expect((window as any).dataLayer).toBeUndefined();
    const root = document.documentElement.classList;
    expect(root).toContain('public-web');
    fixture.destroy();
    expect(root).not.toContain('public-web');
  });
});
