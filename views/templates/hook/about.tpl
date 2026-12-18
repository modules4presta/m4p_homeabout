{**
 * m4p_homeabout
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{capture name='m4pAboutNumbers'}
  {foreach from=$m4pAbout.numbers item=number}
    <li><strong>{$number.value|escape:'html':'UTF-8'}</strong>{if $number.label}<span>{$number.label|escape:'html':'UTF-8'}</span>{/if}</li>
  {/foreach}
{/capture}
<section class="m4p-about" aria-labelledby="m4p-about-title">
  <div class="m4p-about__head">
    <h2 class="m4p-about__title" id="m4p-about-title">{$m4pAbout.title|escape:'html':'UTF-8'}</h2>
    {if $m4pAbout.lead}<p class="m4p-about__lead">{$m4pAbout.lead|escape:'html':'UTF-8'}</p>{/if}
  </div>

  {if $m4pAbout.image || $m4pAbout.has_video}
    <div class="m4p-about__media" data-m4p-about-media>
      {if $m4pAbout.image}
        {* The photo (the first film frame) stays underneath until the film plays. *}
        <picture class="m4p-about__picture">
          {foreach from=$m4pAbout.image.formats key=format item=urls}
            <source type="image/{$format|escape:'html':'UTF-8'}" media="(max-width: 719px)" srcset="{$urls[1]|escape:'html':'UTF-8'}">
            <source type="image/{$format|escape:'html':'UTF-8'}" srcset="{$urls[0]|escape:'html':'UTF-8'}">
          {/foreach}
          <source media="(max-width: 719px)" srcset="{$m4pAbout.image.src_m|escape:'html':'UTF-8'}">
          <img src="{$m4pAbout.image.src|escape:'html':'UTF-8'}" alt="" width="1920" height="1080" loading="lazy" decoding="async">
        </picture>
      {/if}
      {if $m4pAbout.has_video}
        <video class="m4p-about__video" muted playsinline loop preload="none" aria-hidden="true" data-src="{$m4pAbout.video|escape:'html':'UTF-8'}"{if $m4pAbout.video_mobile} data-src-mobile="{$m4pAbout.video_mobile|escape:'html':'UTF-8'}" data-mobile-media="(max-width: 719px)"{/if}></video>
      {/if}
      {if $m4pAbout.heading || $m4pAbout.numbers}
        <div class="m4p-about__over">
          <div class="m4p-about__over-inner">
            {if $m4pAbout.heading}<h3 class="m4p-about__heading">{$m4pAbout.heading|escape:'html':'UTF-8'}</h3>{/if}
            {if $m4pAbout.numbers}<ul class="m4p-about__numbers m4p-about__numbers--on m4p-about__numbers--cols-{$m4pAbout.numbers|count|intval}">{$smarty.capture.m4pAboutNumbers nofilter}</ul>{/if}
          </div>
        </div>
      {/if}
      {if $m4pAbout.has_video}
        {if $m4pAbout.film_title}
          {capture name='m4pAboutPlay'}{l s='Play the film: %title%' sprintf=['%title%' => $m4pAbout.film_title] d='Modules.M4phomeabout.Shop'}{/capture}
          {capture name='m4pAboutPause'}{l s='Pause the film: %title%' sprintf=['%title%' => $m4pAbout.film_title] d='Modules.M4phomeabout.Shop'}{/capture}
        {else}
          {capture name='m4pAboutPlay'}{l s='Play the film' d='Modules.M4phomeabout.Shop'}{/capture}
          {capture name='m4pAboutPause'}{l s='Pause the film' d='Modules.M4phomeabout.Shop'}{/capture}
        {/if}
        <button class="m4p-about__toggle" type="button" data-m4p-about-toggle aria-label="{$smarty.capture.m4pAboutPlay|escape:'html':'UTF-8'}"
          data-label-play="{$smarty.capture.m4pAboutPlay|escape:'html':'UTF-8'}" data-label-pause="{$smarty.capture.m4pAboutPause|escape:'html':'UTF-8'}">
          <svg class="m4p-about__icon-play" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.4-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z" fill="currentColor"/></svg>
          <svg class="m4p-about__icon-pause" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><rect x="7" y="5" width="3.5" height="14" rx="1" fill="currentColor"/><rect x="13.5" y="5" width="3.5" height="14" rx="1" fill="currentColor"/></svg>
        </button>
      {/if}
    </div>
  {/if}

  {if $m4pAbout.numbers}
    <ul class="m4p-about__numbers m4p-about__numbers--below m4p-about__numbers--cols-{$m4pAbout.numbers|count|intval}{if !$m4pAbout.image && !$m4pAbout.has_video} is-only{/if}">{$smarty.capture.m4pAboutNumbers nofilter}</ul>
  {/if}

  {if $m4pAbout.parts}
    <div class="m4p-about__fold" data-m4p-about-fold>
      <div class="m4p-about__body" id="m4p-about-body">
        {foreach from=$m4pAbout.parts item=part}
          <div class="m4p-about__part">
            <h3>{$part.title|escape:'html':'UTF-8'}</h3>
            {if $part.text}<p>{$part.text|escape:'html':'UTF-8'|nl2br nofilter}</p>{/if}
          </div>
        {/foreach}
      </div>
      <button class="m4p-about__more" type="button" aria-expanded="false" aria-controls="m4p-about-body"
        data-label-more="{l s='Read more' d='Modules.M4phomeabout.Shop'}" data-label-less="{l s='Show less' d='Modules.M4phomeabout.Shop'}">
        <span>{l s='Read more' d='Modules.M4phomeabout.Shop'}</span>
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
    </div>
  {/if}
</section>
