<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle;

use Koertho\SermonsBundle\Contao\SermonVisibility;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class KoerthoSermonsBundle extends AbstractBundle
{
    #[\Override]
    public function getPath(): string
    {
        return dirname(__DIR__);
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->enumNode('default_visibility')
                    ->values(array_map(static fn (SermonVisibility $visibility): string => $visibility->value, SermonVisibility::cases()))
                    ->defaultValue(SermonVisibility::public->value)
                ->end()
            ->end()
        ;
    }

    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('koertho_sermons.default_visibility', $config['default_visibility'])
        ;

        $container->import('../config/services.php');
    }
}
