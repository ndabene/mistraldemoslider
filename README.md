<!-- prettier-ignore -->
<div align="center">

<img src="mistraldemoslider/logo.png" alt="mistral-demo-slider" width="64" />

# mistral-demo-slider

*Carrousel d'images expérimental pour la page d'accueil PrestaShop (hook `displayHome`)*

[![PrestaShop](https://img.shields.io/badge/PrestaShop-9.x-DF0067?style=flat-square)](https://devdocs.prestashop-project.org/9/)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-777BB4?style=flat-square)](https://www.php.net)
[![License](https://img.shields.io/badge/License-MIT-blue?style=flat-square)](LICENSE)

[Présentation](#présentation) • [Fonctionnalités](#fonctionnalités) • [Captures](#captures) • [Prérequis](#prérequis) • [Installation](#installation) • [Utilisation](#utilisation) • [Limites](#limites) • [Développement](#développement) • [Dépannage](#dépannage)

</div>

> [!WARNING]
> **Ne pas utiliser en production. Ceci est expérimental.** Ce module est une
> démonstration destinée à un usage local / de test. Cet avertissement porte sur
> l'usage recommandé ; il ne modifie pas les droits de la licence MIT (voir [LICENSE](LICENSE)).

## Présentation

Module PrestaShop qui affiche un **carrousel d'images sur la page d'accueil** et se
pilote depuis le back-office : liste, création, édition, activation, réordonnancement
et suppression de slides (10 maximum par boutique), images uploadées et **réencodées
côté serveur**, données isolées par boutique, rendu front accessible et habillé pour
le **thème par défaut de PrestaShop 9 (hummingbird)**.

- Nom public : **mistral-demo-slider** — identifiant technique : `mistraldemoslider`
- Auteur : **Nicolas Dabène** — version : **0.1.0** — licence : **MIT** © 2026

## Fonctionnalités

- **Back-office « Configurer »** (contrôleur admin moderne + formulaires Symfony) :
  CRUD complet des slides avec jeton CSRF, droits natifs `read/create/update/delete`
  vérifiés sur chaque route, ordre persistant (boutons monter/descendre), quota de
  10 slides par boutique.
- **Images** : upload JPEG/PNG (vérification du contenu réel par Fileinfo), réencodage
  systématique par GD, stockage **hors racine web** (`var/modules/mistraldemoslider/<id_shop>/`)
  servi en lecture seule par un contrôleur front dédié (404 si slide inactive ou autre boutique).
- **Textes par langue** : titre et texte alternatif traduisibles dans les langues actives
  de la boutique, avec repli champ par champ sur la langue par défaut ; l'alt est
  obligatoire dans la langue par défaut.
- **URL facultative** par slide : chemin relatif racine (`/promotions`) ou URL absolue
  `https://…` uniquement — `javascript:`, `http:`, protocol-relative, identifiants
  embarqués, etc. sont refusés côté serveur.
- **Front** : seules les slides **actives de la boutique courante** sont rendues, dans
  l'ordre du back-office. 0 slide = aucun bloc ni asset ; 1 slide = bannière statique ;
  ≥ 2 slides = flèches « précédente/suivante » + indicateurs. **Pas de défilement automatique.**
- **Intégration au thème** : le carrousel est placé dans le `.container` du thème (même
  grille que `ps_banner`), coins arrondis et accent sur `--bs-primary`, flèches façon
  carrousel natif (pastille blanche sur bande de 15 %, opacité 0.35 → 1 au survol/focus),
  indicateurs en barres discrètes. Les images conservent leur ratio (attributs
  `width`/`height`, aucun recadrage, aucun CLS).
- **Accessibilité** : boutons natifs nommés, utilisables au clavier (Tab, flèches
  gauche/droite), focus visible, annonce de position via `aria-live="polite"`, slides
  inactives retirées de l'arbre d'accessibilité (`aria-hidden`/`inert`), lien nommé par
  l'alt de l'image, `prefers-reduced-motion` respecté. **Sans JavaScript**, toutes les
  slides restent visibles et consultables (les contrôles sont rendus `hidden` et ne
  sont activés que par le JS).

## Captures

Rendu sur la boutique de test (thème hummingbird), itération 4 :

| Desktop (1440 px) | Mobile (320 px) |
|---|---|
| ![Carrousel desktop](captures/iteration-4-desktop.png) | ![Carrousel mobile](captures/iteration-4-mobile.png) |

Diapositive 2 après clic sur « Suivante » : [captures/iteration-4-desktop-slide-2.png](captures/iteration-4-desktop-slide-2.png).

## Prérequis

- PrestaShop **9.1+** (plage déclarée `ps_versions_compliancy` : min `9.1.0`, max `9.99.99` ; vérifié localement sur 9.1 et 9.2)
- PHP **≥ 8.1** (testé sur 8.3) avec les extensions `gd`, `fileinfo`, `pdo_mysql`, `intl`, `mbstring`
- Thème par défaut **hummingbird** (thème de PrestaShop 9) pour le rendu front
- Aucune dépendance externe, aucun CDN, aucune télémétrie

## Installation

1. Récupérer l'archive **`dist/mistral-demo-slider.zip`** (le dossier `mistraldemoslider/`
   est à sa racine, `vendor/` embarqué — aucun Composer à exécuter). Pour la reconstituer
   depuis les sources :
   ```bash
   php tools/build_zip.php
   ```
2. Back-office → **Modules > Gestionnaire de modules > Ajouter un module** → déposer le
   ZIP → **Installer**, puis cliquer sur **Configurer**.
3. Créer des slides (ou utiliser les deux bannières de démonstration fournies dans
   `mistraldemoslider/views/img/demo/`, 1920×596) et les activer.

L'installation crée les tables `ps_mistraldemoslider_slide` / `ps_mistraldemoslider_slide_lang`,
le stockage `var/modules/mistraldemoslider/`, l'onglet de permissions `AdminMistraldemoslider`
et les hooks `displayHome` + `actionFrontControllerSetVariablesBefore` (les assets CSS/JS
sont enregistrés via ce second hook pour être embarqués dans les bundles CCC du thème,
avec `version = filemtime`).

> [!NOTE]
> La position du bloc se règle comme n'importe quel module : **Design > Positions des
> modules** (hook `displayHome`). Aucun override, aucune modification du cœur.

**Désinstallation** : elle supprime définitivement les slides et leurs images (confirmé
à l'écran). La simple **désactivation** masque le carrousel en front en conservant les données.

## Utilisation

### Back-office

Configurer (`/modules/mistraldemoslider/configure`) → « Ajouter une slide » :

- **Image** : JPEG ou PNG, ≤ 5 Mio, 1–4096 px par axe, ≤ 8 000 000 pixels ; réencodée par
  GD (transparence PNG préservée), nom aléatoire généré serveur.
- **Titre** / **Texte alternatif** : un champ par langue active (alt obligatoire dans la
  langue par défaut ; limites 160 / 250 caractères après trim).
- **URL** : facultative, voir règles ci-dessus (2048 caractères max).

### Front-office

Le carrousel n'apparaît que sur la page d'accueil, avec les slides actives de la boutique
courante. La navigation manuelle (clic, toucher, clavier) est toujours disponible ; sans
JavaScript, les bannières s'empilent et restent toutes consultables.

## Limites

| Contrôle | Règle |
|---|---|
| Format image | JPEG ou PNG uniquement (Fileinfo sur le contenu réel) |
| Taille fichier | ≤ 5 Mio |
| Dimensions | 1–4096 px par axe, ≤ 8 000 000 pixels au total |
| Quota | 10 slides max par boutique (actives ou non) |
| Champs texte | titre ≤ 160, alt ≤ 250, URL ≤ 2048 caractères |
| Portée | une seule boutique à la fois en back-office (contexte « Toutes les boutiques » refusé avec message explicite) |

## Développement

```
mistraldemoslider/
├── mistraldemoslider.php            # classe Module (hooks, assets, rendu displayHome)
├── config/                          # routes.yml (admin moderne) + services.yml
├── src/Controller/Admin/            # ConfigureController (CRUD, CSRF, PRG)
├── src/Form/SlideType.php           # formulaire (image, URL, titre/alt par langue)
├── src/Service/                     # SlideRepository (DBAL), SlideImageService (GD),
│                                    # SlideUrlValidator, TextNormalizer, ShopGuard
├── controllers/front/media.php      # diffusion lecture seule des images
├── views/templates/hook/display_home.tpl   # rendu front (Smarty, sans-JS safe)
├── views/css/slider.css             # styles isolés (préfixe mistraldemoslider__)
├── views/js/slider.js               # carrousel vanilla, sans autoplay ni dépendance
├── views/img/demo/                  # bannières de démonstration (1920×596)
└── translations/                    # xlf Admin/Shop (fr-FR, en-US) + legacy fr.php/en.php
tools/
├── build_zip.php                    # construit dist/mistral-demo-slider.zip (reproductible)
└── generate_translations.php        # régénère les catalogues de traductions
```

- `php -l` sur tous les fichiers PHP du module : `find mistraldemoslider -name '*.php' -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l`
- Testé localement : PrestaShop 9.1/9.2, PHP 8.3.30, MySQL 8.4, thème hummingbird, langues
  fr-FR (défaut) + en-US. Front validé en navigateur : desktop 1440 px et mobile 320 px,
  clic « Suivante/Précédente », navigation clavier (Tab + flèches), focus visible, aucun
  débordement horizontal, 0/1/2 slides, consultation sans JavaScript.

## Dépannage

- **Le bloc n'apparaît pas** : module activé ? Au moins une slide **active** ? Position du
  hook `displayHome` correcte (Design > Positions) ? Cache vidé (`var/cache`) ? Avec 0
  slide active, aucun bloc ni asset n'est rendu (comportement attendu).
- **Conflit visuel avec un autre slider** : régler l'ordre des modules dans Design >
  Positions ; les styles du module sont isolés (préfixe `mistraldemoslider__`).
- **Upload refusé** : JPEG/PNG réel (pas un renommage), ≤ 5 Mio, 1–4096 px par axe,
  ≤ 8 Mpx ; le message d'erreur s'affiche à côté du champ image.
- **« Sélectionnez une boutique précise »** : choisir une boutique dans le sélecteur en
  haut à droite du back-office.

## Ressources

- [Structure d'un module PrestaShop 9](https://devdocs.prestashop-project.org/9/modules/creation/structuring/)
- [Contrôleurs admin modernes et permissions](https://devdocs.prestashop-project.org/9/modules/concepts/controllers/admin/modern/)
- [Hook `displayHome` et assets front](https://devdocs.prestashop-project.org/9/hooks/displayhome/)
- [Carrousels accessibles — W3C WAI](https://www.w3.org/WAI/tutorials/carousels/) et [modèle ARIA](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/)
- [Sécurité des uploads — OWASP](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html)
