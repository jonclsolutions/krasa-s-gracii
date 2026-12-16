/**
 * @file contact.component.ts
 * @path src/app/apps/web/public/contact/contact.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2025
 * @description Contact page of the website: a short text and the contact details of the company
 *   profile (e-mail, phone, address, social networks). The website has no form - a visitor writes
 *   or calls, nothing about them is stored.
 * @dependencies BasePublicComponent (texts, company details, social links), RevealDirective,
 *   RevealTextDirective
 */

import { ChangeDetectionStrategy, Component } from '@angular/core';
import { BasePublicComponent } from '../../../../public/base-public.component';
import { RevealDirective } from '../motion/reveal.directive';
import { RevealTextDirective } from '../motion/reveal-text.directive';

@Component({
  selector: 'app-contact',
  standalone: true,
  imports: [RevealDirective, RevealTextDirective],
  templateUrl: './contact.component.html',
  styleUrls: ['./contact.component.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class ContactComponent extends BasePublicComponent {
  protected readonly translationKey = 'contact';
  protected override readonly loadSiteSettings = true;
}
