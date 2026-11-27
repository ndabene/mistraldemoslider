{**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 *
 * Carrousel de la page d'accueil (hook displayHome).
 * Sans JavaScript : toutes les slides actives restent visibles et leurs
 * liens consultables ; les contrôles sont rendus avec l'attribut `hidden`
 * et ne sont activés que par le JS (aucun contrôle inopérant sans JS).
 *}
{if $mistraldemoslider_slides}
<section class="mistraldemoslider" aria-roledescription="carousel" aria-label="{$mistraldemoslider_labels.region|escape:'html':'UTF-8'}">
    <div class="mistraldemoslider__viewport">
        <ul class="mistraldemoslider__track" id="mistraldemoslider-track">
            {foreach from=$mistraldemoslider_slides item=slide name=slides}
            <li class="mistraldemoslider__slide" role="group" aria-roledescription="slide" aria-label="{$smarty.foreach.slides.iteration}/{$smarty.foreach.slides.total}">
                {if $slide.url !== ''}<a class="mistraldemoslider__link" href="{$slide.url|escape:'html':'UTF-8'}">{/if}
                    <img class="mistraldemoslider__image" src="{$slide.media_url|escape:'html':'UTF-8'}" alt="{$slide.alt|escape:'html':'UTF-8'}" width="{$slide.width}" height="{$slide.height}"{if !$smarty.foreach.slides.first} loading="lazy" decoding="async"{/if}>
                {if $slide.url !== ''}</a>{/if}
                {if $slide.title !== ''}<span class="mistraldemoslider__title">{$slide.title|escape:'html':'UTF-8'}</span>{/if}
            </li>
            {/foreach}
        </ul>
    </div>
    {if $mistraldemoslider_slides|@count > 1}
    <div class="mistraldemoslider__controls">
        <button type="button" class="mistraldemoslider__btn mistraldemoslider__btn--prev" data-action="prev" aria-controls="mistraldemoslider-track" hidden>{$mistraldemoslider_labels.prev|escape:'html':'UTF-8'}</button>
        <button type="button" class="mistraldemoslider__btn mistraldemoslider__btn--next" data-action="next" aria-controls="mistraldemoslider-track" hidden>{$mistraldemoslider_labels.next|escape:'html':'UTF-8'}</button>
        <p class="mistraldemoslider__status" data-pattern="{$mistraldemoslider_labels.status|escape:'html':'UTF-8'}" aria-live="polite" hidden></p>
    </div>
    {/if}
</section>
{/if}
