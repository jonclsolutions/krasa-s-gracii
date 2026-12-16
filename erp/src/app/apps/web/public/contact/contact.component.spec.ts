/**
 * @file contact.component.spec.ts
 * @path src/app/apps/web/public/contact/contact.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of ContactComponent (contact page): the contact details of the company
 *   profile, parts that are not filled in left out, no form.
 * @dependencies
 * - createPublicPageContext (translations, company details).
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ContactComponent } from './contact.component';
import { createPublicPageContext } from '../../../../../testing/public-test-helpers';

describe('ContactComponent', () => {
  let fixture: ComponentFixture<ContactComponent>;

  /** @description Renders the page with the company details. */
  function create(settings: Record<string, unknown>, socialLinks: unknown[] = []): HTMLElement {
    const contact = { side_label: 'KONTAKT', brand_headline: 'Ozvěte se', brand_sub: 'Těšíme se.' };
    const ctx = createPublicPageContext({ translations: { contact }, settings: { settings, social_links: socialLinks } });
    TestBed.configureTestingModule({ imports: [ContactComponent], providers: ctx.providers });
    fixture = TestBed.createComponent(ContactComponent);
    fixture.detectChanges();
    return fixture.nativeElement as HTMLElement;
  }

  /**
   * @description Every filled detail is a link the visitor can use.
   * @input E-mail, phone with spaces, address, one social network.
   * @output mailto: and tel: (without spaces) links, the address, the social link in a new tab;
   *   no form on the page.
   */
  it('shows the contact details of the company', () => {
    const el = create({ contact_email: 'a@b.cz', contact_phone: '+420 777 123 456', address: 'Praha 1' }, [{ id: 1, name: 'Instagram', url: 'https://instagram.com/x', icon_path: 'i.svg' }]);
    const links = Array.from(el.querySelectorAll('.info-link')) as HTMLAnchorElement[];
    expect(links.map(a => [a.getAttribute('href'), a.textContent!.trim()])).toEqual([['mailto:a@b.cz', 'a@b.cz'], ['tel:+420777123456', '+420 777 123 456']]);
    expect(el.querySelector('.info-address')!.textContent).toBe('Praha 1');
    const social = el.querySelector('.social-link') as HTMLAnchorElement;
    expect([social.getAttribute('href'), social.target, social.getAttribute('aria-label')]).toEqual(['https://instagram.com/x', '_blank', 'Instagram']);
    expect(el.querySelector('form, input, textarea')).toBeNull();
  });

  /**
   * @description Details that are not filled in are left out.
   * @input Only the e-mail, no social network.
   * @output One item of the list, no address, no row of social networks.
   */
  it('leaves out what is not filled in', () => {
    const el = create({ contact_email: 'a@b.cz' });
    expect(el.querySelectorAll('.info-item').length).toBe(1);
    expect(el.querySelector('.info-address, .social-row')).toBeNull();
  });
});
