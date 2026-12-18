/**
 * @file home.component.spec.ts
 * @path src/app/apps/web/public/home/home.component.spec.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Unit tests of HomeComponent (the one page of the website), HomeSectionsService,
 *   StepsSectionComponent, PriceListSectionComponent, ReferencesSectionComponent, FaqSectionComponent and ContactSectionComponent: sections and anchors in the order of the menu,
 *   the FAQ only with a question and the price list only with an item, the section being read with its background, smooth scrolling after
 *   the first touch, texts with their lines, contacts of the company profile without a form.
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
      intro: { heading: 'Slogan', lead: 'Lead', cta_contact: 'Write', cta_offer: 'Free hour', photo_alt: 'Portrait' },
      brand: { heading: 'Brand', text: 'About', values: { care: item('Care'), experience: item('Experience'), femininity: item('Femininity'), grace: item('Grace') } },
      services: { heading: 'Services', lead: 'Lead', items: { beauty_hour: { ...item('Free hour'), cta: 'I want it', points: { place: item('Home'), demo: item('Demo'), try: item('Try'), purchase: item('Buy') } }, skin_care: item('Skin'), make_up: item('Make-up'), products: item('Products') } },
      steps: { heading: 'How', lead: 'Easy', items: { contact: item('Call'), meeting: item('Meet'), choice: item('Choose') } },
      about_me: { heading: 'Me', text: 'First\n\n<b>Second</b>', photo_alt: 'Me' },
    },
    price_list: { heading: 'Prices', lead: 'Choose', tip: 'Not sure?', tip_link: 'Come first', cta: 'Book' },
    gallery: { heading: 'Photos', lead: 'Work' },
    references: { heading: 'References', note: 'With consent', cta: 'Meet me' },
    faq: { heading: 'FAQ' },
    contact: { heading: 'Contact', text: 'Call', phone_label: 'Phone', email_label: 'E-mail', social_label: 'Social', cta_call: 'Call me', cta_write: 'Write me', place_label: 'Where', place_text: 'Praha' },
  };
  const question = (id: number, q: string) => ({ id, question: { cz: q }, answer: { cz: `${q}\n<b>x</b>` } });
  const el = () => fixture.nativeElement as HTMLElement;
  const texts = (selector: string) => Array.from(el().querySelectorAll(selector)).map(node => node.textContent!.trim());

  const PRICES = [
    { id: 1, name: 'Make-up', art: 'make_up', note: 'First\n<b>second</b>', items: [{ id: 2, name: 'Day', price: '1000' }, { id: 3, name: 'Evening', price: 'from 500' }] },
    { id: 4, name: '', art: null, note: null, items: [{ id: 5, name: 'Trial', price: '300' }] },
  ];

  const REFERENCES = [
    { id: 7, name: 'Jana', detail: 'Praha', text: 'Great\n<b>yes</b>', photo_url: '/api/photo' },
    { id: 8, name: 'Petra', detail: null, text: 'Thanks', photo_url: null },
  ];

  const GALLERY = [{ id: 9, caption: null, media: { type: 'image', path: 'a.webp', variants: [], poster_path: null, width: 8, height: 6 } }];

  /** Creates the page with the given FAQ, answer of the site settings, price list, references, gallery and its own
   *  texts of some sections. */
  function create(faq: unknown[] = [], settings: object = { settings: {} }, prices: unknown[] = [], references: unknown[] = [], gallery: unknown[] = [], own: object = {}): void {
    ctx = createPublicPageContext({ translations: { ...translations, ...own }, settings });
    ctx.publicData.get.and.callFake((endpoint: string) => of(({ 'public/web/faq': faq, 'public/web/price-list': prices, 'public/web/references': references, 'public/web/gallery': gallery } as Record<string, unknown>)[endpoint] ?? {}));
    TestBed.configureTestingModule({ imports: [HomeComponent], providers: ctx.providers });
    fixture = TestBed.createComponent(HomeComponent);
    fixture.detectChanges();
  }

  /**
   * @description Every section of the menu is on the page in the same order and is named by its heading;
   *   one h1.
   * @input FAQ with a question, a price list, references, a photo.
   * @output ids = HOME_SECTIONS, the first one INTRO_SECTION; aria-labelledby leads to an existing heading.
   */
  it('has the sections of the menu in their order', () => {
    create([{ id: 1, name: { cz: 'A' }, items: [question(2, 'Q?')] }], undefined, PRICES, REFERENCES, GALLERY);
    const sections = Array.from(el().querySelectorAll('section'));
    expect(sections.map(s => s.id)).toEqual(HOME_SECTIONS.map(s => s.id));
    expect(sections[0].id).toBe(INTRO_SECTION);
    expect(sections.map(s => el().querySelector(`#${s.getAttribute('aria-labelledby')}`)?.textContent)).toEqual(['Slogan', 'Brand', 'Services', 'How', 'Prices', 'Me', 'Photos', 'References', 'FAQ', 'Contact']);
    expect(el().querySelectorAll('h1').length).toBe(1);
  });

  /**
   * @description Introduction, values, services and about me from the translations; texts are plain
   *   text; both photos are media slots with a description.
   * @input default translations.
   * @output two actions - the offer to #sluzby, the contact to #kontakt; 4 values, 4 services with their
   *   drawings, the free hour with its four points and a button
   *   to the contact; a tile for every value and four more, hidden
   *   from screen readers; the HTML of a text shown as text.
   */
  it('renders the texts and the two photos', () => {
    create();
    expect(Array.from(el().querySelectorAll('.intro .btn')).map(a => [a.getAttribute('href'), a.textContent, a.classList.contains('btn--secondary')])).toEqual([
      ['/#sluzby', 'Free hour', false], ['/#kontakt', 'Write', true],
    ]);
    expect(Array.from(el().querySelectorAll('.service-action')).map(a => [a.getAttribute('href'), a.textContent, a.closest('.service')!.classList.contains('service--beauty_hour')])).toEqual([['/#kontakt', 'I want it', true]]);
    expect(texts('.value dt')).toEqual(['Care', 'Experience', 'Femininity', 'Grace']);
    expect(texts('.service h3')).toEqual(['Free hour', 'Skin', 'Make-up', 'Products']);
    expect(texts('.service--beauty_hour .point-title')).toEqual(['Home', 'Demo', 'Try', 'Buy']);
    expect(texts('.point-text')).toEqual(['Home text', 'Demo text', 'Try text', 'Buy text']);
    expect(texts('.service p')[0]).toBe('Free hour text');
    expect(Array.from(el().querySelectorAll('.service-art')).map(art => art.querySelectorAll('.part').length)).toEqual([5, 4, 13, 8]);
    const landings = Array.from(el().querySelectorAll<HTMLElement>('[data-landing]')).map(icon => icon.dataset['landing']!);
    const tiles = Array.from(el().querySelectorAll<HTMLElement>('[data-tile]')).map(tile => tile.dataset['tile']);
    expect(tiles.slice(0, 4)).toEqual(landings);
    expect(tiles.length).toBe(8);
    expect(el().querySelector('.tiles')!.getAttribute('aria-hidden')).toBe('true');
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
   * @description The price list: every service with its price in its group, the heading, the drawing and
   *   the note only when chosen or written (as plain text), a column for each of the two groups, the advice
   *   with a link to the free hour, the button to the contact. Without an item there is no section, on
   *   the page nor in the menu.
   * @input two groups, the second one without a heading, a drawing and a note; an empty list.
   * @output names + prices; one heading with its drawing and one note; 2 columns; the links #sluzby
   *   and #kontakt; then no #cenik.
   */
  it('shows the price list', () => {
    create([], undefined, PRICES);
    expect(texts('.price-name')).toEqual(['Day', 'Evening', 'Trial']);
    expect(texts('.price-value')).toEqual(['1\u00a0000\u00a0Kč', 'from 500', '300\u00a0Kč']);
    expect([texts('.price-group h3'), texts('.price-note')]).toEqual([['Make-up'], ['First\n<b>second</b>']]);
    expect(Array.from(el().querySelectorAll('.price-group')).map(group => [group.querySelectorAll('.price-head').length, group.querySelectorAll('app-price-art').length])).toEqual([[1, 1], [0, 0]]);
    expect([el().querySelectorAll('.price-column').length, el().querySelector('.prices--single')]).toEqual([2, null]);
    expect([texts('.price-tip'), el().querySelector('.price-tip a')!.getAttribute('href')]).toEqual([['Not sure? Come first'], '/#sluzby']);
    expect(Array.from(el().querySelectorAll('#cenik svg:not(app-price-art svg)')).every(svg => svg.getAttribute('aria-hidden') === 'true')).toBeTrue();
    const action = el().querySelector('.prices-action .btn')!;
    expect([action.getAttribute('href'), action.textContent]).toEqual(['/#kontakt', 'Book']);

    TestBed.resetTestingModule();
    create();
    expect(el().querySelector('#cenik')).toBeNull();
    expect(TestBed.inject(HomeSectionsService).visible().map(section => section.id)).not.toContain('cenik');
  });

  /**
   * @description A single group of the price list has a narrower sheet with one column; without one of its
   *   texts there is no advice.
   * @input one group with a drawing and no heading; the advice without its link.
   * @output the class of the single group, one column; the drawing without a heading; no advice.
   */
  it('shows a single group without the advice', () => {
    create([], undefined, [{ ...PRICES[1], art: 'perfume' }], [], [], { price_list: { heading: 'Prices', tip: 'Not sure?', tip_link: '' } });
    expect([el().querySelectorAll('.prices--single .price-column').length, el().querySelectorAll('.price-head').length]).toEqual([1, 1]);
    expect(el().querySelector('.price-head h3, .price-tip')).toBeNull();
  });

  /**
   * @description Without the text of the offer the introduction has the contact only, as the main button.
   * @input translations without `intro.cta_offer`.
   * @output one action to #kontakt, not a secondary one.
   */
  it('keeps the contact in the introduction without an offer', () => {
    create([], undefined, [], [], [], { home: { ...translations.home, intro: { heading: 'Slogan', cta_contact: 'Write' } } });
    expect(Array.from(el().querySelectorAll('.intro .btn')).map(a => [a.getAttribute('href'), a.classList.contains('btn--secondary')])).toEqual([['/#kontakt', false]]);
  });

  /**
   * @description The three steps in an ordered list: the texts in their order, two arrows with their tools; the
   *   drawings are hidden from screen readers. The steps have no item of the menu - the services are marked.
   * @input default translations; the steps being read.
   * @output 3 titles and texts; 2 arrows; everything but the texts hidden; marked 'sluzby', not in the menu.
   */
  it('shows the three steps', () => {
    create();
    expect(texts('ol.steps .step-title')).toEqual(['Call', 'Meet', 'Choose']);
    expect(texts('.step-text')).toEqual(['Call text', 'Meet text', 'Choose text']);
    expect(Array.from(el().querySelectorAll('.arrow, .step-mirror')).map(node => [node.className, node.getAttribute('aria-hidden')])).toEqual([
      ['step-mirror', 'true'], ['arrow', 'true'], ['step-mirror', 'true'], ['arrow', 'true'], ['step-mirror', 'true'],
    ]);
    const sections = TestBed.inject(HomeSectionsService);
    sections.active.set('jak-to-probiha');
    expect([sections.marked(), sections.tone()]).toEqual(['sluzby', 'cream']);
    expect(sections.menu().map(section => section.id)).toEqual(['uvod', 'o-znacce', 'sluzby', 'o-mne', 'kontakt']);
  });

  /**
   * @description The gallery and the references share one item of the menu; references without a gallery have
   *   their own.
   * @input references being read with a photo in the gallery; then without one.
   * @output no item 'reference', 'galerie' marked; then the item 'reference' marked.
   */
  it('has one item of the menu for the gallery and the references', () => {
    const menu = (gallery: unknown[]) => {
      TestBed.resetTestingModule();
      create([], undefined, [], REFERENCES, gallery);
      const sections = TestBed.inject(HomeSectionsService);
      sections.active.set('reference');
      return [sections.menu().map(section => section.id).filter(id => ['galerie', 'reference'].includes(id)), sections.marked()];
    };
    expect(menu(GALLERY)).toEqual([['galerie'], 'galerie']);
    expect(menu([])).toEqual([['reference'], 'reference']);
  });

  /**
   * @description The references: the text as plain text, the photo or the silhouette, the name and the detail
   *   only when written, the note where they come from. Without a reference there is no section, on the
   *   page nor in the menu.
   * @input two references, the second one without a detail and a photo; an empty list.
   * @output texts, names, one detail; an image and a silhouette; the note; the button to #kontakt; then no #reference.
   */
  it('shows the references', () => {
    create([], undefined, [], REFERENCES);
    expect(texts('.reference-text')).toEqual(['Great\n<b>yes</b>', 'Thanks']);
    expect([texts('.reference-name'), texts('.reference-detail')]).toEqual([['Jana', 'Petra'], ['Praha']]);
    expect(Array.from(el().querySelectorAll('.reference-photo')).map(photo => [photo.tagName, photo.getAttribute('src')])).toEqual([['IMG', '/api/photo'], ['svg', null]]);
    expect(texts('.references-note')).toEqual(['With consent']);
    const action = el().querySelector('.references-action .btn')!;
    expect([action.getAttribute('href'), action.textContent]).toEqual(['/#kontakt', 'Meet me']);

    TestBed.resetTestingModule();
    create();
    expect(el().querySelector('#reference')).toBeNull();
    expect(TestBed.inject(HomeSectionsService).visible().map(section => section.id)).not.toContain('reference');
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
   * @output tel:, mailto: - both also as buttons of the invitation; the place; the networks; one icon; no
   *   form.
   */
  it('offers the contacts of the company profile', () => {
    create([], { settings: { contact_phone: '+420 111 222', contact_email: 'a@b.cz' }, social_links: [{ id: 1, name: 'Instagram', url: 'https://i.example', icon_path: 'i.svg' }, { id: 2, name: 'Facebook', url: 'https://f.example' }] });
    expect(texts('.contact-label')).toEqual(['Phone', 'E-mail', 'Where', 'Social']);
    expect(texts('.contact-place')).toEqual(['Praha']);
    expect(Array.from(el().querySelectorAll('.contact-actions .btn')).map(a => [a.getAttribute('href'), a.textContent])).toEqual([['tel:+420111222', 'Call me'], ['mailto:a@b.cz', 'Write me']]);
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
   * @output only the place, no button.
   */
  it('leaves out the missing contacts', () => {
    create();
    expect(texts('.contact-label')).toEqual(['Where']);
    expect(el().querySelector('.contact-actions')).toBeNull();
  });

  /**
   * @description The section entering the middle of the screen is the one being read and gives the page
   *   its background; leaving changes nothing; outside the page none is marked.
   * @input nothing read yet; follow() with an entering, then a leaving section; destroy.
   * @output cream; 'sluzby' on the dark; 'sluzby'; null.
   */
  it('follows the section being read', () => {
    create();
    const sections = TestBed.inject(HomeSectionsService);
    const target = el().querySelector('#sluzby')!;
    const follow = (isIntersecting: boolean, element: Element) => fixture.componentInstance['follow']([{ isIntersecting, target: element }]);
    const tone = () => { fixture.detectChanges(); return el().querySelector<HTMLElement>('.page')!.dataset['tone']; };
    sections.active.set(null);
    expect(tone()).toBe('cream');
    follow(true, target);
    expect(sections.active()).toBe('sluzby');
    expect(tone()).toBe('dark');
    follow(false, el().querySelector('#o-mne')!);
    expect(sections.active()).toBe('sluzby');

    fixture.destroy();
    expect(sections.active()).toBeNull();
  });

  /**
   * @description After a jump to the end of the page (the key End) the footer is in the middle of the
   *   screen and no section enters it - the last one is marked, not the one left behind.
   * @input active 'uvod'; the introduction leaves with the contact above the middle of the screen.
   * @output 'kontakt'.
   */
  it('marks the last section at the end of the page', () => {
    create();
    const sections = TestBed.inject(HomeSectionsService);
    sections.active.set('uvod');
    spyOn(el().querySelector('#kontakt')!, 'getBoundingClientRect').and.returnValue({ bottom: 10 } as DOMRect);
    fixture.componentInstance['follow']([{ isIntersecting: false, target: el().querySelector('#uvod')! }]);
    expect(sections.active()).toBe('kontakt');
  });

  /**
   * @description Every rendered section is observed and the observer ends with the page.
   * @input IntersectionObserver spy (the one with the band in the middle of the screen - the entrances
   *   have their own); its callback with an entering section; destroy.
   * @output 6 observed sections (no FAQ); active set; disconnect called.
   */
  it('observes the sections while the page is shown', () => {
    const observe = jasmine.createSpy('observe');
    const disconnect = jasmine.createSpy('disconnect');
    let report!: (entries: object[]) => void;
    spyOn(window, 'IntersectionObserver').and.callFake(function (callback: typeof report, options: IntersectionObserverInit) {
      if (!options.rootMargin!.startsWith('-45%')) return { observe: () => {}, disconnect: () => {} };
      report = callback;
      return { observe, disconnect };
    } as any);
    create();
    expect(observe.calls.allArgs().map(([element]) => element.id)).toEqual(['uvod', 'o-znacce', 'sluzby', 'jak-to-probiha', 'o-mne', 'kontakt']);
    report([{ isIntersecting: true, target: el().querySelector('#o-mne') }]);
    expect(TestBed.inject(HomeSectionsService).active()).toBe('o-mne');
    fixture.destroy();
    expect(disconnect).toHaveBeenCalled();
  });

  /**
   * @description The page glides to a section only after the visitor has touched it or pressed a key
   *   (an opened address jumps); other pages do not.
   * @input new page; pointerdown; destroy; new page, keydown.
   * @output class smooth-sections on the root element: no, yes, no, yes.
   */
  it('scrolls smoothly after the first touch', () => {
    const smooth = () => document.documentElement.classList.contains('smooth-sections');
    create();
    expect(smooth()).toBeFalse();
    document.dispatchEvent(new Event('pointerdown'));
    expect(smooth()).toBeTrue();
    fixture.destroy();
    expect(smooth()).toBeFalse();

    TestBed.resetTestingModule();
    create();
    document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab' }));
    expect(smooth()).toBeTrue();
  });
});
