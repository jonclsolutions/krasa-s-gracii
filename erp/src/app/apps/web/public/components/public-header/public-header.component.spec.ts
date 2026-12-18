/**
 * @file public-header.component.spec.ts
 * @path src/app/apps/web/public/components/public-header/public-header.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of PublicHeaderComponent: links to the sections of the home page (the FAQ
 *   only with a question), the marked section with its sliding marker, the smaller header after the introduction,
 *   the logo and the phone of the company profile and the menu of a narrow screen (button, choosing a link, Escape).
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
  const navigation = { brand_name: 'Krása', menu_open: 'Open', menu_close: 'Close', intro: 'Intro', brand: 'Brand', services: 'Services', about_me: 'Me', faq: 'FAQ', contact: 'Contact' };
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
   * @output 6 links with their anchors and texts; brand → '/', its logo from the storage.
   */
  it('links the sections of the home page', () => {
    create(FAQ, { logo_path: 'logo.svg' });
    expect(links().map(a => [a.getAttribute('href'), a.textContent])).toEqual([
      ['/#uvod', 'Intro'], ['/#o-znacce', 'Brand'], ['/#sluzby', 'Services'], ['/#o-mne', 'Me'], ['/#faq', 'FAQ'], ['/#kontakt', 'Contact'],
    ]);
    expect(el().querySelector('.brand')!.getAttribute('href')).toBe('/');
    expect(el().querySelector('.brand')!.textContent).toContain('Krása');
    expect(el().querySelector('.brand-logo')!.getAttribute('src')).toContain('logo.svg');
  });

  /**
   * @description Without a question the FAQ is not in the menu; without a logo only the name is shown.
   * @input Empty FAQ; a company profile without a logo.
   * @output 5 links, none to #faq; no image.
   */
  it('leaves out the empty FAQ and a missing logo', () => {
    create([]);
    expect(links().map(a => a.getAttribute('href'))).toEqual(['/#uvod', '/#o-znacce', '/#sluzby', '/#o-mne', '/#kontakt']);
    expect(el().querySelector('.brand-logo')).toBeNull();
  });

  /**
   * @description The section being read is marked for the eye and for a screen reader.
   * @input active = 'sluzby', its part 'jak-to-probiha', then null.
   * @output aria-current + the class on Services only, twice; then on none.
   */
  it('marks the section being read', () => {
    create([]);
    const sections = TestBed.inject(HomeSectionsService);
    const current = () => links().filter(a => a.getAttribute('aria-current') === 'true' && a.classList.contains('menu-link--active')).map(a => a.textContent);
    for (const id of ['sluzby', 'jak-to-probiha']) {
      sections.active.set(id);
      fixture.detectChanges();
      expect(current()).toEqual(['Services']);
    }

    sections.active.set(null);
    fixture.detectChanges();
    expect(current()).toEqual([]);
  });

  /**
   * @description The button opens and closes the menu and tells its state; a chosen link closes it.
   * @input click on the button twice; open + click on a link / the brand / the page beside the menu.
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

    for (const link of [links()[1], el().querySelector<HTMLElement>('.brand')!, el().querySelector<HTMLElement>('.backdrop')!]) {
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

  /**
   * @description The marker lies under the link of the section being read and follows it, also when
   *   only the width of the menu changes; outside the home page it is hidden.
   * @input header in the page; active 'sluzby', 'kontakt'; a resize reported by the observer; null.
   * @output left / width of the marker = the item; a new object only for a new place; no marker.
   */
  it('slides the marker under the section being read', () => {
    let resized!: () => void;
    const disconnect = jasmine.createSpy('disconnect');
    spyOn(window, 'ResizeObserver').and.callFake(function (callback: () => void) {
      resized = callback;
      return { observe: () => {}, disconnect };
    } as any);
    create([]);
    document.body.appendChild(fixture.nativeElement);
    const sections = TestBed.inject(HomeSectionsService);
    const marker = () => el().querySelector<HTMLElement>('.menu-marker')!;
    const read = (id: string | null) => { sections.active.set(id); fixture.detectChanges(); fixture.detectChanges(); };
    const expected = (index: number) => {
      const item = links()[index].parentElement!;
      return [`${item.offsetLeft}px`, `${item.offsetWidth}px`];
    };
    for (const [id, index] of [['sluzby', 2], ['kontakt', 4]] as const) {
      read(id);
      expect([marker().style.left, marker().style.width]).withContext(id).toEqual(expected(index));
      expect(marker().classList).toContain('menu-marker--shown');
    }
    const place = fixture.componentInstance['marker']();
    resized();
    expect(fixture.componentInstance['marker']()).toBe(place);
    links()[4].style.width = '500px';
    resized();
    expect(fixture.componentInstance['marker']()!.width).toBe(links()[4].parentElement!.offsetWidth);

    read(null);
    expect(marker().classList).not.toContain('menu-marker--shown');
    fixture.destroy();
    expect(disconnect).toHaveBeenCalled();
  });

  /**
   * @description The header is in its full size in the introduction and outside the home page, smaller
   *   in the other sections; the button of the menu shows and says the section being read.
   * @input active null, 'uvod', 'sluzby'.
   * @output compact only for 'sluzby'; the names of the button.
   */
  it('gets smaller after the introduction', () => {
    create([]);
    const state = (id: string | null) => {
      TestBed.inject(HomeSectionsService).active.set(id);
      fixture.detectChanges();
      return [!!el().querySelector('.header--compact'), button().textContent!.trim(), button().getAttribute('aria-label')];
    };
    expect(state(null)).toEqual([false, '', 'Open']);
    expect(state('uvod')).toEqual([false, 'Intro', 'Intro – Open']);
    expect(state('sluzby')).toEqual([true, 'Services', 'Services – Open']);
  });

  /**
   * @description The phone of the company profile is a link to call the whole number; a Czech one is written
   *   without the code of the country. Without a phone there is nothing.
   * @input Czech numbers written in three ways, a Slovak one, a number of another length; an empty profile.
   * @output tel: link with the code; '600 111 222' three times, the others as they are; no link.
   */
  it('offers the phone of the company profile', () => {
    const shown = ['+420 600 111 222', '+420600111222', '00420 600 111 222', '+421 900 111 222', '+420 111 222'].map(number => {
      TestBed.resetTestingModule();
      create([], { contact_phone: number });
      const phone = el().querySelector<HTMLAnchorElement>('.phone')!;
      return [phone.getAttribute('href'), phone.textContent!.trim()];
    });
    expect(shown).toEqual([
      ['tel:+420600111222', '600 111 222'], ['tel:+420600111222', '600 111 222'], ['tel:00420600111222', '600 111 222'],
      ['tel:+421900111222', '+421 900 111 222'], ['tel:+420111222', '+420 111 222'],
    ]);
    TestBed.resetTestingModule();
    create([]);
    expect(el().querySelector('.phone')).toBeNull();
  });

  /**
   * @description A section whose text the website does not have yet has no item - never an empty one;
   *   the button then offers only the action.
   * @input texts without `intro`; active 'uvod'.
   * @output the other 4 links, no marker; the name of the button without a section.
   */
  it('leaves out a section without a text', () => {
    create([]);
    ctx.setTranslations({ navigation: { ...navigation, intro: undefined } });
    TestBed.inject(HomeSectionsService).active.set('uvod');
    fixture.detectChanges();
    expect(links().map(a => a.textContent)).toEqual(['Brand', 'Services', 'Me', 'Contact']);
    expect(el().querySelector('.menu-marker--shown')).toBeNull();
    expect([button().textContent!.trim(), button().getAttribute('aria-label')]).toEqual(['', 'Open']);
  });
});
