/**
 * @file public-header.component.spec.ts
 * @path src/app/apps/web/public/components/public-header/public-header.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of PublicHeaderComponent: links to the sections of the home page (the FAQ
 *   only with a question), the marked section, the logo of the company profile and the menu of a
 *   narrow screen (button, choosing a link, Escape).
 * @dependencies
 * - createPublicPageContext (translations + site settings, public/web/faq answered by the
 *   PublicDataService stub).
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';

import { PublicHeaderComponent } from './public-header.component';
import { HomeSectionsService } from '../../home/home-sections.service';
import { PublicPageContext, createPublicPageContext } from '../../../../../../testing/public-test-helpers';

describe('PublicHeaderComponent', () => {
  let ctx: PublicPageContext;
  let fixture: ComponentFixture<PublicHeaderComponent>;
  const navigation = { brand_name: 'Krása', menu_open: 'Open', menu_close: 'Close', brand: 'Brand', services: 'Services', about_me: 'Me', faq: 'FAQ', contact: 'Contact' };
  const FAQ = [{ id: 1, name: { cz: 'A' }, items: [{ id: 2, question: { cz: 'Q' }, answer: { cz: 'A' } }] }];
  const el = () => fixture.nativeElement as HTMLElement;
  const links = () => Array.from(el().querySelectorAll<HTMLAnchorElement>('.menu-link'));
  const button = () => el().querySelector<HTMLButtonElement>('.menu-button')!;

  /** Creates the header with the given FAQ and company profile. */
  function create(faq: unknown[], settings: object = {}): void {
    ctx = createPublicPageContext({ translations: { navigation }, settings: { settings } });
    ctx.publicData.get.and.callFake((endpoint: string) => of(endpoint === 'public/web/faq' ? faq : {}));
    TestBed.configureTestingModule({ imports: [PublicHeaderComponent], providers: ctx.providers });
    fixture = TestBed.createComponent(PublicHeaderComponent);
    fixture.detectChanges();
  }

  /**
   * @description The menu leads to the sections of the home page in their order; the brand to its top.
   * @input FAQ with a question; a company profile with a logo.
   * @output 5 links with their anchors and texts; brand → '/', its logo from the storage.
   */
  it('links the sections of the home page', () => {
    create(FAQ, { logo_path: 'logo.svg' });
    expect(links().map(a => [a.getAttribute('href'), a.textContent])).toEqual([
      ['/#o-znacce', 'Brand'], ['/#sluzby', 'Services'], ['/#o-mne', 'Me'], ['/#faq', 'FAQ'], ['/#kontakt', 'Contact'],
    ]);
    expect(el().querySelector('.brand')!.getAttribute('href')).toBe('/');
    expect(el().querySelector('.brand')!.textContent).toContain('Krása');
    expect(el().querySelector('.brand-logo')!.getAttribute('src')).toContain('logo.svg');
  });

  /**
   * @description Without a question the FAQ is not in the menu; without a logo only the name is shown.
   * @input Empty FAQ; a company profile without a logo.
   * @output 4 links, none to #faq; no image.
   */
  it('leaves out the empty FAQ and a missing logo', () => {
    create([]);
    expect(links().map(a => a.getAttribute('href'))).toEqual(['/#o-znacce', '/#sluzby', '/#o-mne', '/#kontakt']);
    expect(el().querySelector('.brand-logo')).toBeNull();
  });

  /**
   * @description The section being read is marked for the eye and for a screen reader.
   * @input active = 'sluzby', then null.
   * @output aria-current + the class on Services only; then on none.
   */
  it('marks the section being read', () => {
    create([]);
    const sections = TestBed.inject(HomeSectionsService);
    const current = () => links().filter(a => a.getAttribute('aria-current') === 'true' && a.classList.contains('menu-link--active')).map(a => a.textContent);
    sections.active.set('sluzby');
    fixture.detectChanges();
    expect(current()).toEqual(['Services']);

    sections.active.set(null);
    fixture.detectChanges();
    expect(current()).toEqual([]);
  });

  /**
   * @description The button opens and closes the menu and tells its state; a chosen link closes it.
   * @input click on the button twice; open + click on a link; open + click on the brand.
   * @output aria-expanded and the name of the button follow; closed after each choice.
   */
  it('opens and closes the menu of a narrow screen', () => {
    create([]);
    const state = () => [button().getAttribute('aria-expanded'), button().getAttribute('aria-label'), !!el().querySelector('.menu--open')];
    expect(button().getAttribute('aria-controls')).toBe(el().querySelector('nav')!.id);
    expect(state()).toEqual(['false', 'Open', false]);
    button().click();
    fixture.detectChanges();
    expect(state()).toEqual(['true', 'Close', true]);
    button().click();
    fixture.detectChanges();
    expect(state()).toEqual(['false', 'Open', false]);

    for (const link of [links()[1], el().querySelector<HTMLAnchorElement>('.brand')!]) {
      button().click();
      link.click();
      fixture.detectChanges();
      expect(state()).toEqual(['false', 'Open', false]);
    }
  });

  /**
   * @description Escape closes the open menu and returns the focus to the button; with the menu
   *   closed it does nothing.
   * @input Escape with the menu closed; open + Escape.
   * @output focus unchanged; closed, the button focused.
   */
  it('closes the menu with Escape', () => {
    create([]);
    document.body.appendChild(fixture.nativeElement);
    const focus = spyOn(button(), 'focus');
    const escape = () => document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
    escape();
    expect(focus).not.toHaveBeenCalled();

    button().click();
    escape();
    fixture.detectChanges();
    expect(focus).toHaveBeenCalledTimes(1);
    expect(el().querySelector('.menu--open')).toBeNull();
  });
});
