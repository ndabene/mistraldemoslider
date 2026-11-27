<?php
/**
 * MIT License — Copyright © 2026 Nicolas Dabène
 * SPDX-License-Identifier: MIT
 *
 * Ne pas utiliser en production. Ceci est expérimental.
 */

declare(strict_types=1);

namespace PrestaShop\Module\Mistraldemoslider\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Formulaire de création / édition d'une slide.
 *
 * - image : upload local JPEG/PNG, 5 Mio max (validation fine côté serveur
 *   dans SlideImageService) ;
 * - un champ titre et un champ alt par langue active de la boutique ;
 * - alt obligatoire dans la langue par défaut de la boutique ;
 * - url facultative, 2048 caractères max ;
 * - les champs texte sont tronqués des espaces extérieurs (trim) et limités
 *   (160 / 250 / 2048) — la validation serveur reste authoritative.
 *
 * La protection CSRF est celle du composant Form (jeton de session).
 */
class SlideType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var array<int, array{id_lang: int, name: string, locale: string}> $languages */
        $languages = $options['languages'];
        $defaultLangId = (int) $options['default_lang_id'];
        $isCreate = (bool) $options['is_create'];

        $builder->add('image', FileType::class, [
            'label' => 'Image',
            'required' => $isCreate,
            'mapped' => false,
            'constraints' => [
                new File([
                    'maxSize' => '5M',
                    'mimeTypes' => ['image/jpeg', 'image/png'],
                    'maxSizeMessage' => 'file_too_large',
                    'mimeTypesMessage' => 'mime_not_allowed',
                ]),
            ],
        ]);

        $builder->add('url', TextType::class, [
            'label' => 'URL (facultative)',
            'required' => false,
            'trim' => true,
            'constraints' => [new Length(['max' => 2048, 'maxMessage' => 'url_too_long'])],
        ]);

        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $isDefault = $idLang === $defaultLangId;
            $builder->add('title_' . $idLang, TextType::class, [
                'label' => 'Titre (%language%)',
                'label_translation_parameters' => ['%language%' => $lang['name']],
                'required' => false,
                'trim' => true,
                'constraints' => [new Length(['max' => 160, 'maxMessage' => 'title_too_long'])],
            ]);
            $altConstraints = [new Length(['max' => 250, 'maxMessage' => 'alt_too_long'])];
            if ($isDefault) {
                $altConstraints[] = new NotBlank(['message' => 'alt_required_default_lang']);
            }
            $builder->add('alt_' . $idLang, TextType::class, [
                'label' => 'Texte alternatif (%language%)',
                'label_translation_parameters' => ['%language%' => $lang['name']],
                'required' => $isDefault,
                'trim' => true,
                'constraints' => $altConstraints,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'languages' => [],
            'default_lang_id' => null,
            'is_create' => true,
            'data_class' => null,
            'translation_domain' => 'Modules.Mistraldemoslider.Admin',
        ]);
        $resolver->setAllowedTypes('languages', 'array');
        $resolver->setAllowedTypes('default_lang_id', ['null', 'int']);
        $resolver->setAllowedTypes('is_create', 'bool');
    }

    public function getBlockPrefix(): string
    {
        return 'mistraldemoslider_slide';
    }
}
