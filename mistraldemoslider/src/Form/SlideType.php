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
            // Le sélecteur de fichiers ne propose que les formats autorisés.
            'attr' => ['accept' => 'image/jpeg,image/png,.jpg,.jpeg,.png'],
            'help' => $isCreate
                ? 'JPEG ou PNG, 5 Mio maximum, entre 1 et 4096 px par axe, 8 000 000 pixels maximum. L’image est réencodée par le serveur.'
                : 'JPEG ou PNG, 5 Mio maximum, entre 1 et 4096 px par axe, 8 000 000 pixels maximum. Laisser vide pour conserver l’image actuelle.',
            'constraints' => [
                new File([
                    'maxSize' => '5M',
                    // Double vérification standard PrestaShop : extension du nom
                    // client + type MIME réel du contenu (finfo côté serveur).
                    // Messages par défaut de Symfony : traduits en FR par le
                    // catalogue "validators" du core (les messages custom d'un
                    // module ne sont pas chargés dans ce domaine).
                    'extensions' => ['jpg', 'jpeg', 'png'],
                    'mimeTypes' => ['image/jpeg', 'image/png'],
                ]),
            ],
        ]);

        $builder->add('url', TextType::class, [
            'label' => 'URL (facultative)',
            'required' => false,
            'trim' => true,
            'help' => 'Facultative : chemin relatif commençant par « / » (ex. /promotions) ou URL absolue https://… . Vide = image sans lien.',
            'constraints' => [new Length(['max' => 2048])],
        ]);

        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $isDefault = $idLang === $defaultLangId;
            $builder->add('title_' . $idLang, TextType::class, [
                'label' => 'Titre (%language%)',
                'label_translation_parameters' => ['%language%' => $lang['name']],
                'required' => false,
                'trim' => true,
                'constraints' => [new Length(['max' => 160])],
            ]);
            $altConstraints = [new Length(['max' => 250])];
            if ($isDefault) {
                $altConstraints[] = new NotBlank();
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
