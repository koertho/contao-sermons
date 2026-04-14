<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Model;

use Contao\Model;

/**
 * @property int    $id
 * @property int    $tstamp
 * @property string $name
 * @property string $alias
 * @property int    $member
 */
class SermonSpeakerModel extends Model
{
    protected static string $strTable = 'tl_sermon_speaker';
}
