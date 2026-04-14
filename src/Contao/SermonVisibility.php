<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Contao;

use Contao\CoreBundle\Translation\TranslatableLabelInterface;
use Symfony\Component\Translation\TranslatableMessage;

enum SermonVisibility: string implements TranslatableLabelInterface
{
    case public = 'public';
    case member = 'member';

    public function label(): TranslatableMessage
    {
        return new TranslatableMessage('tl_sermon.visibilityLabel.'.$this->value, [], 'contao_tl_sermon');
    }
}
