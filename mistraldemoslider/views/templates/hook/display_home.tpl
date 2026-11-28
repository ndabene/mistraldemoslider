{**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 *
 * Carrousel de la page d'accueil (hook displayHome), habillé pour s'intégrer
 * au thème par défaut (hummingbird) :
 * - le contenu est placé dans le .container du thème, comme ps_banner et les
 *   autres modules de la page d'accueil (la grille .page-content--home gère
 *   l'espacement vertical entre sections) ;
 * - flèches façon carrousel natif du thème : bande verticale de 15 % de large,
 *   pastille blanche à icône sombre, opacité 0.35 -> 1 au survol/focus ;
 * - indicateurs en barres discrètes sous la bannière, état actif en couleur
 *   primaire du thème ;
 * - pas de titre visible sous l'image (le texte est déjà dans le visuel) :
 *   le nom accessible du lien vient du alt de l'image, et l'annonce du
 *   changement de slide reste dans le statut aria-live, masqué visuellement.
 * Sans JavaScript : toutes les slides actives restent visibles et leurs
 * liens consultables ; les contrôles sont rendus avec l'attribut `hidden`
 * et ne sont activés que par le JS (aucun contrôle inopérant sans JS).
 *}
{if $mistraldemoslider_slides}
<section class="mistraldemoslider" aria-roledescription="carousel" aria-label="{$mistraldemoslider_labels.region|escape:'html':'UTF-8'}">
    <div class="container">
        <div class="mistraldemoslider__viewport">
            <ul class="mistraldemoslider__track" id="mistraldemoslider-track">
                {foreach from=$mistraldemoslider_slides item=slide name=slides}
                <li class="mistraldemoslider__slide" role="group" aria-roledescription="slide" aria-label="{$smarty.foreach.slides.iteration}/{$smarty.foreach.slides.total}">
                    {if $slide.url !== ''}<a class="mistraldemoslider__link" href="{$slide.url|escape:'html':'UTF-8'}">{/if}
                        <img class="mistraldemoslider__image" src="{$slide.media_url|escape:'html':'UTF-8'}" alt="{$slide.alt|escape:'html':'UTF-8'}" width="{$slide.width}" height="{$slide.height}" decoding="async">
                    {if $slide.url !== ''}</a>{/if}
                </li>
                {/foreach}
            </ul>
            {if $mistraldemoslider_slides|@count > 1}
            <button type="button" class="mistraldemoslider__arrow mistraldemoslider__arrow--prev" data-action="prev" aria-controls="mistraldemoslider-track" aria-label="{$mistraldemoslider_labels.prev|escape:'html':'UTF-8'}" hidden>
                <span class="mistraldemoslider__arrow-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </button>
            <button type="button" class="mistraldemoslider__arrow mistraldemoslider__arrow--next" data-action="next" aria-controls="mistraldemoslider-track" aria-label="{$mistraldemoslider_labels.next|escape:'html':'UTF-8'}" hidden>
                <span class="mistraldemoslider__arrow-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </button>
            {/if}
        </div>
        {if $mistraldemoslider_slides|@count > 1}
        <div class="mistraldemoslider__footer">
            <div class="mistraldemoslider__dots" role="group" aria-label="{$mistraldemoslider_labels.region|escape:'html':'UTF-8'}">
                {foreach from=$mistraldemoslider_slides item=slide name=dots}
                <button type="button" class="mistraldemoslider__dot" data-action="go" data-index="{$smarty.foreach.dots.index}" aria-label="{$mistraldemoslider_labels.goto|escape:'html':'UTF-8'|replace:'%s':$smarty.foreach.dots.iteration}" hidden></button>
                {/foreach}
            </div>
            <p class="mistraldemoslider__status mistraldemoslider__visually-hidden" data-pattern="{$mistraldemoslider_labels.status|escape:'html':'UTF-8'}" aria-live="polite" hidden></p>
        </div>
        {/if}
    </div>
</section>
{/if}
