<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Model;

use Contao\Model;

/**
 * @property int         $id
 * @property int         $tstamp
 * @property string      $title
 * @property string      $alias
 * @property string|null $description
 * @property string|null $image
 */
class SermonSeriesModel extends Model
{
    protected static string $strTable = 'tl_sermon_series';
}
