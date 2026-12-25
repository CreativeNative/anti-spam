<?php

declare(strict_types=1);

namespace Tmi\AntiSpam;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * tmi/anti-spam — framework-light, presentation-free anti-spam primitives.
 *
 * Registers:
 *  - {@see Service\SpamGuard} — honeypot + timestamp + JS-token detector
 *  - {@see Form\Extension\HoneypotTypeExtension} — opt-in form-type
 *    extension that injects the three hidden spam-signal fields into any form
 *    that sets `honeypot => true`.
 *
 * Carries NO entities, templates, translations or routes (sale-detachable by design).
 */
final class TmiAntiSpamBundle extends AbstractBundle
{
    /**
     * @param array<array-key, mixed> $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import(\dirname(__DIR__).'/config/services.php');
    }
}
