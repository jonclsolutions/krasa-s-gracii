/**
 * @file home.component.ts
 * @path src/app/apps/web/public/home/home.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description The one page of the website: introduction, the brand and its values, services, about me,
 *   FAQ and contact. Every section has an anchor the menu leads to (home-sections.ts); the page tells
 *   the menu which one is being read.
 * @dependencies
 * - BasePublicComponent (translations `home`), HomeSectionsService.
 * - MediaSlotDirective: the two photos changed in the admin (Texty webu → Média).
 * - FaqSectionComponent, ContactSectionComponent.
 * @note All texts come from the translations (Texty webu); the questions from the database, the
 *   contact details from the company profile.
 */

import { ChangeDetectionStrategy, Component, DOCUMENT, ElementRef, effect, inject, viewChildren } from '@angular/core';
import { RouterLink } from '@angular/router';

import { BasePublicComponent } from '../../../../public/base-public.component';
import { MediaSlotDirective } from '../../../../public/media/media-slot.directive';
import { INTRO_SECTION } from './home-sections';
import { HomeSectionsService } from './home-sections.service';
import { FaqSectionComponent } from './faq/faq-section.component';
import { ContactSectionComponent } from './contact/contact-section.component';

/** Keys of the texts `home.brand.values` and `home.services.items` in their order. */
const VALUE_KEYS = ['care', 'experience', 'femininity', 'grace'] as const;
const SERVICE_KEYS = ['skin_care', 'make_up', 'products'] as const;

/** The band in the middle of the screen a section must cross to be the one being read. */
const READING_BAND = '-45% 0px -50% 0px';

@Component({
  selector: 'app-home',
  standalone: true,
  imports: [RouterLink, MediaSlotDirective, FaqSectionComponent, ContactSectionComponent],
  templateUrl: './home.component.html',
  styleUrls: ['../shared-styles/theme.css', '../../../../shared/styles/base.css', '../shared-styles/section.css', './home.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class HomeComponent extends BasePublicComponent {
  protected readonly translationKey = 'home';

  protected readonly sections = inject(HomeSectionsService);
  protected readonly introId = INTRO_SECTION;
  protected readonly valueKeys = VALUE_KEYS;
  protected readonly serviceKeys = SERVICE_KEYS;
  /** Default of both photos until the admin uploads one. */
  protected readonly photoPlaceholder = 'assets/images/home/photo-placeholder.svg';

  private readonly document = inject(DOCUMENT);
  /** Rendered sections (the FAQ appears with its data). */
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

  /** @description The menu marks no section outside the home page. */
  protected override onDestroy(): void {
    this.sections.active.set(null);
  }

  /**
   * @description Remembers the section that has entered the reading band.
   * @param entries Changes reported by the observer.
   */
  protected follow(entries: Pick<IntersectionObserverEntry, 'isIntersecting' | 'target'>[]): void {
    const entered = entries.find(entry => entry.isIntersecting);
    if (entered) this.sections.active.set(entered.target.id);
  }
}
