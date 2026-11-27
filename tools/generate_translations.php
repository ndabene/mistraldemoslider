<?php
/**
 * Génère les fichiers de traduction du module :
 *  - translations/<iso>.php (système legacy, métadonnées du module) ;
 *  - translations/<locale>/ModulesMistraldemoslider{Admin,Shop}.<locale>.xlf (Symfony, domaine sans points).
 * Usage : php tools/generate_translations.php
 */

$moduleDir = dirname(__DIR__) . '/mistraldemoslider';
$translationsDir = $moduleDir . '/translations';
if (!is_dir($translationsDir)) {
    mkdir($translationsDir, 0755, true);
}

// Métadonnées du module (système legacy : clé <{module}prestashop>{source}_{md5}).
$meta = [
    'Mistral Demo Slider' => ['fr' => 'Mistral Demo Slider', 'en' => 'Mistral Demo Slider'],
    'Ne pas utiliser en production. Ceci est expérimental. Carrousel d’images expérimental pour la page d’accueil de la boutique.'
        => ['fr' => 'Ne pas utiliser en production. Ceci est expérimental. Carrousel d’images expérimental pour la page d’accueil de la boutique.',
            'en' => 'Do not use in production. This is experimental. Experimental image carousel for the shop homepage.'],
    'Voulez-vous vraiment désinstaller ce module ? Toutes les slides et leurs images seront supprimées définitivement.'
        => ['fr' => 'Voulez-vous vraiment désinstaller ce module ? Toutes les slides et leurs images seront supprimées définitivement.',
            'en' => 'Do you really want to uninstall this module? All slides and their images will be permanently deleted.'],
    'Impossible de créer le répertoire de stockage des images.'
        => ['fr' => 'Impossible de créer le répertoire de stockage des images.',
            'en' => 'Unable to create the image storage directory.'],
    // Libellés front-office (système legacy, chargés côté front).
    'Carrousel d’images' => ['fr' => 'Carrousel d’images', 'en' => 'Image carousel'],
    'Diapositive précédente' => ['fr' => 'Diapositive précédente', 'en' => 'Previous slide'],
    'Diapositive suivante' => ['fr' => 'Diapositive suivante', 'en' => 'Next slide'],
    'Diapositive %s sur %s' => ['fr' => 'Diapositive %s sur %s', 'en' => 'Slide %s of %s'],
    'diapositive' => ['fr' => 'diapositive', 'en' => 'slide'],
];

foreach (['fr', 'en'] as $iso) {
    $lines = [
        '<?php',
        '',
        'global $_MODULE;',
        '$_MODULE = !isset($_MODULE) || !is_array($_MODULE) ? [] : $_MODULE;',
        '',
    ];
    foreach ($meta as $source => $translations) {
        $key = strtolower('<{mistraldemoslider}prestashop>mistraldemoslider') . '_' . md5($source);
        $value = addslashes($translations[$iso]);
        $lines[] = '$_MODULE[\'' . $key . '\'] = \'' . $value . '\';';
    }
    file_put_contents($translationsDir . '/' . $iso . '.php', implode("\n", $lines) . "\n");
}

// Catalogues Symfony (xlf) par domaine et locale.
$catalogues = [
    'Modules.Mistraldemoslider.Admin' => [
        'fr-FR' => [
            'Ne pas utiliser en production. Ceci est expérimental.' => 'Ne pas utiliser en production. Ceci est expérimental.',
            'Mistral Demo Slider' => 'Mistral Demo Slider',
            'Slides de la boutique' => 'Slides de la boutique',
            'Ajouter une slide' => 'Ajouter une slide',
            'Quota atteint (10 slides maximum par boutique, actives ou non).' => 'Quota atteint (10 slides maximum par boutique, actives ou non).',
            'Aucune slide. Le carrousel n’apparaît pas sur la page d’accueil.' => 'Aucune slide. Le carrousel n’apparaît pas sur la page d’accueil.',
            'Image' => 'Image',
            'Titre (langue par défaut)' => 'Titre (langue par défaut)',
            'URL' => 'URL',
            'État' => 'État',
            'Actions' => 'Actions',
            'Active' => 'Active',
            'Désactivée' => 'Désactivée',
            'Modifier' => 'Modifier',
            'Désactiver' => 'Désactiver',
            'Activer' => 'Activer',
            'Monter' => 'Monter',
            'Descendre' => 'Descendre',
            'Monter la slide n° %s' => 'Monter la slide n° %s',
            'Descendre la slide n° %s' => 'Descendre la slide n° %s',
            'Supprimer' => 'Supprimer',
            'Supprimer définitivement cette slide et son image ?' => 'Supprimer définitivement cette slide et son image ?',
            'Ce module gère les slides par boutique. Veuillez sélectionner une boutique précise dans le sélecteur de boutique (en haut à droite), plutôt que « Toutes les boutiques » ou un groupe de boutiques.' => 'Ce module gère les slides par boutique. Veuillez sélectionner une boutique précise dans le sélecteur de boutique (en haut à droite), plutôt que « Toutes les boutiques » ou un groupe de boutiques.',
            'Nouvelle slide' => 'Nouvelle slide',
            'Modifier la slide' => 'Modifier la slide',
            'Enregistrer' => 'Enregistrer',
            'Annuler' => 'Annuler',
            'URL (facultative)' => 'URL (facultative)',
            'Titre (%language%)' => 'Titre (%language%)',
            'Texte alternatif (%language%)' => 'Texte alternatif (%language%)',
            'L’image est obligatoire.' => 'L’image est obligatoire.',
            'Image refusée : %s' => 'Image refusée : %s',
            'URL refusée : %s' => 'URL refusée : %s',
            'Champ invalide : %s' => 'Champ invalide : %s',
            'Quota atteint : 10 slides maximum par boutique.' => 'Quota atteint : 10 slides maximum par boutique.',
            'Slide créée.' => 'Slide créée.',
            'Slide mise à jour.' => 'Slide mise à jour.',
            'État de la slide mis à jour.' => 'État de la slide mis à jour.',
            'Ordre mis à jour.' => 'Ordre mis à jour.',
            'Slide supprimée.' => 'Slide supprimée.',
            'Le texte alternatif est obligatoire dans la langue par défaut.' => 'Le texte alternatif est obligatoire dans la langue par défaut.',
            'JPEG ou PNG, 5 Mio maximum, entre 1 et 4096 px par axe, 8 000 000 pixels maximum. L’image est réencodée par le serveur.' => 'JPEG ou PNG, 5 Mio maximum, entre 1 et 4096 px par axe, 8 000 000 pixels maximum. L’image est réencodée par le serveur.',
            'Laisser vide pour conserver l’image actuelle.' => 'Laisser vide pour conserver l’image actuelle.',
            'Facultative : chemin relatif commençant par « / » (ex. /promotions) ou URL absolue https://… . Vide = image sans lien.' => 'Facultative : chemin relatif commençant par « / » (ex. /promotions) ou URL absolue https://… . Vide = image sans lien.',
        ],
        'en-US' => [
            'Ne pas utiliser en production. Ceci est expérimental.' => 'Do not use in production. This is experimental.',
            'Mistral Demo Slider' => 'Mistral Demo Slider',
            'Slides de la boutique' => 'Shop slides',
            'Ajouter une slide' => 'Add a slide',
            'Quota atteint (10 slides maximum par boutique, actives ou non).' => 'Quota reached (10 slides max per shop, active or not).',
            'Aucune slide. Le carrousel n’apparaît pas sur la page d’accueil.' => 'No slide. The carousel does not appear on the homepage.',
            'Image' => 'Image',
            'Titre (langue par défaut)' => 'Title (default language)',
            'URL' => 'URL',
            'État' => 'Status',
            'Actions' => 'Actions',
            'Active' => 'Active',
            'Désactivée' => 'Disabled',
            'Modifier' => 'Edit',
            'Désactiver' => 'Disable',
            'Activer' => 'Enable',
            'Monter' => 'Move up',
            'Descendre' => 'Move down',
            'Monter la slide n° %s' => 'Move slide #%s up',
            'Descendre la slide n° %s' => 'Move slide #%s down',
            'Supprimer' => 'Delete',
            'Supprimer définitivement cette slide et son image ?' => 'Permanently delete this slide and its image?',
            'Ce module gère les slides par boutique. Veuillez sélectionner une boutique précise dans le sélecteur de boutique (en haut à droite), plutôt que « Toutes les boutiques » ou un groupe de boutiques.' => 'This module manages slides per shop. Please select a specific shop in the shop selector (top right) instead of "All shops" or a shop group.',
            'Nouvelle slide' => 'New slide',
            'Modifier la slide' => 'Edit slide',
            'Enregistrer' => 'Save',
            'Annuler' => 'Cancel',
            'URL (facultative)' => 'URL (optional)',
            'Titre (%language%)' => 'Title (%language%)',
            'Texte alternatif (%language%)' => 'Alternative text (%language%)',
            'L’image est obligatoire.' => 'The image is required.',
            'Image refusée : %s' => 'Image rejected: %s',
            'URL refusée : %s' => 'URL rejected: %s',
            'Champ invalide : %s' => 'Invalid field: %s',
            'Quota atteint : 10 slides maximum par boutique.' => 'Quota reached: 10 slides max per shop.',
            'Slide créée.' => 'Slide created.',
            'Slide mise à jour.' => 'Slide updated.',
            'État de la slide mis à jour.' => 'Slide status updated.',
            'Ordre mis à jour.' => 'Order updated.',
            'Slide supprimée.' => 'Slide deleted.',
            'Le texte alternatif est obligatoire dans la langue par défaut.' => 'The alternative text is required in the default language.',
            'JPEG ou PNG, 5 Mio maximum, entre 1 et 4096 px par axe, 8 000 000 pixels maximum. L’image est réencodée par le serveur.' => 'JPEG or PNG, 5 MiB max, between 1 and 4096 px per axis, 8,000,000 pixels max. The image is re-encoded server-side.',
            'Laisser vide pour conserver l’image actuelle.' => 'Leave empty to keep the current image.',
            'Facultative : chemin relatif commençant par « / » (ex. /promotions) ou URL absolue https://… . Vide = image sans lien.' => 'Optional: root-relative path starting with "/" (e.g. /promotions) or absolute https://… URL. Empty = image without link.',
        ],
    ],
    'Modules.Mistraldemoslider.Shop' => [
        'fr-FR' => [
            'Carrousel d’images' => 'Carrousel d’images',
            'Diapositive précédente' => 'Diapositive précédente',
            'Diapositive suivante' => 'Diapositive suivante',
            'Diapositive %s sur %s' => 'Diapositive %s sur %s',
            'diapositive' => 'diapositive',
        ],
        'en-US' => [
            'Carrousel d’images' => 'Image carousel',
            'Diapositive précédente' => 'Previous slide',
            'Diapositive suivante' => 'Next slide',
            'Diapositive %s sur %s' => 'Slide %s of %s',
            'diapositive' => 'slide',
        ],
    ],
];

function xlfEscape(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

foreach ($catalogues as $domain => $locales) {
    foreach ($locales as $locale => $messages) {
        $units = '';
        $i = 0;
        foreach ($messages as $source => $target) {
            $i++;
            $units .= '        <trans-unit id="' . $i . '" resname="' . xlfEscape($source) . "\">\n"
                . '            <source>' . xlfEscape($source) . "</source>\n"
                . '            <target>' . xlfEscape($target) . "</target>\n"
                . "        </trans-unit>\n";
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<xliff version="1.2" xmlns="urn:oasis:names:tc:xliff:document:1.2">' . "\n"
            . '  <file source-language="fr-FR" target-language="' . $locale . '" datatype="plaintext" original="file.ext">' . "\n"
            . '    <body>' . "\n"
            . $units
            . '    </body>' . "\n"
            . '  </file>' . "\n"
            . '</xliff>' . "\n";
        $localeDir = $translationsDir . '/' . $locale;
        if (!is_dir($localeDir)) {
            mkdir($localeDir, 0755, true);
            file_put_contents($localeDir . '/index.php', "<?php
// Silence is golden.
");
        }
        $fileDomain = str_replace('.', '', $domain);
        file_put_contents($localeDir . '/' . $fileDomain . '.' . $locale . '.xlf', $xml);
    }
}

echo "Translations générées dans $translationsDir\n";
