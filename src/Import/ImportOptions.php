<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Import;

use Koertho\SermonsBundle\Contao\SermonVisibility;

final readonly class ImportOptions
{
    public function __construct(
        public bool $reset,
        public bool $dryRun,
        public bool $importMedia,
        public string $audioDir,
        public string $videoDir,
        public string $attachmentDir,
        public string $imageDir,
        public SermonVisibility $defaultVisibility,
    ) {
    }
}
