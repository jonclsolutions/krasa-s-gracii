/**
 * @file home.component.spec.ts
 * @path src/app/apps/web/public/home/home.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of HomeComponent (the one page of the website), HomeSectionsService,
 *   FaqSectionComponent and ContactSectionComponent: sections and anchors in the order of the menu,
 *   the FAQ only with a question, the section being read, texts with their lines, contacts of the
 *   company profile without a form.
 * @dependencies
 * - createPublicPageContext (translations + site settings, public/web/faq answered by the
 *   PublicDataService stub).
 */

import { ComponentFixture, TestBed } from '@angular/core/testing';
import { of } from 'rxjs';

import { HomeComponent } from './home.component';
import { HomeSectionsService } from './home-sections.service';
import { HOME_SECTIONS, INTRO_SECTION } from './home-sections';
import { MISSING_TEXT } from '../web-content.service';
import { PublicPageContext, createPublicPageContext } from '../../../../../testing/public-test-helpers';

describe('HomeComponent', () => {
  let ctx: PublicPageContext;
  let fixture: ComponentFixture<HomeComponent>;
  const item = (title: string) => ({ title, text: `${title} text` });
  const translations = {
    home: {
      intro: { brand: 'Krása', heading: 'Slogan', lead: 'Lead', cta_contact: 'Write', cta_services: 'Offer', photo_alt: 'Portrait' },
      brand: { heading: 'Brand', text: 'About', values: { care: item('Care'), experience: item('Experience'), femininity: item('Femininity'), grace: item('Grace') } },
      services: { heading: 'Services', lead: 'Lead', items: { skin_care: item('Skin'), make_up: item('Make-up'), products: item('Products') } },
      about_me: { heading: 'Me', text: 'First\n\n<b>Second</b>', photo_alt: 'Me' },
    },
    faq: { heading: 'FAQ' },
    contact: { heading: 'Contact', text: 'Call', phone_label: 'Phone', email_label: 'E-mail', social_label: 'Social' },
  };
  const question = (id: number, q: string) => ({ id, question: { cz: q }, answer: { cz: `${q}\n<b>x</b>` } });
  const el = () => fixture.nativeElement as HTMLElement;
  const texts = (selector: string) => Array.from(el().querySelectorAll(selector)).map(node => node.textContent!.trim());

  /** Creates the page with the given FAQ and answer of the site settings. */
  function create(faq: unknown[] = [], settings: object = { settings: {} }): void {
    ctx = createPublicPageContext({ translations, settings });
    ctx.publicData.get.and.callFake((endpoint: string) => of(endpoint === 'public/web/faq' ? faq : {}));
    TestBed.configureTestingModule({ imports: [HomeComponent], providers: ctx.providers });
    fixture = TestBed.createComponent(HomeComponent);
    fixture.detectChanges();
  }

  /**
   * @description Every section of the menu is on the page in the same order, after the introduction,
   *   and is named by its heading; one h1.
   * @input FAQ with a question.
   * @output ids = INTRO_SECTION + HOME_SECTIONS; aria-labelledby leads to an existing heading.
   */
  it('has the sections of the menu in their order', () => {
    create([{ id: 1, name: { cz: 'A' }, items: [question(2, 'Q?')] }]);
    const sections = Array.from(el().querySelectorAll('section'));
    expect(sections.map(s => s.id)).toEqual([INTRO_SECTION, ...HOME_SECTIONS.map(s => s.id)]);
    expect(sections.map(s => el().querySelector(`#${s.getAttribute('aria-labelledby')}`)?.textContent)).toEqual(['Slogan', 'Brand', 'Services', 'Me', 'FAQ', 'Contact']);
    expect(el().querySelectorAll('h1').length).toBe(1);
  });

  /**
   * @description Introduction, values, services and about me from the translations; texts are plain
   *   text; both photos are media slots with a description.
   * @input default translations.
   * @output two actions to #kontakt / #sluzby; 4 values, 3 services; the HTML of a text shown as text.
   */
  it('renders the texts and the two photos', () => {
    create();
    expect(Array.from(el().querySelectorAll('.intro .btn')).map(a => [a.getAttribute('href'), a.textContent])).toEqual([['/#kontakt', 'Write'], ['/#sluzby', 'Offer']]);
    expect(texts('.value dt')).toEqual(['Care', 'Experience', 'Femininity', 'Grace']);
    expect(texts('.service h3')).toEqual(['Skin', 'Make-up', 'Products']);
    expect(texts('.service p')[0]).toBe('Skin text');
    expect(el().querySelector('.about-text')!.textContent).toBe('First\n\n<b>Second</b>');
    expect(Array.from(el().querySelectorAll('img')).map(i => [i.dataset['jswMedia'], i.alt])).toEqual([['web:home.intro', 'Portrait'], ['web:home.about_me', 'Me']]);
  });

  /**
   * @description Without a question there is no FAQ section, on the page nor in the menu.
   * @input FAQ empty; then a category without questions.
   * @output no #faq; the visible sections without it.
   */
  it('leaves out the empty FAQ', () => {
    create([{ id: 1, name: { cz: 'Empty' }, items: [] }]);
    expect(el().querySelector('#faq')).toBeNull();
    expect(TestBed.inject(HomeSectionsService).visible().map(s => s.id)).not.toContain('faq');
  });

  /**
   * @description Questions by category in native disclosures (closed first); an answer is plain text;
   *   the names of the categories are shown only when there are more of them.
   * @input one category; two categories, one name missing in the language.
   * @output no h3; summary + answer text; then the names, the missing one as the missing-text mark.
   */
  it('shows the questions by category', () => {
    create([{ id: 1, name: { cz: 'A' }, items: [question(2, 'Q1?'), question(3, 'Q2?')] }]);
    expect(texts('.faq-category')).toEqual([]);
    expect(texts('.faq-question')).toEqual(['Q1?', 'Q2?']);
    expect(Array.from(el().querySelectorAll('details')).some(d => d.open)).toBeFalse();
    expect(el().querySelector('.faq-answer')!.textContent).toBe('Q1?\n<b>x</b>');

    TestBed.resetTestingModule();
    create([{ id: 1, name: { cz: 'A' }, items: [question(2, 'Q1?')] }, { id: 4, name: { en: 'B' }, items: [question(5, 'Q3?')] }]);
    expect(texts('.faq-category')).toEqual(['A', MISSING_TEXT]);
  });

  /**
   * @description Contacts of the company profile: links to call, write and the social networks (in a
   *   new tab, without access to the page); no form.
   * @input phone, e-mail, two networks (one without an icon).
   * @output tel:, mailto:, the networks; one icon; no form.
   */
  it('offers the contacts of the company profile', () => {
    create([], { settings: { contact_phone: '+420 111 222', contact_email: 'a@b.cz' }, social_links: [{ id: 1, name: 'Instagram', url: 'https://i.example', icon_path: 'i.svg' }, { id: 2, name: 'Facebook', url: 'https://f.example' }] });
    expect(texts('.contact-label')).toEqual(['Phone', 'E-mail', 'Social']);
    expect(Array.from(el().querySelectorAll('.contact-link')).map(a => a.getAttribute('href'))).toEqual(['tel:+420111222', 'mailto:a@b.cz']);
    const social = Array.from(el().querySelectorAll<HTMLAnchorElement>('.contact-social'));
    expect(social.map(a => [a.getAttribute('href'), a.textContent!.trim(), a.target, a.rel, !!a.querySelector('img')])).toEqual([
      ['https://i.example', 'Instagram', '_blank', 'noopener', true], ['https://f.example', 'Facebook', '_blank', 'noopener', false],
    ]);
    expect(el().querySelector('form, input')).toBeNull();
  });

  /**
   * @description A contact the profile does not have is left out with its label.
   * @input empty company profile.
   * @output no label.
   */
  it('leaves out the missing contacts', () => {
    create();
    expect(texts('.contact-label')).toEqual([]);
  });

  /**
   * @description The section entering the middle of the screen is the one being read; leaving changes
   *   nothing; outside the page none is marked.
   * @input follow() with an entering, then a leaving section; destroy.
   * @output 'sluzby'; 'sluzby'; null.
   */
  it('follows the section being read', () => {
    create();
    const sections = TestBed.inject(HomeSectionsService);
    const target = el().querySelector('#sluzby')!;
    const follow = (isIntersecting: boolean, element: Element) => fixture.componentInstance['follow']([{ isIntersecting, target: element }]);
    follow(true, target);
    expect(sections.active()).toBe('sluzby');
    follow(false, el().querySelector('#o-mne')!);
    expect(sections.active()).toBe('sluzby');

    fixture.destroy();
    expect(sections.active()).toBeNull();
  });

  /**
   * @description Every rendered section is observed and the observer ends with the page.
   * @input IntersectionObserver spy; its callback with an entering section; destroy.
   * @output 5 observed sections (no FAQ); active set; disconnect called.
   */
  it('observes the sections while the page is shown', () => {
    const observe = jasmine.createSpy('observe');
    const disconnect = jasmine.createSpy('disconnect');
    let report!: (entries: object[]) => void;
    spyOn(window, 'IntersectionObserver').and.callFake(function (callback: typeof report) {
      report = callback;
      return { observe, disconnect };
    } as any);
    create();
    expect(observe.calls.allArgs().map(([element]) => element.id)).toEqual(['uvod', 'o-znacce', 'sluzby', 'o-mne', 'kontakt']);
    report([{ isIntersecting: true, target: el().querySelector('#o-mne') }]);
    expect(TestBed.inject(HomeSectionsService).active()).toBe('o-mne');
    fixture.destroy();
    expect(disconnect).toHaveBeenCalled();
  });
});
