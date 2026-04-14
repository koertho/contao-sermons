<?php

declare(strict_types=1);

use Koertho\SermonsBundle\Model\SermonModel;
use Koertho\SermonsBundle\Model\SermonSeriesModel;
use Koertho\SermonsBundle\Model\SermonSpeakerModel;
use Koertho\SermonsBundle\Model\SermonTypeModel;

$GLOBALS['BE_MOD']['content']['sermons'] = [
    'tables' => [
        'tl_sermon',
        'tl_sermon_speaker',
        'tl_sermon_series',
        'tl_sermon_type',
    ],
];

$GLOBALS['TL_MODELS']['tl_sermon'] = SermonModel::class;
$GLOBALS['TL_MODELS']['tl_sermon_speaker'] = SermonSpeakerModel::class;
$GLOBALS['TL_MODELS']['tl_sermon_series'] = SermonSeriesModel::class;
$GLOBALS['TL_MODELS']['tl_sermon_type'] = SermonTypeModel::class;
