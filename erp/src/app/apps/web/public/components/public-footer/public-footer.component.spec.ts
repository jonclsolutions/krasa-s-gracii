/**
 * @file public-footer.component.spec.ts
 * @path src/app/apps/web/public/components/public-footer/public-footer.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of PublicFooterComponent: identification of the operator (a missing detail is
 *   left out), the tagline of the company profile, the copyright with its switch, the privacy policy
 *   and the sign-in.
 * @dependencies
 * - createPublicPageContext (translations + site settings, web/public/status of the stub).
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of, throwError } from 'rxjs';

import { MISSING_TEXT } from '../../../../../shared/utils/missing-text';
import { PublicFooterComponent } from './public-footer.component';
import { PublicPageContext, createPublicPageContext } from '../../../../../../testing/public-test-helpers';

describe('PublicFooterComponent', () => {
  let ctx: PublicPageContext;
  let fixture: ComponentFixture<PublicFooterComponent>;
  const footer = { brand_name: 'Krása', ico_label: 'IČO', dic_label: 'DIČ', register_text: 'Zapsána', copyright_text: '© {year} Krása', privacy_policy: 'Ochrana', login: 'Přihlásit' };
  const el = () => fixture.nativeElement as HTMLElement;
  const text = (selector: string) => el().querySelector(selector)?.textContent?.trim() ?? null;

  /** Creates the footer with the given company profile. */
  function create(settings: object, status: unknown = of({})): void {
    ctx = createPublicPageContext({ translations: { footer }, settings: { settings, social_links: [] } });
    ctx.publicData.get.and.returnValue(status as any);
    TestBed.configureTestingModule({ imports: [PublicFooterComponent], providers: ctx.providers });
    fixture = TestBed.createComponent(PublicFooterComponent);
    fixture.detectChanges();
  }

  /**
   * @description A complete company profile: the brand with its tagline, every detail of the operator.
   * @input name, address, IČO, DIČ, logo, tagline.
   * @output logo; brand + tagline; the operator lines in their order; the links of the bottom bar.
   */
  it('identifies the operator of the website', () => {
    create({ company_name: 'Jana Nováková', address: 'Praha 1', ico: '123', dic: 'CZ123', logo_path: 'logo.svg', brand_tagline_i18n: { cz: 'Slogan' } });
    expect(el().querySelector('.footer-logo')!.getAttribute('src')).toContain('logo.svg');
    expect([text('.footer-brand-name'), text('.footer-tagline')]).toEqual(['Krása', 'Slogan']);
    expect(Array.from(el().querySelectorAll('.footer-operator span')).map(s => s.textContent)).toEqual(['Jana Nováková', 'Praha 1', 'IČO 123', 'DIČ CZ123', 'Zapsána']);
    expect(Array.from(el().querySelectorAll('.footer-link')).map(a => [a.getAttribute('href'), a.textContent])).toEqual([['/privacy-policy', 'Ochrana'], ['/auth/login', 'Přihlásit']]);
  });

  /**
   * @description A detail the profile does not have is left out with its label; a tagline without a
   *   text of the language is the missing-text mark.
   * @input only the name and a tagline in another language.
   * @output name + register line; no logo; MISSING_TEXT.
   */
  it('leaves out the details the profile does not have', () => {
    create({ company_name: 'Jana', brand_tagline_i18n: { en: 'Tag' } });
    expect(Array.from(el().querySelectorAll('.footer-operator span')).map(s => s.textContent)).toEqual(['Jana', 'Zapsána']);
    expect(el().querySelector('.footer-logo')).toBeNull();
    expect(text('.footer-tagline')).toBe(MISSING_TEXT);

    fixture.componentInstance.settings = { company_name: 'Jana' };
    expect(fixture.componentInstance.brandTagline).toBe('');
  });

  /**
   * @description The copyright has the current year; the switch of the texts page hides it; a failed
   *   status keeps it.
   * @input status without the switch; switched off; an error; no translations.
   * @output '© <year> Krása'; no line; the line; ''.
   */
  it('shows the copyright unless switched off', () => {
    const line = `© ${new Date().getFullYear()} Krása`;
    create({});
    expect(ctx.publicData.get).toHaveBeenCalledWith('web/public/status');
    expect(text('.footer-copy')).toBe(line);

    TestBed.resetTestingModule();
    create({}, of({ show_footer_copyright: false }));
    expect(el().querySelector('.footer-copy')).toBeNull();

    TestBed.resetTestingModule();
    create({}, throwError(() => new Error('down')));
    expect(text('.footer-copy')).toBe(line);
    fixture.componentInstance.t = null;
    expect(fixture.componentInstance.copyrightText).toBe('');
  });

  /**
   * @description The author of the website is always there, also when the copyright is switched off, and
   *   leads to its website in a new tab without access to this one.
   * @input the copyright switched off.
   * @output the line; the address, target and rel of the link.
   */
  it('names the author of the website', () => {
    create({}, of({ show_footer_copyright: false }));
    expect(text('.footer-author')).toBe('Created by JonclSolutions 2026');
    const link = el().querySelector<HTMLAnchorElement>('.footer-author-link')!;
    expect([link.textContent, link.getAttribute('href'), link.target, link.rel]).toEqual(['JonclSolutions', 'https://www.jonclsolutions.com', '_blank', 'noopener']);
  });
});
