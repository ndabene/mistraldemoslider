<?php
/**
 * mistral-demo-slider — carrousel d'images expérimental pour la page d'accueil.
 *
 * MIT License
 * Copyright © 2026 Nicolas Dabène
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

use PrestaShop\Module\Mistraldemoslider\Service\SlideImageService;
use PrestaShop\Module\Mistraldemoslider\Service\SlideRepository;
use PrestaShop\PrestaShop\Adapter\ContainerBuilder;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use Symfony\Component\DependencyInjection\ContainerInterface;

class Mistraldemoslider extends Module
{
    /** Nombre maximal de slides par boutique (activées ou non). */
    public const MAX_SLIDES = 10;

    public function __construct()
    {
        $this->name = 'mistraldemoslider';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'Nicolas Dabène';
        // Licence MIT : voir LICENSE (texte intégral) ; la propriété $license
        // n'est plus déclarée par ModuleCore en 9.1 (propriété dynamique dépréciée).
        $this->need_instance = 0;
        $this->bootstrap = true;

        // Libellés d'onglet par locale (l'onglet est masqué ; nom identique en FR/EN,
        // pas de traduction legacy ici pour ne pas polluer le catalogue legacy).
        $tabNames = [];
        foreach (Language::getLanguages(true) as $lang) {
            $tabNames[$lang['locale']] = 'Mistral Demo Slider';
        }
        $this->tabs = [
            [
                'route_name' => 'admin_mistraldemoslider_configure',
                'class_name' => 'AdminMistraldemoslider',
                'visible' => false,
                'name' => $tabNames,
                'parent_class_name' => 'AdminAdvancedParameters',
            ],
        ];

        parent::__construct();

        $this->displayName = $this->l('Mistral Demo Slider', 'mistraldemoslider');
        $this->description = $this->l('Ne pas utiliser en production. Ceci est expérimental. Carrousel d’images expérimental pour la page d’accueil de la boutique.', 'mistraldemoslider');
        $this->confirmUninstall = $this->l('Voulez-vous vraiment désinstaller ce module ? Toutes les slides et leurs images seront supprimées définitivement.', 'mistraldemoslider');

        // Plage alignée sur la cible du benchmark (PrestaShop 9.1.0) et sur les
        // versions effectivement vérifiées en local (voir README.md).
        $this->ps_versions_compliancy = ['min' => '9.1.0', 'max' => '9.1.0'];
    }

    public function install()
    {
        $ok = parent::install()
            && $this->registerHook('displayHome')
            && $this->getSlideRepository()->installTables();

        if ($ok && !SlideImageService::createStorageDir()) {
            $this->getSlideRepository()->uninstallTables();
            $this->_errors[] = $this->l('Impossible de créer le répertoire de stockage des images.', 'mistraldemoslider');

            return false;
        }

        return $ok;
    }

    public function uninstall()
    {
        $this->getSlideRepository()->uninstallTables();
        SlideImageService::removeStorageDir();

        return parent::uninstall();
    }

    /**
     * Point d'entrée « Configurer » du gestionnaire de modules : redirection
     * vers le contrôleur admin moderne du module.
     */
    public function getContent()
    {
        /** @var ContainerInterface $container */
        $container = SymfonyContainer::getInstance();
        Tools::redirectAdmin($container->get('router')->generate('admin_mistraldemoslider_configure'));

        return '';
    }

    /**
     * Rendu front : uniquement les slides actives de la boutique courante,
     * dans l'ordre défini en back-office. Sans slide, aucun bloc ni asset.
     */
    public function hookDisplayHome()
    {
        $idShop = (int) Shop::getContextShopID();
        if ($idShop <= 0) {
            return '';
        }

        $slides = $this->getSlideRepository()->getActiveSlides($idShop);
        if (empty($slides)) {
            return '';
        }

        $this->context->controller->registerStylesheet(
            'module-mistraldemoslider',
            'modules/' . $this->name . '/views/css/slider.css',
            ['media' => 'all', 'priority' => 150]
        );
        $this->context->controller->registerJavascript(
            'module-mistraldemoslider',
            'modules/' . $this->name . '/views/js/slider.js',
            ['position' => 'bottom', 'priority' => 150]
        );

        $idLang = (int) $this->context->language->id;
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');

        $prepared = [];
        foreach ($slides as $slide) {
            $langs = $slide['langs'];
            // Repli par champ sur la langue par défaut si la traduction manque.
            $alt = $langs[$idLang]['alt'] ?? '';
            if ($alt === '') {
                $alt = $langs[$idLangDefault]['alt'] ?? '';
            }
            $title = $langs[$idLang]['title'] ?? '';
            if ($title === '' && isset($langs[$idLangDefault]['title'])) {
                $title = $langs[$idLangDefault]['title'];
            }
            $prepared[] = [
                'id_slide' => (int) $slide['id_mistraldemoslider_slide'],
                'title' => $title,
                'alt' => $alt,
                'url' => (string) $slide['url'],
                'width' => (int) $slide['image_width'],
                'height' => (int) $slide['image_height'],
                'media_url' => $this->context->link->getModuleLink(
                    $this->name,
                    'media',
                    ['id_slide' => (int) $slide['id_mistraldemoslider_slide']]
                ),
            ];
        }

        $this->context->smarty->assign([
            'mistraldemoslider_slides' => $prepared,
            'mistraldemoslider_labels' => [
                'region' => $this->l('Carrousel d’images', 'mistraldemoslider'),
                'prev' => $this->l('Diapositive précédente', 'mistraldemoslider'),
                'next' => $this->l('Diapositive suivante', 'mistraldemoslider'),
                'status' => $this->l('Diapositive %s sur %s', 'mistraldemoslider'),
                'slide' => $this->l('diapositive', 'mistraldemoslider'),
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/hook/display_home.tpl');
    }

    private function getSlideRepository(): SlideRepository
    {
        $container = SymfonyContainer::getInstance();
        if ($container === null && isset($this->context->container) && $this->context->container !== null) {
            $container = $this->context->container;
        }
        if ($container !== null) {
            try {
                /** @var SlideRepository $repo */
                $repo = $container->get(SlideRepository::class);

                return $repo;
            } catch (\Throwable $e) {
                // Pendant l'installation, les services du module ne sont pas
                // encore dans le conteneur : on construit le dépôt manuellement.
                return new SlideRepository(
                    $container->get('doctrine.dbal.default_connection'),
                    _DB_PREFIX_
                );
            }
        }

        // Dernier recours (contexte legacy front sans conteneur Symfony) :
        // construction manuelle via le conteneur front.
        return new SlideRepository(
            ContainerBuilder::getContainer('front', _PS_MODE_DEV_)->get('doctrine.dbal.default_connection'),
            _DB_PREFIX_
        );
    }
}
