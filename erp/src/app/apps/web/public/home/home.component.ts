/**
 * @file home.component.ts
 * @path src/app/apps/web/public/home/home.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The one page of the website: introduction, the brand and its values, services, the
 *   three steps, price list, about me, gallery, references, FAQ and contact. Every section has an anchor the menu leads to (home-sections.ts); the page tells
 *   the menu which one is being read and takes the background of that section.
 * @dependencies
 * - BasePublicComponent (translations `home`), HomeSectionsService.
 * - MediaSlotDirective: the two photos changed in the admin (Texty webu → Média).
 * - OpeningSceneDirective (the scroll scene of the first two sections), RevealDirective,
 *   RevealWordsDirective, ZipDirective (entrances), BeautyIconComponent, ServiceArtComponent (drawings).
 * - HourCourseComponent: course of the free hour on its card.
 * - StepsSectionComponent, PriceListSectionComponent, GallerySectionComponent, ReferencesSectionComponent, FaqSectionComponent, ContactSectionComponent.
 * @note All texts come from the translations (Texty webu); the questions, the prices, the photos and the references
 *   from the database, the contact details from the company profile.
 */

import { ChangeDetectionStrategy, Component, DOCUMENT, ElementRef, effect, inject, viewChildren } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BasePublicComponent } from '../../../../public/base-public.component';
import { MediaSlotDirective } from '../../../../public/media/media-slot.directive';
import { INTRO_SECTION } from './home-sections';
import { HomeSectionsService } from './home-sections.service';
import { FaqSectionComponent } from './faq/faq-section.component';
import { PriceListSectionComponent } from './price-list/price-list-section.component';
import { HourCourseComponent } from './hour-course/hour-course.component';
import { StepsSectionComponent } from './steps/steps-section.component';
import { GallerySectionComponent } from './gallery/gallery-section.component';
import { ReferencesSectionComponent } from './references/references-section.component';
import { ContactSectionComponent } from './contact/contact-section.component';
import { BeautyIconComponent, BeautyIconName } from './beauty-icon/beauty-icon.component';
import { ServiceArtComponent, ServiceArtKind } from './service-art/service-art.component';
import { OpeningSceneDirective } from './opening/opening-scene.directive';
import { RevealDirective } from '../reveal/reveal.directive';
import { RevealWordsDirective } from '../reveal/reveal-words.directive';
import { ZipDirective } from '../reveal/zip.directive';

/** Keys of the texts `home.brand.values` in their order, each with its icon. */
const VALUES: readonly { key: string; icon: BeautyIconName }[] = [
  { key: 'care', icon: 'drop' },
  { key: 'experience', icon: 'heart' },
  { key: 'femininity', icon: 'flower' },
  { key: 'grace', icon: 'feather' },
];
/** Keys of the texts `home.services.items` in their order. */
const SERVICE_KEYS: readonly ServiceArtKind[] = ['beauty_hour', 'skin_care', 'make_up', 'products'];

/** Tiles around the slogan: the icons of the values (they fly to them) and four tools of the trade. */
const TILES: readonly { icon: BeautyIconName; value?: string }[] = [
  ...VALUES.map(({ key, icon }) => ({ icon, value: key })),
  { icon: 'lipstick' }, { icon: 'brush' }, { icon: 'jar' }, { icon: 'perfume' },
];

/** On the root element while the links of the page scroll smoothly (src/styles.css). */
const SMOOTH_CLASS = 'smooth-sections';

/** The band in the middle of the screen a section must cross to be the one being read. */
const READING_BAND = '-45% 0px -50% 0px';

@Component({
  selector: 'app-home',
  standalone: true,
  imports: [
    RouterLink, MediaSlotDirective, OpeningSceneDirective, RevealDirective, RevealWordsDirective, ZipDirective,
    BeautyIconComponent, ServiceArtComponent, HourCourseComponent, StepsSectionComponent, PriceListSectionComponent, GallerySectionComponent,
    ReferencesSectionComponent, FaqSectionComponent, ContactSectionComponent,
  ],
  templateUrl: './home.component.html',
  styleUrls: ['../shared-styles/theme.css', '../../../../shared/styles/base.css', '../shared-styles/section.css', './home.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
  host: { '(document:pointerdown)': 'scrollSmoothly()', '(document:keydown)': 'scrollSmoothly()' },
})
export class HomeComponent extends BasePublicComponent {
  protected readonly translationKey = 'home';

  protected readonly sections = inject(HomeSectionsService);
  protected readonly introId = INTRO_SECTION;
  protected readonly values = VALUES;
  protected readonly tiles = TILES;
  protected readonly serviceKeys = SERVICE_KEYS;
  /** Default of both photos until the admin uploads one. */
  protected readonly photoPlaceholder = 'assets/images/home/photo-placeholder.svg';

  private readonly document = inject(DOCUMENT);
  /** Rendered sections (the price list, the gallery, the references and the FAQ appear with their data). */
  private readonly sectionElements = viewChildren<ElementRef<HTMLElement>>('section');

  constructor() {
    super();
    effect(onCleanup => {
      const elements = this.sectionElements();
      const Observer = this.document.defaultView?.IntersectionObserver;
      if (!Observer || elements.length === 0) return;
      const observer = new Observer(entries => this.follow(entries), { rootMargin: READING_BAND });
      elements.forEach(element => observer.observe(element.nativeElement));
      onCleanup(() => observer.disconnect());
    });
  }

  /** @description The menu marks no section outside the home page; other pages scroll at once. */
  protected override onDestroy(): void {
    this.sections.active.set(null);
    this.document.documentElement.classList.remove(SMOOTH_CLASS);
  }

  /**
   * @description From the first touch or key on, a link of the page glides to its section. Until then
   *   the page jumps: an address opened with an anchor starts at its section at once.
   */
  protected scrollSmoothly(): void {
    this.document.documentElement.classList.add(SMOOTH_CLASS);
  }

  /**
   * @description Remembers the section that has entered the reading band. Without one - a jump to the end
   *   of the page, where the footer is in the band - the last section is the one being read.
   * @param entries Changes reported by the observer.
   */
  protected follow(entries: Pick<IntersectionObserverEntry, 'isIntersecting' | 'target'>[]): void {
    const last = this.sectionElements().at(-1)!.nativeElement;
    const belowLast = last.getBoundingClientRect().bottom < last.ownerDocument.documentElement.clientHeight / 2;
    const read = entries.find(entry => entry.isIntersecting)?.target ?? (belowLast ? last : null);
    if (read) this.sections.active.set(read.id);
  }
}
