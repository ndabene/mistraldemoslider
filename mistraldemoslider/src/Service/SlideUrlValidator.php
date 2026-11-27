<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Service;

use PrestaShop\Module\Mistraldemoslider\Exception\InvalidUrlException;

/**
 * Validation stricte des URL de slides.
 *
 * Sont acceptées uniquement :
 *  - une URL vide (image sans lien) ;
 *  - un chemin relatif à la racine de la boutique commençant par un seul « / » ;
 *  - une URL absolue HTTPS avec un hôte valide et sans identifiants intégrés.
 *
 * Sont refusés : les antislashs, les caractères de contrôle, les espaces,
 * les URL sans schéma autorisé (http:, javascript:, data:…), les URL
 * protocol-relative (« // »), les hôtes avec identifiants, et toute URL
 * de plus de 2048 caractères (après suppression des espaces extérieurs).
 */
final class SlideUrlValidator
{
    public const MAX_LENGTH = 2048;

    /**
     * @return string|null URL normalisée, ou null si vide (pas de lien)
     *
     * @throws InvalidUrlException
     */
    public static function normalize(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (mb_strlen($url) > self::MAX_LENGTH) {
            throw new InvalidUrlException('url_too_long');
        }
        // Caractères de contrôle, espaces et antislashs : refusés partout.
        if (preg_match('/[\x00-\x20\x7F\\\\]/u', $url) === 1) {
            throw new InvalidUrlException('url_forbidden_chars');
        }

        if ($url[0] === '/') {
            // Chemin relatif à la racine : un seul « / » initial.
            if (str_starts_with($url, '//')) {
                throw new InvalidUrlException('url_protocol_relative');
            }

            return $url;
        }

        // Sinon : URL absolue, schéma https obligatoire.
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme']) || strtolower((string) $parts['scheme']) !== 'https') {
            throw new InvalidUrlException('url_scheme_not_allowed');
        }
        if (empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidUrlException('url_host_invalid');
        }
        $host = (string) $parts['host'];
        if (preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9.\-]*[a-zA-Z0-9])?$/', $host) !== 1) {
            throw new InvalidUrlException('url_host_invalid');
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidUrlException('url_invalid');
        }

        return $url;
    }
}
