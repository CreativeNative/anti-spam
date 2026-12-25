<?php

declare(strict_types=1);

namespace Tmi\AntiSpam\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Tmi\AntiSpam\HoneypotFields;

/**
 * Opt-in form-type extension that injects the three hidden anti-spam signal
 * fields into any form that sets `honeypot => true`. All three are `mapped:false`
 * so they never reach the bound DTO/entity.
 *
 * The fields are read back by the controller and passed to
 * {@see \Tmi\AntiSpam\Service\SpamGuard::detect()}. The JS controller
 * (assets/controllers/antispam_controller.js) populates LOADED_AT and JS_TOKEN.
 *
 * Replaces the per-form copy-pasted honeypot blocks — set `honeypot => true`
 * in the form's configureOptions defaults instead.
 */
final class HoneypotTypeExtension extends AbstractTypeExtension
{
    #[\Override]
    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('honeypot', false);
        $resolver->setAllowedTypes('honeypot', 'bool');
    }

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (true !== $options['honeypot']) {
            return;
        }

        $builder
            ->add(HoneypotFields::WEBSITE, TextType::class, [
                'mapped'   => false,
                'required' => false,
                'label'    => false,
                'attr'     => ['autocomplete' => 'off', 'tabindex' => '-1', 'aria-hidden' => 'true'],
            ])
            ->add(HoneypotFields::LOADED_AT, HiddenType::class, [
                'mapped'   => false,
                'required' => false,
                'data'     => '',
            ])
            ->add(HoneypotFields::JS_TOKEN, HiddenType::class, [
                'mapped'   => false,
                'required' => false,
                'data'     => '',
            ]);
    }
}
