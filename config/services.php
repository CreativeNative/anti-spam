<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Tmi\AntiSpam\Form\Extension\HoneypotTypeExtension;
use Tmi\AntiSpam\Service\SpamGuard;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    // Pure detector — no dependencies.
    $services->set(SpamGuard::class);

    // Autoconfigured as a form.type_extension (AbstractTypeExtension).
    $services->set(HoneypotTypeExtension::class);
};
