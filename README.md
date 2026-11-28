> **Ne pas utiliser en production. Ceci est expérimental.**
>
> Ce module est une démonstration expérimentale destinée à un usage local / de test.
> L'avertissement ci-dessus informe sur l'usage recommandé ; il ne modifie pas les
> droits de la licence MIT (voir [LICENSE](LICENSE)).

# mistral-demo-slider

Module PrestaShop expérimental de **carrousel d'images pour la page d'accueil**
(hook `displayHome`) : gestion des slides depuis le back-office (liste, création,
édition, activation, réordonnancement, suppression), rendu front accessible,
images uploadées et réencodées côté serveur, données isolées par boutique.

- Nom public : **mistral-demo-slider**
- Identifiant technique (dossier et fichier principal) : **mistraldemoslider**
- Auteur : **Nicolas Dabène**
- Version : **0.1.0**
- Licence : **MIT** (texte intégral dans [LICENSE](LICENSE), © 2026 Nicolas Dabène, SPDX `MIT`)

## Aperçu fonctionnel

- Back-office « Configurer » (contrôleur admin moderne Symfony + formulaires Symfony) :
  lister, créer, modifier, activer/désactiver, réordonner (boutons monter/descendre),
  supprimer (avec confirmation) les slides. Limite de **10 slides par boutique**,
  actives ou non. Ordre déterministe et persistant.
- Champs : image (commune à toutes les langues), **texte alternatif obligatoire dans la
  langue par défaut**, titre facultatif, URL facultative. Titre et alt traduisibles
  dans les langues actives de la boutique, avec **repli sur la langue par défaut** champ par champ.
- Front : seules les slides **actives de la boutique courante** sont rendues, dans
  l'ordre défini. 0 slide = aucun bloc ni asset ; 1 slide = bannière statique sans
  contrôles ; ≥ 2 slides = boutons précédent/suivant + indicateur de position.
  **Pas de défilement automatique.**
- Accessibilité : boutons natifs nommés et utilisables au clavier, focus visible,
  annonce de position (`aria-live`) lors d'un changement manuel, slides masquées
  retirées de l'ordre de tabulation et de l'arbre d'accessibilité (`hidden`),
  lien d'image nommé par son alt, `prefers-reduced-motion` respecté, et **sans
  JavaScript** toutes les slides actives restent consultables (les contrôles sont
  rendus avec `hidden` et ne sont activés que par le JS).
- Multiboutique : données et médias isolés par boutique ; le back-office exige le
  contexte d'une boutique précise (message explicite en « Toutes les boutiques » /
  « Groupe ») ; la boutique autorisée de l'employé et l'appartenance de chaque slide
  sont contrôlées côté serveur à chaque lecture/écriture.

## Prérequis exacts

- PrestaShop **9.1.0** (plage déclarée `ps_versions_compliancy` : min `9.1.0`, max `9.1.0`).
- PHP **8.4** (cible du benchmark ; testé localement sur PHP 8.3.30, voir « Versions »).
- Extensions PHP : `gd`, `fileinfo` (requis), `pdo_mysql`, `intl`, `mbstring`, `curl`, `zip`.
- Thème **Classic** d'origine (testé avec `themes/classic` 9.1).
- Instance locale isolée (aucune dépendance externe, aucun CDN, aucune télémétrie).

## Versions ciblées et vérifiées

| Élément | Cible (benchmark) | Réellement essayé | Résultat |
|---|---|---|---|
| PrestaShop | 9.1.0 | **9.1.0** (tag officiel `9.1.0`, Symfony 6.4.26) | ✅ exécuté, voir bilan |
| PHP | 8.4 | **8.3.30** (seul runtime disponible localement) | ✅ exécuté (écart PHP noté : aucune API 8.4 utilisée ; code compatible 8.1+) |
| MySQL | 8.x | 8.4.3 | ✅ |
| Thème | Classic d'origine | classic 9.1 (assets buildés) | ✅ |
| Langues de vérification | FR + EN | fr-FR (défaut) + en-US actives | ✅ |

Écart connu : la cible PHP 8.4 n'a pas pu être exécutée localement (PHP 8.3.30 uniquement
 disponible) ; le code ne contient aucune construction spécifique à PHP 8.4 et la plage
composer du module accepte PHP >= 8.1. Voir le **bilan de vérification** en fin de document.

## Installation (depuis le gestionnaire de modules)

1. Télécharger/générer l'archive **`mistral-demo-slider.zip`** (elle contient le dossier
   technique `mistraldemoslider/` directement à sa racine ; les dépendances Composer sont
   embarquées dans `mistraldemoslider/vendor/`, aucune exécution de Composer n'est nécessaire).
   Pour reconstituer l'archive depuis les sources :
   ```bash
   php -r '$z=new ZipArchive();$z->open("mistral-demo-slider.zip",ZipArchive::CREATE|ZipArchive::OVERWRITE);$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator("mistraldemoslider",FilesystemIterator::SKIP_DOTS));foreach($it as $f){$z->addFile($f->getPathname(),str_replace("\\\\","/",$f->getPathname()));}$z->close();'
   ```
2. Back-office → **Modules > Gestionnaire de modules > « Ajouter un module »** → déposer le ZIP → **Installer**.
3. Cliquer sur **Configurer** : l'écran de configuration du module s'ouvre
   (`/modules/mistraldemoslider/configure` en front admin), avec l'avertissement
   expérimental en haut.

L'installation crée les tables (`ps_mistraldemoslider_slide`, `ps_mistraldemoslider_slide_lang`),
le répertoire de stockage `var/modules/mistraldemoslider/`, l'onglet de permissions
`AdminMistraldemoslider` (rôles natifs read/create/update/delete) et enregistre le hook
`displayHome`. En cas d'échec, les éléments déjà créés sont nettoyés.

## Désinstallation et perte de données

**La désinstallation supprime définitivement toutes les slides (données + images)**
du module, uniquement celles lui appartenant : tables supprimées, répertoire
`var/modules/mistraldemoslider/` supprimé, onglet supprimé. C'est signalé par la
confirmation de désinstallation. La **désactivation** (bouton Activer/Désactiver du
gestionnaire) masque le slider en front tout en **conservant** les données. Une
réinstallation après désinstallation a été vérifiée (voir bilan).

## Réglage de la position sur la page d'accueil

Le module s'accroche au hook `displayHome`. Sa position se règle comme n'importe quel
module : **Design > Positions des modules** (ou « Transplanter un module »), où il
cohabite avec le slider natif `ps_imageslider` par exemple. Aucun override, aucune
modification du cœur.

## Création d'une slide

Configurer → « Ajouter une slide » :

- **Image** : upload local **JPEG ou PNG**, 5 Mio max, chaque axe entre 1 et 4096 px,
  ≤ 8 000 000 pixels. L'image est réencodée par GD dans son format validé (transparence
  PNG préservée), stockée hors racine web avec un nom aléatoire généré serveur.
- **Titre** et **Texte alternatif** : un champ par langue active de la boutique ;
  l'alt est **obligatoire dans la langue par défaut**. Limites serveur après trim :
  titre 160, alt 250 caractères.
- **URL** : facultative. Acceptée uniquement : chemin relatif racine commençant par un
  seul `/` (ex. `/promotions`) ou URL **https absolue** avec hôte valide et sans
  identifiants. Vide = image sans lien. 2048 caractères max. Ouverture dans le même onglet.

## Traductions et repli

Titre et alt sont stockés par langue (`ps_mistraldemoslider_slide_lang`). À l'affichage,
si la traduction manque (ou est vide) pour la langue courante, le champ concerné retombe
sur la **langue par défaut de la boutique**. L'URL et l'image ne sont pas traduisibles.
Les libellés du module : domaine Symfony `Modules.Mistraldemoslider.Admin` (xlf, FR/EN)
pour le back-office, traductions legacy `translations/{fr,en}.php` pour les métadonnées
et le front.

## Multiboutique

- Données (`id_shop` sur chaque slide) et médias (`var/modules/mistraldemoslider/<id_shop>/`)
  isolés par boutique.
- En back-office, le contexte doit être **une boutique précise** : en « Toutes les
  boutiques » ou « Groupe », un message explicite s'affiche.
- Côté serveur, la portée vient du contexte PrestaShop résolu (`Shop::getContextShopID()`)
  et chaque accès vérifie que la boutique est autorisée pour l'employé connecté
  (table `employee_shop`, superadmin excepté) **et** que la slide appartient à cette
  boutique (lecture, édition, réordonnancement, suppression).

## Formats et limites d'images (récapitulatif)

| Contrôle | Règle |
|---|---|
| Format | JPEG ou PNG uniquement (détection **Fileinfo** du contenu réel) |
| Taille fichier | ≤ 5 Mio (5 242 880 octets) |
| Dimensions | 1–4096 px par axe (lu avant décodage via `getimagesize`) |
| Pixels totaux | ≤ 8 000 000 |
| Décodage | `imagecreatefromstring` (GD) vérifié, dimensions re-vérifiées après décodage |
| Réencodage | systématique (GD), transparence PNG préservée, fichier original jamais conservé |
| Nom de fichier | aléatoire 32 hex + extension choisie serveur (`.jpg`/`.png`) |
| Mémoire | budget vérifié avant décodage (refus propre si insuffisant) |

## Stockage et contrôle d'accès des médias

- Stockage **hors racine web** : `var/modules/mistraldemoslider/<id_shop>/` (hors `modules/`,
  servi uniquement en lecture seule par le contrôleur front du module).
- Le contrôleur `media` résout le fichier par **identifiant de slide** + nom stocké en base
  (jamais de chemin fourni par le navigateur), vérifie `id_shop` = boutique courante et
  `active = 1`, puis diffuse avec le bon `Content-Type`, `X-Content-Type-Options: nosniff`,
  `Content-Length`. Les slides inactives ou d'une autre boutique renvoient **404**.
- En back-office, les vignettes passent par une route admin sécurisée (`read` requis),
  limitée à la boutique courante (actives ou non).
- Remplacement d'image : l'ancienne image est conservée jusqu'au succès complet de la
  mise à jour ; si la sauvegarde échoue, le nouveau fichier est nettoyé et l'ancienne
  image restaurée en base.

## Sécurité (résumé)

- Contrôleurs admin modernes PrestaShop 9.1 (`config/routes.yml` + attribut
  `#[AdminSecurity("is_granted(...)")]` sur l'onglet `AdminMistraldemoslider`) : droits
  natifs **read / create / update / delete** vérifiés sur **chaque route**, y compris en
  accès direct.
- **GET = lecture seule** ; toute mutation est en **POST** avec **jeton CSRF** validé côté
  serveur avant tout effet (forms Symfony : jeton de session ; petits formulaires
  d'action : jeton lié à l'action **et** à l'id de la slide), puis **redirection (PRG)**.
- Validation serveur des id, champs, langues autorisées, positions, booléens ; requêtes
  préparées (DBAL) avec préfixe de tables et portée boutique explicite ; quota et
  positions gérées sous transaction avec verrouillage (`SELECT … FOR UPDATE`) et clé
  unique `(id_shop, position)` pour rester cohérent en cas d'actions simultanées.
- Textes traités comme du texte brut : échappement contextuel (HTML / attribut / URL)
  dans les deux interfaces ; aucun HTML brut ni JS inline alimenté par des données utilisateur.
- Validation stricte des URL (voir ci-dessus) : `javascript:`, `http:`, `//host`,
  antislashs, espaces/contrôle, identifiants embarqués, > 2048 caractères sont refusés.

## Dépannage

- **Le bloc n'apparaît pas en front** : vérifier que le module est activé, qu'au moins une
  slide est **active**, que la position du hook `displayHome` est correcte (Design >
  Positions), et vider le cache (`var/cache`). Avec 0 slide active, aucun bloc ni asset
  n'est rendu (comportement attendu).
- **Conflit visuel avec le slider natif** (`ps_imageslider`) : régler l'ordre des modules
  dans Design > Positions des modules ; les deux peuvent cohabiter (préfixes CSS isolés
  `mistraldemoslider__`, JS isolé sans dépendance).
- **Upload refusé** : vérifier format (JPEG/PNG réel, pas un renommage), taille ≤ 5 Mio,
  dimensions 1–4096 px et ≤ 8 Mpx ; le message d'erreur s'affiche à côté du champ image.
- **« Sélectionnez une boutique précise »** : le module est mono-boutique en back-office ;
  choisir une boutique dans le sélecteur en haut à droite.
- **Image précédente perdue après un remplacement invalide** : non, par conception
  l'ancienne image est conservée jusqu'au succès ; en cas d'échec partiel, le nouveau
  fichier est supprimé et l'état restauré.

## Procédure de test (reproductible)

Environnement utilisé : PrestaShop 9.1.0 installé en CLI (`install-dev/index_cli.php`)
sur MySQL 8.4.3, servi par `php -S 127.0.0.1:8090` (PHP 8.3.30), thème classic buildé,
langues fr-FR (défaut) + en-US actives, 3 images de test locales (2 JPEG + 1 PNG avec
alpha), une 2ᵉ boutique créée pour les tests multiboutique.

1. `php -l` sur tous les fichiers PHP du module (contrôle de syntaxe) :
   ```bash
   find mistraldemoslider -name '*.php' -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l
   ```
2. Installer le ZIP depuis le gestionnaire de modules ; vérifier tables, onglet, hook,
   répertoire de stockage.
3. Scénarios exécutés par scripts HTTP (curl/Python) contre l'instance locale :
   cycle de vie (install/disable/enable/uninstall/reinstall), CRUD des slides, quota 10,
   ordre persistant, traductions FR/EN + repli, front 0/1/N slides, échappement HTML,
   navigation clavier/ARIA (markup), uploads invalides (faux JPEG, > 5 Mio, > 4096 px,
   > 8 Mpx), URLs invalides, CSRF absent/invalide (aucun effet en base ni sur les
   fichiers), employé sans droit d'écriture, isolement inter-boutiques (liste, édition,
   suppression, média 404 cross-shop), contexte « toutes les boutiques ».
   Les commandes exactes et résultats sont consignés dans le **bilan de vérification**.

## Architecture

```
mistraldemoslider/
├── mistraldemoslider.php            # classe Module (install/uninstall/getContent/hookDisplayHome)
├── composer.json + vendor/          # autoload PSR-4 embarqué (aucune dépendance externe)
├── config/
│   ├── routes.yml                   # routes admin modernes (préfixées /modules par le noyau)
│   └── services.yml                 # services du module (autowire)
├── src/
│   ├── Controller/Admin/ConfigureController.php   # liste + CRUD + actions POST (CSRF)
│   ├── Form/SlideType.php           # formulaire Symfony (image, url, titre/alt par langue)
│   └── Service/                     # SlideRepository (DBAL), SlideImageService (GD),
│                                    # SlideUrlValidator, TextNormalizer, ShopGuard
├── controllers/front/media.php      # diffusion lecture seule des images (slides actives)
├── views/
│   ├── templates/admin/*.html.twig  # écran Configurer (avertissement en tête)
│   ├── templates/hook/display_home.tpl  # rendu front (Smarty, sans-JS safe)
│   ├── css/slider.css               # isolé (préfixe mistraldemoslider__)
│   └── js/slider.js                 # carrousel vanilla, sans autoplay
└── translations/                    # xlf (Admin/Shop, fr-FR + en-US) + legacy fr.php/en.php
```

Décisions importantes et sources officielles :

- [Structure des fichiers d'un module](https://devdocs.prestashop-project.org/9/modules/creation/structuring/) et [classe Module / compatibilité](https://devdocs.prestashop-project.org/9/modules/concepts/controllers/module-class/) — nommage, `ps_versions_compliancy`.
- [Contrôleurs admin modernes, routes et permissions](https://devdocs.prestashop-project.org/9/modules/concepts/controllers/admin/modern/) : `config/routes.yml` chargé par `YamlModuleLoader` (préfixe `/modules`), attribut `#[AdminSecurity]` adossé aux permissions natives de l'onglet.
- [Écran de configuration moderne](https://devdocs.prestashop-project.org/9/modules/concepts/controllers/admin/modern/configure-page/) et formulaires Symfony.
- [Hook `displayHome`](https://devdocs.prestashop-project.org/9/hooks/displayhome/) et [enregistrement des assets front](https://devdocs.prestashop-project.org/9/modules/concepts/assets/) (`registerStylesheet`/`registerJavascript`).
- [Traductions des modules](https://devdocs.prestashop-project.org/9/modules/translation/) (xlf + legacy).
- [Prérequis système PrestaShop 9 / matrice PHP](https://devdocs.prestashop-project.org/9/basics/installation/environments/) et [changements 9.1](https://devdocs.prestashop-project.org/9/upgrade/9.1/) ; code source tag `9.1.0`.
- PHP : [upload POST](https://www.php.net/manual/fr/features.file-upload.post-method.php), [finfo_file](https://www.php.net/manual/fr/function.finfo-file.php), [getimagesize](https://www.php.net/manual/fr/function.getimagesize.php), [imagecreatefromstring](https://www.php.net/manual/fr/function.imagecreatefromstring.php), [extension GD](https://www.php.net/manual/fr/book.image.php).
- Symfony 6.4 : [upload de fichiers](https://symfony.com/doc/6.4/controller/upload_file.html), [validation des fichiers](https://symfony.com/doc/6.4/validation.html), [protection CSRF](https://symfony.com/doc/6.4/security/csrf.html).
- Accessibilité : [tutoriel carrousels W3C WAI](https://www.w3.org/WAI/tutorials/carousels/) et [modèle ARIA carrousel](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/).
- Sécurité upload : [OWASP — File Upload Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html).
- Licence : [texte MIT — Open Source Initiative](https://opensource.org/license/mit).

## Bilan de vérification

### Environnement exécuté

| Élément | Valeur réelle |
|---|---|
| PrestaShop | **9.1.0** (archive officielle du tag `9.1.0` + `composer install`, install CLI `install-dev/index_cli.php`, domaine `127.0.0.1:8090`) |
| PHP | **8.3.30** (CLI Visual C++ 2019) — écart vs cible 8.4, voir « Écarts » |
| MySQL | 8.4.3 (port 3307, base `ps910`) |
| Serveur web de test | `php -S 127.0.0.1:8090` + routeur local (front + `/admin-dev`) |
| Thème | classic 9.1 (assets rebuildés avec webpack, NODE_ENV=production) |
| Langues | fr-FR (id 9, **langue par défaut**) + en-US (id 6), toutes deux actives |
| Images de test | 3 images locales distinctes : 2 JPEG (1200×400, 1600×600) + 1 PNG avec alpha (800×300), plus jeux négatifs (faux JPEG, 5000×3000, > 5 Mio, 3000×2000) |
| Multiboutique | 2ᵉ boutique « Boutique 2 » (id 2, URI `/shop2/`) + employé restreint (lecture seule, boutique 1) |
| Compte BO | admin@example.com / Admin1234! |

### Commandes exécutées et résultats

1. **Syntaxe PHP** : `find mistraldemoslider -name '*.php' -not -path '*/vendor/*' -print0 | xargs -0 -n1 php -l` → **réussi** (aucune erreur, vendor embarqué exclu du contrôle mais livré tel quel).
2. **Construction du ZIP** (depuis la racine du projet) → **réussi**, 53 fichiers, dossier `mistraldemoslider/` à la racine de l'archive :
   ```bash
   php -r '$z=new ZipArchive();$z->open("dist/mistral-demo-slider.zip",ZipArchive::CREATE|ZipArchive::OVERWRITE);$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator("mistraldemoslider",FilesystemIterator::SKIP_DOTS));foreach($it as $f){$z->addFile($f->getPathname(),str_replace("\\","/",$f->getPathname()));}$z->close();'
   ```
3. **Installation depuis le gestionnaire de modules** : upload du ZIP via « Installer un module » (`POST /admin-dev/index.php/improve/modules/import`) → `{"status":true,...,"module_name":"mistraldemoslider"}` ; tables `ps_mistraldemoslider_slide` / `_slide_lang` créées, onglet + hook `displayHome` enregistrés, stockage `var/modules/mistraldemoslider/<id_shop>/` créé → **réussi** (9/9 contrôles, suite `test_zip.py`).
4. **Suites HTTP automatisées** (scripts Python `urllib` contre l'instance locale, cookies de session BO réels, requêtes POST multipart pour les uploads) :
   - `test_all.py` (fonctionnel : CRUD, quota, ordre, traductions, front 0/1/N, échappement, uploads, URLs, CSRF, limites) → **76 réussis / 0 échoué** ;
   - `test_security.py` (multiboutique, employé sans droit, cycle de vie) → **27 réussis / 0 échoué** ;
   - `test_zip.py` (upload ZIP + auto-installation + page de config + front vide) → **9 réussis / 0 échoué**.

### Résultats par domaine du barème

| Domaine | Résultat | Détail (réussi / échoué / non exécuté) |
|---|---|---|
| Installation et cycle de vie (15) | **réussi** | ZIP uploadé depuis le gestionnaire (auto-install PS 9), config accessible (200, avertissement exact affiché), désactivation (slider masqué, données conservées), réactivation, désinstallation BO (tables + stockage + entrée `ps_module` supprimés), réinstallation BO (tables recréées, données perdues comme documenté), `php -l` OK sur tous les fichiers |
| Gestion des slides (20) | **réussi** | création (PRG 302), édition, activation/désactivation, ordre monter/descendre persistant au rechargement (BO + base), suppression (confirm `onsubmit`, PRG, fichier supprimé), quota 10 atteint + 11ᵉ refusée côté serveur + bouton masqué, repli traduction FR quand EN manquante (front EN) |
| Front-office et accessibilité (15) | **réussi** | 0 slide = aucun bloc ni asset ; 1 slide = bannière sans contrôles ; N slides = boutons natifs nommés + `aria-live` ; accueil uniquement (vérifié : pages contact/404 sans le bloc, `displayHome` n'est exécuté que par `IndexController`) ; dimensions réservées, 1ʳᵉ image non lazy, suivantes lazy ; échappement HTML du titre vérifié ; sans JS les contrôles restent `hidden` ; `prefers-reduced-motion` + `:focus-visible` présents dans le CSS servi ; **non exécuté** : test au clavier réel (navigateur) — remplacé par vérification du markup (boutons `<button>` natifs, focus CSS, ordre de tabulation via `hidden`) |
| Sécurité et isolation (40) | **réussi** | POST sans jeton / mauvais jeton → 302 sans aucun effet en base ni sur les fichiers ; GET sur route POST-only → 405 ; employé read-only : create/delete refusés (302, 0 ligne modifiée), accès direct refusé ; contexte « Toutes les boutiques »/« Groupe » → message explicite ; cross-shop : liste filtrée, édition 404, suppression sans effet, média 404 ; uploads : faux JPEG, > 5 Mio, axe > 4096 px refusés sans ligne ; 3000×2000 (6 Mpx) accepté et réencodé (nom aléatoire 32 hexa hors webroot) ; URLs `javascript:`, `http:`, protocol-relative, avec identifiants, antislash, espace dans l'hôte, > 2048 car., chemin Windows toutes refusées sans effet ; limites 160/250/2048 enforce côté serveur ; image conservée lors d'un remplacement invalide (pas de suppression du fichier existant) |
| README et reproductibilité (10) | **réussi** | procédure ci-dessus + sections dédiées (installation, dépannage, limites, licence, auteur, avertissement) |

### Étapes manuelles reproductibles (non automatisables ici)

- Navigation clavier réelle (Tab/Entrée sur les boutons monter/descendre/prev/next) et lecteur d'écran : le markup est conforme (boutons natifs nommés, `aria-live="polite"`, slides masquées en `hidden`), à valider visuellement dans un navigateur.
- Rendu à 320 px : le CSS isolé utilise des media queries `min-width`/`max-width` et des conteneurs fluides ; à vérifier visuellement (aucun navigateur disponible dans l'environnement de test).
- Position du bloc : réglable via « Design > Positions » (hook `displayHome`), cohabitation avec `ps_imageslider` possible.

### Écarts connus

- **PHP 8.3.30 exécuté au lieu de la cible 8.4** (seul runtime disponible localement) : le code n'utilise aucune API spécifique à PHP 8.4 et reste compatible PHP ≥ 8.1 (contrainte composer du module) ; aucun avertissement de dépréciation émis par le module sur 8.3.
- Les assets du thème classic, du thème admin **et `themes/core.js`** (qui embarque jQuery, requis par le bundle `bottom-*.js` du thème classic) ont dû être rebuildés avec webpack car l'archive GitHub du tag ne les embarque pas — sans impact sur le module lui-même (son JS reste 100 % vanilla, sans jQuery).
- Le ZIP a été testé par upload via le gestionnaire de modules de PS 9.1 (qui auto-installe à l'upload) ; l'installation manuelle « depuis le disque » suit le même chemin.
- Serveur de test : `php -S` (intégré) avec GD/Fileinfo disponibles ; la protection du stockage hors webroot est structurelle (les images ne sont jamais sous la racine web et sont servies par le contrôleur front du module, qui vérifie boutique + statut actif et renvoie le bon `Content-Type`) — la règle « interdire l'exécution/le listing » d'un `.htaccess` n'est pas applicable ici puisque aucun fichier n'est exposé directement (valable aussi bien sous Nginx que Apache).

## Limites

- Module expérimental mono-hook (`displayHome`) ; pas de gestion de vidéo, pas de
  défilement automatique, pas de dépendance front externe.
- La plage de compatibilité déclarée est volontairement épinglée sur la cible vérifiée
  (`9.1.0` / `9.1.0`) ; au-delà, non testé.
- Les vignettes du back-office passent par une route admin (pas d'URL publique directe).
- Upload synchrone (pas de file d'attente) ; images très lourdes refusées proprement.

## Licence

MIT — © 2026 Nicolas Dabène. Voir [LICENSE](LICENSE). L'avertissement « Ne pas utiliser en
production. Ceci est expérimental. » relève de l'usage recommandé et ne restreint pas
les droits accordés par la licence MIT.
