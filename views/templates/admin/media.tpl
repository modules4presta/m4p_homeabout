{**
 * m4p_homeabout
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{foreach $m4p_ha_media.uploads as $upload}
  {assign var=uid value="`$m4p_page.id`-`$upload.name`"}
  <div class="m4p-field m4p-field--wide m4p-ha-media" data-m4p-field>
    <span class="m4p-label" id="{$uid|escape:'html':'UTF-8'}-label">{$upload.label|escape:'html':'UTF-8'}</span>
    <div class="m4p-upload{if !$upload.current} m4p-upload--empty{/if}">
      <div class="m4p-upload__thumb m4p-ha-media__thumb">{if $upload.thumb && $upload.current}<img src="{$upload.thumb|escape:'html':'UTF-8'}" alt="" loading="lazy">{else}<svg class="m4p-icon m4p-icon--lg" aria-hidden="true" focusable="false"><use href="#m4pi-{$upload.icon|escape:'html':'UTF-8'}"/></svg>{/if}</div>
      <div class="m4p-upload__meta">
        <span class="m4p-upload__name">{if $upload.current}{$upload.current|escape:'html':'UTF-8'}{else}{$upload.empty|escape:'html':'UTF-8'}{/if}</span>
        <span class="m4p-upload__info"></span>
      </div>
      <div class="m4p-upload__actions">
        <label class="m4p-btn m4p-btn--sm"><svg class="m4p-icon" aria-hidden="true" focusable="false"><use href="#m4pi-upload"/></svg> {if $upload.current}{$m4p_ha_media.i18n.change|escape:'html':'UTF-8'}{else}{$m4p_ha_media.i18n.choose|escape:'html':'UTF-8'}{/if}<input class="m4p-sr" type="file" name="{$upload.name|escape:'html':'UTF-8'}" accept="{$upload.accept|escape:'html':'UTF-8'}" aria-labelledby="{$uid|escape:'html':'UTF-8'}-label" aria-describedby="{$uid|escape:'html':'UTF-8'}-help"></label>
      </div>
    </div>
    <p class="m4p-help" id="{$uid|escape:'html':'UTF-8'}-help">{$upload.help|escape:'html':'UTF-8'}</p>
  </div>
  {if $upload.remove}
    {include file="`$m4p_ha_media.kit_dir`/field.tpl" field=$upload.remove page=$m4p_page layout='fields'}
  {/if}
{/foreach}
