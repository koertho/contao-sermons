<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Koertho\SermonsBundle\Contao\SermonVisibility;

$GLOBALS['TL_DCA']['tl_sermon'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'enableVersioning' => true,
        'markAsCopy' => 'title',
        'switchToEdit' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'tstamp' => 'index',
                'alias' => 'index',
                'date' => 'index',
                'series' => 'index',
                'type' => 'index',
                'published' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['date DESC', 'title ASC'],
            'panelLayout' => 'search,filter,sort,limit',
            'defaultSearchField' => 'title',
        ],
        'label' => [
            'fields' => ['title'],
            'format' => '%s',
        ],
        'global_operations' => [
            'speakers' => [
                'label' => &$GLOBALS['TL_LANG']['tl_sermon']['speakersTable'],
                'href' => 'table=tl_sermon_speaker',
                'icon' => 'member.svg',
                'showInHeader' => true,
            ],
            'series' => [
                'label' => &$GLOBALS['TL_LANG']['tl_sermon']['seriesTable'],
                'href' => 'table=tl_sermon_series',
                'icon' => 'folders.svg',
                'showInHeader' => true,
            ],
            'types' => [
                'label' => &$GLOBALS['TL_LANG']['tl_sermon']['typesTable'],
                'href' => 'table=tl_sermon_type',
                'icon' => 'group.svg',
                'showInHeader' => true,
            ],
            'all' => [
                'label' => &$GLOBALS['TL_LANG']['MSC']['all'],
                'href' => 'act=select',
                'class' => 'header_edit_all',
                'attributes' => 'data-action="contao--scroll-offset#store"',
            ],
        ],
        'operations' => [
            'edit',
            'copy',
            'delete',
            'toggle' => [
                'href' => 'act=toggle&amp;field=published',
                'icon' => 'visible.svg',
                'primary' => true,
                'showInHeader' => true,
            ],
            'show',
            'versions',
        ],
    ],
    'palettes' => [
        'default' => '{title_legend},title,alias,date,published;{description_legend},description;{media_legend},videoUrl,mediaFiles,attachments,image;{relations_legend},speakers,series,type;{access_legend},visibility',
    ],
    'fields' => [
        'id' => [
            'sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true],
        ],
        'tstamp' => [
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'title' => [
            'search' => true,
            'sorting' => true,
            'flag' => DataContainer::SORT_INITIAL_LETTER_ASC,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'basicEntities' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'alias' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'alias', 'unique' => true, 'maxlength' => 255, 'doNotCopy' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => '', 'platformOptions' => ['collation' => 'ascii_bin']],
        ],
        'date' => [
            'default' => time(),
            'sorting' => true,
            'flag' => DataContainer::SORT_MONTH_DESC,
            'filter' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'mandatory' => true, 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'description' => [
            'search' => true,
            'inputType' => 'textarea',
            'eval' => ['rte' => 'tinyMCE', 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],
        'videoUrl' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'url', 'maxlength' => 2048, 'decodeEntities' => true, 'dcaPicker' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'string', 'length' => 2048, 'default' => ''],
        ],
        'mediaFiles' => [
            'inputType' => 'fileTree',
            'eval' => ['multiple' => true, 'fieldType' => 'checkbox', 'filesOnly' => true, 'isSortable' => true, 'extensions' => 'mp3,m4a,wav,ogg,mp4,m4v,webm,ogv,mov', 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
        ],
        'attachments' => [
            'inputType' => 'fileTree',
            'eval' => ['multiple' => true, 'fieldType' => 'checkbox', 'filesOnly' => true, 'isSortable' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
        ],
        'image' => [
            'inputType' => 'fileTree',
            'eval' => ['filesOnly' => true, 'fieldType' => 'radio', 'extensions' => '%contao.image.valid_extensions%', 'tl_class' => 'clr'],
            'sql' => ['type' => 'binary', 'length' => 16, 'notnull' => false],
        ],
        'speakers' => [
            'inputType' => 'select',
            'eval' => ['multiple' => true, 'chosen' => true, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
        ],
        'series' => [
            'filter' => true,
            'inputType' => 'select',
            'foreignKey' => 'tl_sermon_series.title',
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
        ],
        'type' => [
            'filter' => true,
            'inputType' => 'select',
            'foreignKey' => 'tl_sermon_type.name',
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
        ],
        'visibility' => [
            'filter' => true,
            'inputType' => 'select',
            'enum' => SermonVisibility::class,
            'eval' => ['mandatory' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => 'public', 'platformOptions' => ['collation' => 'ascii_bin']],
        ],
        'published' => [
            'toggle' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50 m12'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
    ],
];
