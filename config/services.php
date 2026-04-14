<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Koertho\SermonsBundle\EventListener\DataContainer\SermonDefaultsListener;
use Koertho\SermonsBundle\Import\WordpressWxrImporter;

return function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->load(
            'Koertho\\SermonsBundle\\',
            '../src/{Command,EventListener,Import}'
        );

    $services
        ->set(SermonDefaultsListener::class)
        ->arg('$defaultVisibility', param('koertho_sermons.default_visibility'));

    $services
        ->set(WordpressWxrImporter::class)
        ->arg('$filesStorage', service('contao.filesystem.virtual.files'));
};
