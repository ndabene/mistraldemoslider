/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * mistral-demo-slider — carrousel sans dépendance, sans défilement automatique.
 * Amélioration progressive : sans ce JS, toutes les slides restent visibles
 * et les contrôles (rendus avec `hidden`) ne sont jamais activés.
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
        var status = root.querySelector('.mistraldemoslider__status');
        var index = 0;

        function render() {
            slides.forEach(function (slide, i) {
                if (i === index) {
                    slide.removeAttribute('hidden');
                    slide.removeAttribute('aria-hidden');
                } else {
                    // Retirée de l'ordre de tabulation et de l'arbre d'accessibilité.
                    slide.setAttribute('hidden', '');
                    slide.setAttribute('aria-hidden', 'true');
                }
            });
            if (track) {
                track.style.transform = 'translateX(-' + index * 100 + '%)';
            }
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

        if (slides.length > 1 && prev && next) {
            prev.removeAttribute('hidden');
            next.removeAttribute('hidden');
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
