<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Doctrine\DBAL\Connection;

final readonly class SermonOptionsListener
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[AsCallback(table: 'tl_sermon', target: 'fields.speakers.options')]
    public function getSpeakerOptions(): array
    {
        return $this->fetchOptions('tl_sermon_speaker', 'name');
    }

    #[AsCallback(table: 'tl_sermon', target: 'fields.series.options')]
    public function getSeriesOptions(): array
    {
        return $this->fetchOptions('tl_sermon_series', 'title');
    }

    #[AsCallback(table: 'tl_sermon', target: 'fields.type.options')]
    public function getTypeOptions(): array
    {
        return $this->fetchOptions('tl_sermon_type', 'name');
    }

    private function fetchOptions(string $table, string $labelField): array
    {
        $options = [];
        $query = sprintf('SELECT id, %s AS label FROM %s ORDER BY %s ASC', $labelField, $table, $labelField);
        $rows = $this->connection->fetchAllAssociative($query);

        foreach ($rows as $row) {
            $options[(int) $row['id']] = (string) $row['label'];
        }

        return $options;
    }
}
