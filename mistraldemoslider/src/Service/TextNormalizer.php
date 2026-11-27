<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Service;

use PrestaShop\Module\Mistraldemoslider\Exception\InvalidFieldException;

/**
 * Normalisation et limites des champs texte, côté serveur.
 * Les espaces extérieurs sont supprimés (trim) avant application des limites.
 */
final class TextNormalizer
{
    public const MAX_TITLE = 160;
    public const MAX_ALT = 250;

    public static function normalize(?string $value): string
    {
        return trim((string) $value);
    }

    /**
     * @throws InvalidFieldException si la limite est dépassée
     */
    public static function title(?string $value): string
    {
        $value = self::normalize($value);
        if (mb_strlen($value) > self::MAX_TITLE) {
            throw new InvalidFieldException('title_too_long');
        }

        return $value;
    }

    /**
     * @throws InvalidFieldException si la limite est dépassée
     */
    public static function alt(?string $value): string
    {
        $value = self::normalize($value);
        if (mb_strlen($value) > self::MAX_ALT) {
            throw new InvalidFieldException('alt_too_long');
        }

        return $value;
    }
}
