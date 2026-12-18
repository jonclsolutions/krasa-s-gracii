/**
 * @file contact-bar.component.ts
 * @path src/app/apps/web/public/components/contact-bar/contact-bar.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Bar at the bottom of a phone with two buttons - call and write - so the contact is at hand in
 *   every section of the home page. It comes after the introduction (which has its own buttons) and goes
 *   away in the contact section.
 * @usage `<app-contact-bar>` at the end of WebLayoutComponent.
 * @dependencies
 * - BasePublicComponent (translations `contact`, the phone and the e-mail of the company profile).
 * - HomeSectionsService: the section being read.
 * @note Only up to 820 px. A contact the profile does not have has no button; without both there is no bar.
 */

import { ChangeDetectionStrategy, Component, computed, inject } from '@angular/core';

import { BasePublicComponent } from '../../../../../public/base-public.component';
import { CONTACT_SECTION } from '../../home/home-sections';
import { HomeSectionsService } from '../../home/home-sections.service';

@Component({
  selector: 'app-contact-bar',
  standalone: true,
  templateUrl: './contact-bar.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', './contact-bar.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ContactBarComponent extends BasePublicComponent {
  protected readonly translationKey = 'contact';
  protected override readonly loadSiteSettings = true;

  private readonly sections = inject(HomeSectionsService);
  /** The visitor reads a section between the introduction and the contact. */
  protected readonly shown = computed(() => this.sections.pastIntro() && this.sections.active() !== CONTACT_SECTION);
}
