<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 *
 * Contrôleur front en lecture seule qui sert les images réencodées du module.
 * Le stockage vit hors de la racine web ; seuls les médias des slides
 * ACTIVES de la boutique courante sont diffusés. Le fichier est résolu par
 * identifiant de slide contrôlé + nom stocké en base, jamais par un nom
 * fourni par le navigateur.
 */

use PrestaShop\Module\Mistraldemoslider\Service\SlideImageService;
use PrestaShop\Module\Mistraldemoslider\Service\SlideRepository;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;

class MistraldemosliderMediaModuleFrontController extends ModuleFrontController
{
    public $ssl = false;

    public function initContent()
    {
        $idSlide = (int) Tools::getValue('id_slide');
        $idShop = (int) Shop::getContextShopID();

        $container = SymfonyContainer::getInstance();
        if ($container === null) {
            // Contexte front legacy : pas de $kernel global, on passe par le
            // conteneur front.
            $container = \PrestaShop\PrestaShop\Adapter\ContainerBuilder::getContainer('front', _PS_MODE_DEV_);
        }

        // Les services du module ne sont pas enregistrés dans le conteneur
        // front : on construit le dépôt manuellement (connexion DBAL du cœur).
        $repository = new SlideRepository(
            $container->get('doctrine.dbal.default_connection'),
            _DB_PREFIX_
        );
        $imageService = new SlideImageService();

        $slide = $idSlide > 0 && $idShop > 0 ? $repository->getSlide($idSlide, $idShop) : null;

        // Diffusion publique réservée aux slides actives de la boutique courante.
        if ($slide === null || !(bool) $slide['active']) {
            $this->notFound();

            return;
        }

        $path = $imageService->resolvePath($idShop, (string) $slide['image']);
        if ($path === null) {
            $this->notFound();

            return;
        }

        $mime = $imageService->mimeForFilename((string) $slide['image']);
        $size = filesize($path);

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=86400');
        header('Content-Disposition: inline; filename="' . $slide['image'] . '"');

        $fp = fopen($path, 'rb');
        while (!feof($fp)) {
            echo fread($fp, 8192);
        }
        fclose($fp);
        exit;
    }

    private function notFound(): void
    {
        header('HTTP/1.1 404 Not Found');
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo 'Not Found';
        exit;
    }
}
