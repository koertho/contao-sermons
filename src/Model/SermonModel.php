<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Model;

use Contao\Model;

/**
 * @property int         $id
 * @property int         $tstamp
 * @property string      $title
 * @property string      $alias
 * @property int         $date
 * @property string|null $description
 * @property string      $videoUrl
 * @property string|null $mediaFiles
 * @property string|null $attachments
 * @property string|null $image
 * @property string|null $speakers
 * @property int         $series
 * @property int         $type
 * @property string      $visibility
 * @property bool        $published
 */
class SermonModel extends Model
{
    protected static string $strTable = 'tl_sermon';
}
