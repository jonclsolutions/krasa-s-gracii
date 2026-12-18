/**
 * @file contact-bar.component.spec.ts
 * @path src/app/apps/web/public/components/contact-bar/contact-bar.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of ContactBarComponent: the buttons of the contacts the company profile has and
 *   the sections in which the bar is shown.
 * @dependencies createPublicPageContext (translations + site settings), HomeSectionsService.
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';

import { ContactBarComponent } from './contact-bar.component';
import { HomeSectionsService } from '../../home/home-sections.service';
import { createPublicPageContext } from '../../../../../../testing/public-test-helpers';

describe('ContactBarComponent', () => {
  let fixture: ComponentFixture<ContactBarComponent>;
  const el = () => fixture.nativeElement as HTMLElement;
  const buttons = () => Array.from(el().querySelectorAll('.btn')).map(a => [a.getAttribute('href'), a.textContent]);

  /** Creates the bar with the given company profile. */
  function create(settings: object): void {
    TestBed.resetTestingModule();
    const ctx = createPublicPageContext({ translations: { contact: { cta_call: 'Call', cta_write: 'Write', bar_label: 'Quick contact' } }, settings: { settings } });
    ctx.publicData.get.and.returnValue(of([]));
    TestBed.configureTestingModule({ imports: [ContactBarComponent], providers: ctx.providers });
    fixture = TestBed.createComponent(ContactBarComponent);
    fixture.detectChanges();
  }

  /**
   * @description Call and write by the company profile; a missing contact has no button, without both
   *   there is no bar.
   * @input phone + e-mail; only a phone; only an e-mail; nothing.
   * @output tel: + mailto: in a named navigation; tel:; mailto:; no navigation.
   */
  it('offers the contacts of the company profile', () => {
    create({ contact_phone: '+420 111 222', contact_email: 'a@b.cz' });
    expect(buttons()).toEqual([['tel:+420111222', 'Call'], ['mailto:a@b.cz', 'Write']]);
    expect(el().querySelector('nav')!.getAttribute('aria-label')).toBe('Quick contact');
    create({ contact_phone: '111' });
    expect(buttons()).toEqual([['tel:111', 'Call']]);
    create({ contact_email: 'a@b.cz' });
    expect(buttons()).toEqual([['mailto:a@b.cz', 'Write']]);
    create({});
    expect(el().querySelector('nav')).toBeNull();
  });

  /**
   * @description The bar is shown between the introduction and the contact.
   * @input no section (another page), the introduction, the services, the contact.
   * @output hidden, hidden, shown, hidden.
   */
  it('is shown only between the introduction and the contact', () => {
    create({ contact_phone: '111' });
    const sections = TestBed.inject(HomeSectionsService);
    expect([null, 'uvod', 'sluzby', 'kontakt'].map(id => {
      sections.active.set(id);
      fixture.detectChanges();
      return el().querySelector('nav')!.classList.contains('bar--shown');
    })).toEqual([false, false, true, false]);
  });
});
