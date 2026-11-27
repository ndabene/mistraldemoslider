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
use PrestaShop\PrestaShop\Adapter\Shop\Context as ShopContextAdapter;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Garde de contexte boutique.
 *
 * - Le back-office exige le contexte d'une boutique précise (Shop::CONTEXT_SHOP).
 * - La portée provient du contexte PrestaShop résolu côté serveur.
 * - Chaque accès vérifie que la boutique est bien autorisée pour l'employé
 *   connecté (table employee_shop), sauf profil superadmin.
 */
class ShopGuard
{
    public function __construct(
        private readonly ShopContextAdapter $shopContext,
        private readonly Connection $connection,
        private readonly string $dbPrefix,
    ) {
    }

    public function isShopContext(): bool
    {
        return $this->shopContext->isShopContext();
    }

    /**
     * id_shop du contexte courant, ou null si le contexte n'est pas une
     * boutique précise (« Toutes les boutiques » / « Groupe »).
     */
    public function getContextShopId(): ?int
    {
        if (!$this->shopContext->isShopContext()) {
            return null;
        }
        $idShop = (int) $this->shopContext->getContextShopID();

        return $idShop > 0 ? $idShop : null;
    }

    /**
     * @throws AccessDeniedException si le contexte n'est pas une boutique précise
     */
    public function requireShopContext(): int
    {
        $idShop = $this->getContextShopId();
        if ($idShop === null) {
            throw new AccessDeniedException('Contexte boutique unique requis.');
        }

        return $idShop;
    }

    /**
     * Vérifie que l'employé connecté est autorisé sur la boutique donnée.
     *
     * @throws AccessDeniedException
     */
    public function assertEmployeeCanAccessShop(int $idShop): void
    {
        $employee = \Context::getContext()->employee;
        if (!$employee || !\Validate::isLoadedObject($employee)) {
            throw new AccessDeniedException('Employé non identifié.');
        }
        if ((int) $employee->id_profile === (int) _PS_ADMIN_PROFILE_) {
            return; // superadmin : toutes les boutiques
        }
        $allowed = $this->connection->fetchOne(
            'SELECT 1 FROM `' . $this->dbPrefix . 'employee_shop` WHERE `id_employee` = ? AND `id_shop` = ?',
            [(int) $employee->id, $idShop]
        );
        if ($allowed === false) {
            throw new AccessDeniedException('Boutique non autorisée pour cet employé.');
        }
    }

    /**
     * Contexte boutique valide + contrôle d'autorisation employé.
     *
     * @throws AccessDeniedException
     */
    public function requireManagedShop(): int
    {
        $idShop = $this->requireShopContext();
        $this->assertEmployeeCanAccessShop($idShop);

        return $idShop;
    }
}
