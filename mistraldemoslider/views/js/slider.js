/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * mistral-demo-slider — carrousel sans dépendance, sans défilement automatique.
 * Amélioration progressive : sans ce JS, toutes les slides restent visibles
 * et les contrôles (rendus avec `hidden`) ne sont jamais activés.
 * Toutes les slides restent dans le flux : le déplacement se fait uniquement
 * par translateX sur la piste (poser `hidden` en parallèle casserait le
 * calcul de largeur et n'afficherait qu'une slide sur deux).
 */
(function () {
    'use strict';

    function init(root) {
        var slides = Array.prototype.slice.call(root.querySelectorAll('.mistraldemoslider__slide'));
        if (slides.length === 0) {
            return;
        }
        root.classList.add('mistraldemoslider--js');

        var track = root.querySelector('.mistraldemoslider__track');
        var prev = root.querySelector('[data-action="prev"]');
        var next = root.querySelector('[data-action="next"]');
        var dots = Array.prototype.slice.call(root.querySelectorAll('.mistraldemoslider__dot'));
        var status = root.querySelector('.mistraldemoslider__status');
        var index = 0;

        // Toutes les slides restent dans le flux (flex) : c'est translateX qui
        // les déplace. Poser `hidden` en parallèle retirerait les slides du
        // flux et le décalage de 100 % sortirait la slide active du viewport.
        function setSlideState(slide, active) {
            if (active) {
                slide.removeAttribute('aria-hidden');
                slide.removeAttribute('inert');
                slide.querySelectorAll('a, button').forEach(function (el) {
                    el.removeAttribute('tabindex');
                });
            } else {
                // Retirée de l'arbre d'accessibilité et de l'ordre de tabulation.
                slide.setAttribute('aria-hidden', 'true');
                if ('inert' in slide) {
                    slide.setAttribute('inert', '');
                }
                slide.querySelectorAll('a, button').forEach(function (el) {
                    el.setAttribute('tabindex', '-1');
                });
            }
        }

        function render() {
            slides.forEach(function (slide, i) {
                setSlideState(slide, i === index);
            });
            if (track) {
                track.style.transform = 'translateX(-' + index * 100 + '%)';
            }
            dots.forEach(function (dot, i) {
                if (i === index) {
                    dot.setAttribute('aria-current', 'true');
                } else {
                    dot.removeAttribute('aria-current');
                }
            });
            if (status) {
                var pattern = status.getAttribute('data-pattern') || '%s / %s';
                // Annonce de position (aria-live="polite") lors d'un changement manuel.
                status.textContent = pattern
                    .replace('%s', String(index + 1))
                    .replace('%s', String(slides.length));
            }
        }

        function go(delta) {
            index = (index + delta + slides.length) % slides.length;
            render();
        }

        function goTo(i) {
            if (i >= 0 && i < slides.length) {
                index = i;
                render();
            }
        }

        if (slides.length > 1 && prev && next) {
            prev.removeAttribute('hidden');
            next.removeAttribute('hidden');
            dots.forEach(function (dot, i) {
                dot.removeAttribute('hidden');
                dot.addEventListener('click', function () { goTo(i); });
            });
            if (status) {
                status.removeAttribute('hidden');
            }
            prev.addEventListener('click', function () { go(-1); });
            next.addEventListener('click', function () { go(1); });
            root.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    go(-1);
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    go(1);
                }
            });
        }

        render();
    }

    function boot() {
        Array.prototype.forEach.call(
            document.querySelectorAll('.mistraldemoslider'),
            init
        );
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
