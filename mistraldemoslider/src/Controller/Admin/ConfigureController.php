<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Controller\Admin;

use PrestaShop\Module\Mistraldemoslider\Exception\InvalidFieldException;
use PrestaShop\Module\Mistraldemoslider\Exception\InvalidImageException;
use PrestaShop\Module\Mistraldemoslider\Exception\InvalidUrlException;
use PrestaShop\Module\Mistraldemoslider\Exception\QuotaExceededException;
use PrestaShop\Module\Mistraldemoslider\Exception\SlideNotFoundException;
use PrestaShop\Module\Mistraldemoslider\Form\SlideType;
use PrestaShop\Module\Mistraldemoslider\Service\ShopGuard;
use PrestaShop\Module\Mistraldemoslider\Service\SlideImageService;
use PrestaShop\Module\Mistraldemoslider\Service\SlideRepository;
use PrestaShop\Module\Mistraldemoslider\Service\SlideUrlValidator;
use PrestaShop\Module\Mistraldemoslider\Service\TextNormalizer;
use PrestaShopBundle\Controller\Admin\PrestaShopAdminController;
use PrestaShopBundle\Security\Attribute\AdminSecurity;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Écran « Configurer » du module : liste, création, édition, activation,
 * réordonnancement et suppression des slides.
 *
 * - GET réservé à la lecture ; toute mutation est en POST avec jeton CSRF
 *   validé côté serveur avant tout effet, puis redirection (PRG) ;
 * - droits natifs PrestaShop vérifiés sur chaque route via l'attribut
 *   AdminSecurity (table access / onglet AdminMistraldemoslider), y compris
 *   en accès direct ;
 * - contexte boutique unique exigé ; appartenance de chaque slide vérifiée
 *   côté serveur à chaque lecture/écriture.
 */
class ConfigureController extends PrestaShopAdminController
{
    private const LEGACY_CONTROLLER = 'AdminMistraldemoslider';

    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function configureAction(
        Request $request,
        SlideRepository $slideRepository,
        ShopGuard $shopGuard,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        if (!$shopGuard->isShopContext()) {
            return $this->render('@Modules/mistraldemoslider/views/templates/admin/multistore_required.html.twig', [
                'enableSidebar' => true,
                'layoutTitle' => $this->trans('Mistral Demo Slider', [], 'Modules.Mistraldemoslider.Admin'),
            ]);
        }

        $idShop = $shopGuard->requireManagedShop();
        $slides = $slideRepository->getSlidesForShop($idShop);
        $idLangDefault = (int) \Configuration::get('PS_LANG_DEFAULT', null, null, $idShop);

        $rows = [];
        foreach ($slides as $slide) {
            $idSlide = (int) $slide['id_mistraldemoslider_slide'];
            $rows[] = [
                'id_slide' => $idSlide,
                'position' => (int) $slide['position'],
                'active' => (bool) $slide['active'],
                'title' => $slide['langs'][$idLangDefault]['title'] ?? '',
                'alt' => $slide['langs'][$idLangDefault]['alt'] ?? '',
                'url' => (string) $slide['url'],
                'image_url' => $this->generateUrl('admin_mistraldemoslider_slide_media', ['idSlide' => $idSlide]),
                'token_toggle' => $csrfTokenManager->getToken('mistraldemoslider_toggle_' . $idSlide)->getValue(),
                'token_move' => $csrfTokenManager->getToken('mistraldemoslider_move_' . $idSlide)->getValue(),
                'token_delete' => $csrfTokenManager->getToken('mistraldemoslider_delete_' . $idSlide)->getValue(),
                'can_move_up' => (int) $slide['position'] > 1,
                'can_move_down' => (int) $slide['position'] < count($slides),
            ];
        }

        return $this->render('@Modules/mistraldemoslider/views/templates/admin/configure.html.twig', [
            'slides' => $rows,
            'max_slides' => 10,
            'count_slides' => count($rows),
            'shop_name' => \Shop::getShop((int) $shopGuard->getContextShopId())['name'] ?? '',
            'create_url' => $this->generateUrl('admin_mistraldemoslider_slide_create'),
            'enableSidebar' => true,
            'layoutTitle' => $this->trans('Mistral Demo Slider', [], 'Modules.Mistraldemoslider.Admin'),
        ]);
    }

    #[AdminSecurity("is_granted('create', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function createAction(
        Request $request,
        ShopGuard $shopGuard,
        FormFactoryInterface $formFactory,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $form = $this->buildSlideForm($formFactory, $idShop, null);

        return $this->render('@Modules/mistraldemoslider/views/templates/admin/slide_form.html.twig', [
            'form' => $form->createView(),
            'is_create' => true,
            'cancel_url' => $this->generateUrl('admin_mistraldemoslider_configure'),
            'enableSidebar' => true,
            'layoutTitle' => $this->trans('Nouvelle slide', [], 'Modules.Mistraldemoslider.Admin'),
        ]);
    }

    #[AdminSecurity("is_granted('create', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function createProcessAction(
        Request $request,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        SlideImageService $imageService,
        FormFactoryInterface $formFactory,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $form = $this->buildSlideForm($formFactory, $idShop, null);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $this->redirectToRoute('admin_mistraldemoslider_slide_create');
        }

        if (!$form->isValid()) {
            return $this->renderSlideForm($form, true);
        }

        $data = $form->getData();
        $idSlide = null;
        $tmpPath = null;
        try {
            $langs = $this->extractLangs($form, $data, $idShop);
            $url = SlideUrlValidator::normalize($data['url'] ?? null) ?? '';
            $image = $form->get('image')->getData();
            if ($image === null) {
                $form->get('image')->addError(new FormError($this->trans('L’image est obligatoire.', [], 'Modules.Mistraldemoslider.Admin')));

                return $this->renderSlideForm($form, true);
            }
            $processed = $imageService->processUpload($this->fileToArray($image), $idShop);
            $tmpPath = $processed['tmp_path'];
            $filename = $imageService->generateFilename($processed['mime']);

            $idSlide = $slideRepository->createSlide(
                $idShop,
                $filename,
                $processed['width'],
                $processed['height'],
                $url,
                true,
                $langs
            );

            try {
                $imageService->finalizeTo($tmpPath, $idShop, $filename);
                $tmpPath = null;
            } catch (InvalidImageException $e) {
                // Échec du déplacement : on annule la ligne créée et on nettoie.
                $slideRepository->deleteSlide($idSlide, $idShop);
                throw $e;
            }

            $this->addFlash('success', $this->trans('Slide créée.', [], 'Modules.Mistraldemoslider.Admin'));

            return $this->redirectToRoute('admin_mistraldemoslider_configure');
        } catch (InvalidImageException $e) {
            $form->get('image')->addError(new FormError($this->trans('Image refusée : %s', ['%s' => $this->imageErrorMessage($e)], 'Modules.Mistraldemoslider.Admin')));

            return $this->renderSlideForm($form, true);
        } catch (InvalidUrlException $e) {
            $form->get('url')->addError(new FormError($this->trans('URL refusée : %s', ['%s' => $e->getMessage()], 'Modules.Mistraldemoslider.Admin')));

            return $this->renderSlideForm($form, true);
        } catch (InvalidFieldException $e) {
            $this->addFlash('error', $this->trans('Champ invalide : %s', ['%s' => $e->getMessage()], 'Modules.Mistraldemoslider.Admin'));

            return $this->renderSlideForm($form, true);
        } catch (QuotaExceededException $e) {
            $this->addFlash('error', $this->trans('Quota atteint : 10 slides maximum par boutique.', [], 'Modules.Mistraldemoslider.Admin'));

            return $this->redirectToRoute('admin_mistraldemoslider_configure');
        } finally {
            if ($tmpPath !== null) {
                $imageService->discardTemp($tmpPath);
            }
        }
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function editAction(
        Request $request,
        int $idSlide,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        FormFactoryInterface $formFactory,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $slide = $slideRepository->getSlide($idSlide, $idShop);
        if ($slide === null) {
            throw new NotFoundHttpException('Slide introuvable dans cette boutique.');
        }
        $form = $this->buildSlideForm($formFactory, $idShop, $slide);

        return $this->render('@Modules/mistraldemoslider/views/templates/admin/slide_form.html.twig', [
            'form' => $form->createView(),
            'is_create' => false,
            'slide' => $slide,
            'cancel_url' => $this->generateUrl('admin_mistraldemoslider_configure'),
            'enableSidebar' => true,
            'layoutTitle' => $this->trans('Modifier la slide', [], 'Modules.Mistraldemoslider.Admin'),
        ]);
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function editProcessAction(
        Request $request,
        int $idSlide,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        SlideImageService $imageService,
        FormFactoryInterface $formFactory,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $slide = $slideRepository->getSlide($idSlide, $idShop);
        if ($slide === null) {
            throw new NotFoundHttpException('Slide introuvable dans cette boutique.');
        }

        $form = $this->buildSlideForm($formFactory, $idShop, $slide);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $this->redirectToRoute('admin_mistraldemoslider_slide_edit', ['idSlide' => $idSlide]);
        }
        if (!$form->isValid()) {
            return $this->renderSlideForm($form, false, $slide);
        }

        $data = $form->getData();
        $tmpPath = null;
        $oldImage = (string) $slide['image'];
        try {
            $langs = $this->extractLangs($form, $data, $idShop);
            $url = SlideUrlValidator::normalize($data['url'] ?? null) ?? '';

            $newImage = $form->get('image')->getData();
            $newFilename = null;
            $width = null;
            $height = null;
            if ($newImage !== null) {
                $processed = $imageService->processUpload($this->fileToArray($newImage), $idShop);
                $tmpPath = $processed['tmp_path'];
                $newFilename = $imageService->generateFilename($processed['mime']);
                $width = $processed['width'];
                $height = $processed['height'];
            }

            // Mise à jour en base d'abord ; l'ancienne image n'est supprimée
            // qu'après succès complet.
            $slideRepository->updateSlide($idSlide, $idShop, $newFilename, $width, $height, $url, null, $langs);

            if ($newFilename !== null && $tmpPath !== null) {
                try {
                    $imageService->finalizeTo($tmpPath, $idShop, $newFilename);
                    $tmpPath = null;
                    $imageService->deleteImage($idShop, $oldImage);
                } catch (InvalidImageException $e) {
                    // Restauration de l'ancienne image en base.
                    $slideRepository->updateSlide($idSlide, $idShop, $oldImage, null, null, $url, null, $langs);
                    throw $e;
                }
            }

            $this->addFlash('success', $this->trans('Slide mise à jour.', [], 'Modules.Mistraldemoslider.Admin'));

            return $this->redirectToRoute('admin_mistraldemoslider_configure');
        } catch (InvalidImageException $e) {
            $form->get('image')->addError(new FormError($this->trans('Image refusée : %s', ['%s' => $this->imageErrorMessage($e)], 'Modules.Mistraldemoslider.Admin')));

            return $this->renderSlideForm($form, false, $slide);
        } catch (InvalidUrlException $e) {
            $form->get('url')->addError(new FormError($this->trans('URL refusée : %s', ['%s' => $e->getMessage()], 'Modules.Mistraldemoslider.Admin')));

            return $this->renderSlideForm($form, false, $slide);
        } catch (InvalidFieldException $e) {
            $this->addFlash('error', $this->trans('Champ invalide : %s', ['%s' => $e->getMessage()], 'Modules.Mistraldemoslider.Admin'));

            return $this->renderSlideForm($form, false, $slide);
        } finally {
            if ($tmpPath !== null) {
                $imageService->discardTemp($tmpPath);
            }
        }
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function toggleAction(
        Request $request,
        int $idSlide,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $this->assertValidActionToken($request, $csrfTokenManager, 'toggle', $idSlide);

        $slide = $slideRepository->getSlide($idSlide, $idShop);
        if ($slide === null) {
            throw new NotFoundHttpException('Slide introuvable dans cette boutique.');
        }
        try {
            $slideRepository->setActive($idSlide, $idShop, !(bool) $slide['active']);
        } catch (SlideNotFoundException $e) {
            throw new NotFoundHttpException('Slide introuvable dans cette boutique.');
        }
        $this->addFlash('success', $this->trans('État de la slide mis à jour.', [], 'Modules.Mistraldemoslider.Admin'));

        return $this->redirectToRoute('admin_mistraldemoslider_configure');
    }

    #[AdminSecurity("is_granted('update', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function moveAction(
        Request $request,
        int $idSlide,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $this->assertValidActionToken($request, $csrfTokenManager, 'move', $idSlide);

        $direction = (string) $request->request->get('direction', '');
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new AccessDeniedException('Direction invalide.');
        }
        try {
            $slideRepository->moveSlide($idSlide, $idShop, $direction);
        } catch (SlideNotFoundException $e) {
            throw new NotFoundHttpException('Slide introuvable dans cette boutique.');
        }
        $this->addFlash('success', $this->trans('Ordre mis à jour.', [], 'Modules.Mistraldemoslider.Admin'));

        return $this->redirectToRoute('admin_mistraldemoslider_configure');
    }

    #[AdminSecurity("is_granted('delete', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function deleteAction(
        Request $request,
        int $idSlide,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        SlideImageService $imageService,
        CsrfTokenManagerInterface $csrfTokenManager,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $this->assertValidActionToken($request, $csrfTokenManager, 'delete', $idSlide);

        try {
            $slide = $slideRepository->deleteSlide($idSlide, $idShop);
        } catch (SlideNotFoundException $e) {
            throw new NotFoundHttpException('Slide introuvable dans cette boutique.');
        }
        if ($slide !== null) {
            $imageService->deleteImage($idShop, (string) $slide['image']);
        }
        $this->addFlash('success', $this->trans('Slide supprimée.', [], 'Modules.Mistraldemoslider.Admin'));

        return $this->redirectToRoute('admin_mistraldemoslider_configure');
    }

    /**
     * Vignette d'une slide (back-office, lecture seule) : toutes les slides
     * de la boutique courante, actives ou non. La diffusion publique (front)
     * reste réservée aux slides actives via le contrôleur front du module.
     */
    #[AdminSecurity("is_granted('read', request.get('_legacy_controller'))", redirectRoute: 'admin_homepage')]
    public function mediaAction(
        int $idSlide,
        ShopGuard $shopGuard,
        SlideRepository $slideRepository,
        SlideImageService $imageService,
    ): Response {
        $idShop = $shopGuard->requireManagedShop();
        $slide = $slideRepository->getSlide($idSlide, $idShop);
        if ($slide === null) {
            throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
        }
        $path = $imageService->resolvePath($idShop, (string) $slide['image']);
        if ($path === null) {
            throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
        }

        $response = new \Symfony\Component\HttpFoundation\BinaryFileResponse($path);
        $response->headers->set('Content-Type', $imageService->mimeForFilename((string) $slide['image']));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Jeton CSRF lié à l'action et à la slide, validé avant tout effet.
     */
    private function assertValidActionToken(Request $request, CsrfTokenManagerInterface $csrfTokenManager, string $action, int $idSlide): void
    {
        $token = new CsrfToken('mistraldemoslider_' . $action . '_' . $idSlide, (string) $request->request->get('_token', ''));
        if (!$csrfTokenManager->isTokenValid($token)) {
            throw new AccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /**
     * @return array<int, array{id_lang: int, name: string, locale: string}>
     */
    private function getActiveLanguages(int $idShop): array
    {
        return \Language::getLanguages(true, $idShop);
    }

    private function buildSlideForm(FormFactoryInterface $formFactory, int $idShop, ?array $slide)
    {
        $languages = $this->getActiveLanguages($idShop);
        $defaultLangId = (int) \Configuration::get('PS_LANG_DEFAULT', null, null, $idShop);

        $data = ['url' => ''];
        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $data['title_' . $idLang] = $slide['langs'][$idLang]['title'] ?? '';
            $data['alt_' . $idLang] = $slide['langs'][$idLang]['alt'] ?? '';
        }
        if ($slide !== null) {
            $data['url'] = (string) $slide['url'];
        }

        return $formFactory->create(SlideType::class, $data, [
            'languages' => $languages,
            'default_lang_id' => $defaultLangId,
            'is_create' => $slide === null,
        ]);
    }

    /**
     * @return array<int, array{title: string, alt: string}>
     */
    private function extractLangs($form, array $data, int $idShop): array
    {
        $defaultLangId = (int) \Configuration::get('PS_LANG_DEFAULT', null, null, $idShop);
        $langs = [];
        foreach ($this->getActiveLanguages($idShop) as $lang) {
            $idLang = (int) $lang['id_lang'];
            $title = TextNormalizer::title($data['title_' . $idLang] ?? '');
            $alt = TextNormalizer::alt($data['alt_' . $idLang] ?? '');
            if ($idLang === $defaultLangId && $alt === '') {
                $form->get('alt_' . $idLang)->addError(new FormError($this->trans('Le texte alternatif est obligatoire dans la langue par défaut.', [], 'Modules.Mistraldemoslider.Admin')));
                throw new InvalidFieldException('alt_required_default_lang');
            }
            $langs[$idLang] = ['title' => $title, 'alt' => $alt];
        }

        return $langs;
    }

    /**
     * Traduit le code interne de InvalidImageException en message explicite
     * (les formats acceptés sont strictement JPEG et PNG, vérifiés sur le
     * contenu réel du fichier par SlideImageService).
     */
    private function imageErrorMessage(InvalidImageException $e): string
    {
        $domain = 'Modules.Mistraldemoslider.Admin';
        $code = $e->getMessage();

        if (str_starts_with($code, 'upload_error_')) {
            return $this->trans('Erreur lors de l’envoi du fichier (code %s).', ['%s' => substr($code, strlen('upload_error_'))], $domain);
        }

        $messages = [
            'upload_not_post' => $this->trans('Fichier non reçu via un envoi HTTP valide.', [], $domain),
            'file_too_large' => $this->trans('Fichier trop volumineux : 5 Mio maximum.', [], $domain),
            'mime_not_allowed' => $this->trans('Format non autorisé : seuls les fichiers JPEG et PNG sont acceptés.', [], $domain),
            'not_an_image' => $this->trans('Le fichier n’est pas une image valide.', [], $domain),
            'dimensions_out_of_range' => $this->trans('Dimensions hors limites : entre 1 et 4096 px par axe.', [], $domain),
            'too_many_pixels' => $this->trans('Image trop grande : 8 000 000 pixels maximum.', [], $domain),
            'mime_mismatch' => $this->trans('Le contenu du fichier ne correspond pas au format déclaré.', [], $domain),
            'not_enough_memory' => $this->trans('Mémoire insuffisante pour traiter cette image.', [], $domain),
            'unreadable' => $this->trans('Fichier illisible.', [], $domain),
            'decode_failed' => $this->trans('Image illisible ou corrompue.', [], $domain),
            'decode_mismatch' => $this->trans('Image illisible ou corrompue.', [], $domain),
            'reencode_failed' => $this->trans('Le réencodage de l’image a échoué.', [], $domain),
            'storage_unavailable' => $this->trans('Stockage indisponible.', [], $domain),
            'bad_filename' => $this->trans('Nom de fichier interne invalide.', [], $domain),
            'move_failed' => $this->trans('Échec de l’enregistrement du fichier.', [], $domain),
        ];

        return $messages[$code] ?? $this->trans('Image invalide.', [], $domain);
    }

    /**
     * @param \Symfony\Component\HttpFoundation\File\UploadedFile $file
     *
     * @return array<string, mixed>
     */
    private function fileToArray($file): array
    {
        return [
            'name' => $file->getClientOriginalName(),
            'type' => $file->getClientMimeType(),
            'tmp_name' => $file->getPathname(),
            'error' => $file->getError(),
            'size' => $file->getSize(),
        ];
    }

    private function renderSlideForm($form, bool $isCreate, ?array $slide = null): Response
    {
        return $this->render('@Modules/mistraldemoslider/views/templates/admin/slide_form.html.twig', [
            'form' => $form->createView(),
            'is_create' => $isCreate,
            'slide' => $slide,
            'cancel_url' => $this->generateUrl('admin_mistraldemoslider_configure'),
            'enableSidebar' => true,
            'layoutTitle' => $isCreate
                ? $this->trans('Nouvelle slide', [], 'Modules.Mistraldemoslider.Admin')
                : $this->trans('Modifier la slide', [], 'Modules.Mistraldemoslider.Admin'),
        ]);
    }
}
