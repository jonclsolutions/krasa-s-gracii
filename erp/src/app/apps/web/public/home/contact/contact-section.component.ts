/**
 * @file contact-section.component.ts
 * @path src/app/apps/web/public/home/contact/contact-section.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Contact section: an invitation with buttons to call and write, the phone, e-mail and social
 *   networks of the company profile and the place of the meeting. The website has no form - a visitor calls or writes, nothing about them is stored.
 * @usage `<app-contact-section />` inside the section `#kontakt` of the home page.
 * @dependencies BasePublicComponent (translations `contact`, company details, social links), ZipDirective.
 * @note The place is the text `contact.place_text`, without the exact address: the customer gets it once
 *   the meeting is agreed. The address of the company is only in the footer (required by law). A detail the profile does not have is left out with its label.
 */

import { ChangeDetectionStrategy, Component } from '@angular/core';
import { BasePublicComponent } from '../../../../../public/base-public.component';
import { ZipDirective } from '../../reveal/zip.directive';

@Component({
  selector: 'app-contact-section',
  standalone: true,
  imports: [ZipDirective],
  templateUrl: './contact-section.component.html',
  styleUrls: ['../../shared-styles/theme.css', '../../../../../shared/styles/base.css', '../../shared-styles/section.css', './contact-section.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ContactSectionComponent extends BasePublicComponent {
  protected readonly translationKey = 'contact';
  protected override readonly loadSiteSettings = true;
}
