<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\EventListener\DataContainer;

use Contao\Config;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Koertho\SermonsBundle\Contao\SermonVisibility;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsCallback(table: 'tl_sermon', target: 'list.label.label')]
final readonly class SermonLabelListener
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(array $row): string
    {
        $date = '';

        if (!empty($row['date'])) {
            $date = date((string) Config::get('dateFormat'), (int) $row['date']);
        }

        $visibility = SermonVisibility::tryFrom((string) ($row['visibility'] ?? ''));

        $meta = array_filter([
            $date,
            $visibility?->label()->trans($this->translator) ?? (string) ($row['visibility'] ?? ''),
            !empty($row['published']) ? 'veröffentlicht' : 'unveröffentlicht',
        ]);

        return sprintf(
            '%s <span class="tl_gray">[%s]</span>',
            $row['title'],
            implode(' | ', $meta),
        );
    }
}
