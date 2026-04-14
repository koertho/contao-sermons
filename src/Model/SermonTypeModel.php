<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Model;

use Contao\Model;

/**
 * @property int         $id
 * @property int         $tstamp
 * @property string      $name
 * @property string      $alias
 * @property string|null $description
 */
class SermonTypeModel extends Model
{
    protected static string $strTable = 'tl_sermon_type';
}
