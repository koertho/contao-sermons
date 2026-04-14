<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Koertho\SermonsBundle\Contao\SermonVisibility;

#[AsCallback(table: 'tl_sermon', target: 'config.onload')]
final readonly class SermonDefaultsListener
{
    public function __construct(
        private string $defaultVisibility,
    ) {
    }

    public function __invoke(): void
    {
        $visibility = SermonVisibility::tryFrom($this->defaultVisibility) ?? SermonVisibility::public;

        $GLOBALS['TL_DCA']['tl_sermon']['fields']['visibility']['default'] = $visibility->value;
    }
}
