<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Service;

use Doctrine\DBAL\Connection;
use PrestaShop\Module\Mistraldemoslider\Exception\SlideNotFoundException;

/**
 * Accès aux données des slides. Toutes les requêtes sont préparées, préfixées
 * et explicitement limitées à une boutique (id_shop).
 */
class SlideRepository
{
    public function __construct(
        private readonly Connection $connection,
        private readonly string $dbPrefix,
    ) {
    }

    public function installTables(): bool
    {
        $prefix = $this->dbPrefix;
        $statements = [
            'CREATE TABLE IF NOT EXISTS `' . $prefix . 'mistraldemoslider_slide` (
                `id_mistraldemoslider_slide` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT UNSIGNED NOT NULL,
                `position` INT UNSIGNED NOT NULL,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `image` VARCHAR(64) NOT NULL,
                `image_width` INT UNSIGNED NOT NULL,
                `image_height` INT UNSIGNED NOT NULL,
                `url` VARCHAR(2048) NOT NULL DEFAULT \'\',
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id_mistraldemoslider_slide`),
                UNIQUE KEY `shop_position` (`id_shop`, `position`),
                KEY `shop_active` (`id_shop`, `active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
            'CREATE TABLE IF NOT EXISTS `' . $prefix . 'mistraldemoslider_slide_lang` (
                `id_mistraldemoslider_slide` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `title` VARCHAR(160) NOT NULL DEFAULT \'\',
                `alt` VARCHAR(250) NOT NULL DEFAULT \'\',
                PRIMARY KEY (`id_mistraldemoslider_slide`, `id_lang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        ];

        foreach ($statements as $sql) {
            $this->connection->executeStatement($sql);
        }

        return true;
    }

    public function uninstallTables(): bool
    {
        $prefix = $this->dbPrefix;
        $this->connection->executeStatement('DROP TABLE IF EXISTS `' . $prefix . 'mistraldemoslider_slide_lang`');
        $this->connection->executeStatement('DROP TABLE IF EXISTS `' . $prefix . 'mistraldemoslider_slide`');

        return true;
    }

    /**
     * Slides actives d'une boutique, ordre déterministe (position, puis id).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveSlides(int $idShop): array
    {
        return $this->fetchSlides($idShop, true);
    }

    /**
     * Toutes les slides d'une boutique (back-office), ordre déterministe.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSlidesForShop(int $idShop): array
    {
        return $this->fetchSlides($idShop, null);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSlide(int $idSlide, int $idShop): ?array
    {
        $rows = $this->fetchSlides($idShop, null, $idSlide);

        return $rows[0] ?? null;
    }

    public function countSlidesForShop(int $idShop): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM `' . $this->dbPrefix . 'mistraldemoslider_slide` WHERE `id_shop` = ?',
            [$idShop]
        );
    }

    /**
     * Création atomique : quota de 10 slides par boutique (toutes confondues),
     * position = max + 1. Verrouillage des lignes de la boutique pour
     * sérialiser les actions simultanées ; la clé unique (id_shop, position)
     * garantit la cohérence, avec une tentative de repli en cas de conflit.
     *
     * @param array<int, array{title: string, alt: string}> $langs id_lang => champs
     *
     * @return int id de la slide créée
     */
    public function createSlide(int $idShop, string $image, int $width, int $height, string $url, bool $active, array $langs): int
    {
        $attempts = 0;
        while (true) {
            $attempts++;
            $this->connection->beginTransaction();
            try {
                $this->connection->executeStatement(
                    'SELECT `id_mistraldemoslider_slide` FROM `' . $this->dbPrefix . 'mistraldemoslider_slide` WHERE `id_shop` = ? ORDER BY `position` ASC FOR UPDATE',
                    [$idShop]
                );
                $count = $this->countSlidesForShop($idShop);
                if ($count >= 10) {
                    $this->connection->rollBack();
                    throw new \PrestaShop\Module\Mistraldemoslider\Exception\QuotaExceededException();
                }
                $max = $this->connection->fetchOne(
                    'SELECT MAX(`position`) FROM `' . $this->dbPrefix . 'mistraldemoslider_slide` WHERE `id_shop` = ?',
                    [$idShop]
                );
                $position = ((int) $max) + 1;
                $now = date('Y-m-d H:i:s');
                $this->connection->executeStatement(
                    'INSERT INTO `' . $this->dbPrefix . 'mistraldemoslider_slide`
                        (`id_shop`, `position`, `active`, `image`, `image_width`, `image_height`, `url`, `created_at`, `updated_at`)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$idShop, $position, $active ? 1 : 0, $image, $width, $height, $url, $now, $now]
                );
                $idSlide = (int) $this->connection->lastInsertId();
                $this->upsertLangs($idSlide, $langs);
                $this->connection->commit();

                return $idSlide;
            } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
                $this->connection->rollBack();
                if ($attempts >= 2) {
                    throw $e;
                }
            } catch (\Throwable $e) {
                $this->connection->rollBack();
                throw $e;
            }
        }
    }

    /**
     * Mise à jour d'une slide appartenant à la boutique donnée.
     *
     * @param array<string, string|null> $fields image (null = conserver), url, active
     * @param array<int, array{title: string, alt: string}> $langs
     */
    public function updateSlide(int $idSlide, int $idShop, ?string $image, ?int $width, ?int $height, string $url, ?bool $active, array $langs): void
    {
        $this->connection->beginTransaction();
        try {
            $existing = $this->getSlide($idSlide, $idShop);
            if ($existing === null) {
                throw new SlideNotFoundException($idSlide);
            }
            $this->connection->executeStatement(
                'UPDATE `' . $this->dbPrefix . 'mistraldemoslider_slide`
                 SET `image` = ?, `image_width` = ?, `image_height` = ?, `url` = ?, `active` = ?, `updated_at` = ?
                 WHERE `id_mistraldemoslider_slide` = ? AND `id_shop` = ?',
                [
                    $image ?? $existing['image'],
                    $width ?? (int) $existing['image_width'],
                    $height ?? (int) $existing['image_height'],
                    $url,
                    $active === null ? (int) $existing['active'] : ($active ? 1 : 0),
                    date('Y-m-d H:i:s'),
                    $idSlide,
                    $idShop,
                ]
            );
            $this->upsertLangs($idSlide, $langs);
            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    public function setActive(int $idSlide, int $idShop, bool $active): void
    {
        $affected = $this->connection->executeStatement(
            'UPDATE `' . $this->dbPrefix . 'mistraldemoslider_slide` SET `active` = ?, `updated_at` = ? WHERE `id_mistraldemoslider_slide` = ? AND `id_shop` = ?',
            [$active ? 1 : 0, date('Y-m-d H:i:s'), $idSlide, $idShop]
        );
        if ($affected === 0) {
            throw new SlideNotFoundException($idSlide);
        }
    }

    /**
     * Déplacement d'une slide d'une position vers le haut ou le bas,
     * par échange avec le voisin (ordre déterministe conservé).
     */
    public function moveSlide(int $idSlide, int $idShop, string $direction): void
    {
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new \InvalidArgumentException('Direction invalide');
        }

        $this->connection->beginTransaction();
        try {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT `id_mistraldemoslider_slide`, `position` FROM `' . $this->dbPrefix . 'mistraldemoslider_slide`
                 WHERE `id_shop` = ? ORDER BY `position` ASC, `id_mistraldemoslider_slide` ASC FOR UPDATE',
                [$idShop]
            );
            $index = null;
            foreach ($rows as $i => $row) {
                if ((int) $row['id_mistraldemoslider_slide'] === $idSlide) {
                    $index = $i;
                    break;
                }
            }
            if ($index === null) {
                throw new SlideNotFoundException($idSlide);
            }
            $neighborIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if (!isset($rows[$neighborIndex])) {
                $this->connection->rollBack();

                return; // déjà en bout de liste : aucun effet
            }
            $current = $rows[$index];
            $neighbor = $rows[$neighborIndex];
            $now = date('Y-m-d H:i:s');
            // Position temporaire hors plage pour respecter la clé unique
            // (id_shop, position) pendant l'échange, le tout sous verrou.
            $maxPosition = (int) end($rows)['position'];
            $tmpPosition = $maxPosition + 1000;
            $this->connection->executeStatement(
                'UPDATE `' . $this->dbPrefix . 'mistraldemoslider_slide` SET `position` = ?, `updated_at` = ? WHERE `id_mistraldemoslider_slide` = ? AND `id_shop` = ?',
                [$tmpPosition, $now, $idSlide, $idShop]
            );
            $this->connection->executeStatement(
                'UPDATE `' . $this->dbPrefix . 'mistraldemoslider_slide` SET `position` = ?, `updated_at` = ? WHERE `id_mistraldemoslider_slide` = ? AND `id_shop` = ?',
                [(int) $current['position'], $now, (int) $neighbor['id_mistraldemoslider_slide'], $idShop]
            );
            $this->connection->executeStatement(
                'UPDATE `' . $this->dbPrefix . 'mistraldemoslider_slide` SET `position` = ?, `updated_at` = ? WHERE `id_mistraldemoslider_slide` = ? AND `id_shop` = ?',
                [(int) $neighbor['position'], $now, $idSlide, $idShop]
            );
            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    public function deleteSlide(int $idSlide, int $idShop): ?array
    {
        $this->connection->beginTransaction();
        try {
            $slide = $this->getSlide($idSlide, $idShop);
            if ($slide === null) {
                $this->connection->rollBack();
                throw new SlideNotFoundException($idSlide);
            }
            $this->connection->executeStatement(
                'DELETE FROM `' . $this->dbPrefix . 'mistraldemoslider_slide_lang` WHERE `id_mistraldemoslider_slide` = ?',
                [$idSlide]
            );
            $this->connection->executeStatement(
                'DELETE FROM `' . $this->dbPrefix . 'mistraldemoslider_slide` WHERE `id_mistraldemoslider_slide` = ? AND `id_shop` = ?',
                [$idSlide, $idShop]
            );
            $this->connection->commit();

            return $slide;
        } catch (\Throwable $e) {
            $this->connection->rollBack();
            throw $e;
        }
    }

    /**
     * @param array<int, array{title: string, alt: string}> $langs
     */
    private function upsertLangs(int $idSlide, array $langs): void
    {
        foreach ($langs as $idLang => $fields) {
            $this->connection->executeStatement(
                'INSERT INTO `' . $this->dbPrefix . 'mistraldemoslider_slide_lang` (`id_mistraldemoslider_slide`, `id_lang`, `title`, `alt`)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `alt` = VALUES(`alt`)',
                [$idSlide, (int) $idLang, (string) $fields['title'], (string) $fields['alt']]
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchSlides(int $idShop, ?bool $activeOnly, ?int $idSlide = null): array
    {
        $sql = 'SELECT s.`id_mistraldemoslider_slide`, s.`id_shop`, s.`position`, s.`active`, s.`image`,
                       s.`image_width`, s.`image_height`, s.`url`, s.`created_at`, s.`updated_at`,
                       l.`id_lang`, l.`title`, l.`alt`
                FROM `' . $this->dbPrefix . 'mistraldemoslider_slide` s
                LEFT JOIN `' . $this->dbPrefix . 'mistraldemoslider_slide_lang` l
                    ON l.`id_mistraldemoslider_slide` = s.`id_mistraldemoslider_slide`
                WHERE s.`id_shop` = ?';
        $params = [$idShop];
        if ($activeOnly !== null) {
            $sql .= ' AND s.`active` = ?';
            $params[] = $activeOnly ? 1 : 0;
        }
        if ($idSlide !== null) {
            $sql .= ' AND s.`id_mistraldemoslider_slide` = ?';
            $params[] = $idSlide;
        }
        $sql .= ' ORDER BY s.`position` ASC, s.`id_mistraldemoslider_slide` ASC, l.`id_lang` ASC';

        $rows = $this->connection->fetchAllAssociative($sql, $params);
        $slides = [];
        foreach ($rows as $row) {
            $id = (int) $row['id_mistraldemoslider_slide'];
            if (!isset($slides[$id])) {
                $slides[$id] = [
                    'id_mistraldemoslider_slide' => $id,
                    'id_shop' => (int) $row['id_shop'],
                    'position' => (int) $row['position'],
                    'active' => (bool) $row['active'],
                    'image' => (string) $row['image'],
                    'image_width' => (int) $row['image_width'],
                    'image_height' => (int) $row['image_height'],
                    'url' => (string) $row['url'],
                    'langs' => [],
                ];
            }
            if ($row['id_lang'] !== null) {
                $slides[$id]['langs'][(int) $row['id_lang']] = [
                    'title' => (string) $row['title'],
                    'alt' => (string) $row['alt'],
                ];
            }
        }

        return array_values($slides);
    }
}
