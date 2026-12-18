/**
 * @file edit-website.component.ts
 * @path src/app/apps/web/admin/edit-website/edit-website.component.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Texts of the website: translations of the `web` module, the browser page titles
 *   of the website pages (API web/page-titles) and the content of the website stored in the
 *   database - the FAQ, the price list, the gallery and the references (extra tabs, API web/faq,
 *   web/price-list, web/gallery, web/references) - and the Media tab: images / videos of
 *   the public pages (API media/web, MediaSlotsEditorComponent; saved at once).
 *
 * @dependencies
 * - BaseTranslationEditorComponent: language / translation editor logic and tabs.
 * - TranslationEditorViewComponent: the page; the panels of the extra tabs are its content.
 * - FaqEditorComponent, PriceListEditorComponent, GalleryEditorComponent, ReferencesEditorComponent,
 *   MediaSlotsEditorComponent: the extra tabs.
 * - FooterCopyrightOptionComponent: the copyright line of the website footer shown / hidden
 *   (web/settings/footer) above the texts.
 * @note Unsaved edits of any tab: leaving the page asks first (unsavedTextsGuard).
 * @note `?tab=faq` (…) opens a tab - the visual text editor points to the part of a content.
 */

import { Component, ChangeDetectionStrategy, ViewChild, inject } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import {
  BaseTranslationEditorComponent, TranslationEditorTab
} from '../../../../admin/components/translation-editor/base-translation-editor.component';
import { TranslationEditorViewComponent } from '../../../../admin/components/translation-editor/translation-editor-view.component';
import { FooterCopyrightOptionComponent } from '../../../../admin/components/footer-copyright-option/footer-copyright-option.component';
import { LeaveConfirmable } from '../../../../admin/components/translation-editor/unsaved-texts.guard';
import { FaqEditorComponent } from './content-editors/faq-editor/faq-editor.component';
import { PriceListEditorComponent } from './content-editors/price-list-editor/price-list-editor.component';
import { GalleryEditorComponent } from './content-editors/gallery-editor/gallery-editor.component';
import { ReferencesEditorComponent } from './content-editors/references-editor/references-editor.component';
import { MediaSlotsEditorComponent } from '../../../../admin/components/media-slots/media-slots-editor.component';

/**
 * @description Translation editor of the `web` module with the content tabs of the website.
 * @usage Route `/admin/web/edit-website`.
 */
@Component({
  selector: 'app-edit-website',
  standalone: true,
  imports: [TranslationEditorViewComponent, FaqEditorComponent, PriceListEditorComponent, GalleryEditorComponent, ReferencesEditorComponent, MediaSlotsEditorComponent, FooterCopyrightOptionComponent],
  templateUrl: './edit-website.component.html',
  styleUrls: ['../../../../admin/shared-styles/settings-page.css'],
  changeDetection: ChangeDetectionStrategy.OnPush,
})
export class EditWebsiteComponent extends BaseTranslationEditorComponent implements LeaveConfirmable {
  protected override translationSection: string = 'edit-website';

  protected override readonly MODULE = 'web';
  protected override readonly LANGUAGES_CACHE_KEY = 'edit-website:languages';
  protected override readonly TRANSLATIONS_CACHE_PREFIX = 'edit-website:translations:';
  protected override readonly UPDATE_PERMISSION = 'web-edit-website-update';

  /** FAQ of the website (orange number = records missing a text in an active language,
   *  WebNotificationSource), the price list, the gallery, the references and the media. */
  override readonly extraTabs: TranslationEditorTab[] = [
    { key: 'faq', labelKey: 'tab_faq', icon: 'help-circle', attentionKind: 'web_faq_missing' },
    { key: 'price_list', labelKey: 'tab_price_list', icon: 'tag' },
    { key: 'gallery', labelKey: 'tab_gallery', icon: 'layout' },
    { key: 'references', labelKey: 'tab_references', icon: 'message' },
    // images / videos of the public pages (AppManifest::mediaSlots() of the web) - saved at once
    { key: 'media', labelKey: 'tab_media', icon: 'image' },
  ];

  private readonly route = inject(ActivatedRoute);
  @ViewChild(TranslationEditorViewComponent) private view?: TranslationEditorViewComponent;

  /**
   * @description Leaving the page with unsaved edits of any tab asks first (unsavedTextsGuard -
   *   "Otevřít editor", the menu, Back).
   * @returns true = leave, false = stay.
   */
  confirmLeave(): boolean | Promise<boolean> {
    return this.view ? this.view.confirmLeave() : true;
  }

  /** @description Loads the page and opens the tab named in the address (`?tab=`, `&lang=`). */
  override ngOnInit(): void {
    super.ngOnInit();
    this.openTabOfUrl(this.route.snapshot.queryParamMap);
  }
}
