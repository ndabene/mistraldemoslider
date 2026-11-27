<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Exception;

class QuotaExceededException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Le quota de 10 slides par boutique est atteint.');
    }
}
