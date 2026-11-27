<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Exception;

class SlideNotFoundException extends \RuntimeException
{
    public function __construct(int $idSlide)
    {
        parent::__construct('Slide #' . $idSlide . ' introuvable dans cette boutique.');
    }
}
