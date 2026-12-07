<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arComponentParameters = [
    'GROUPS' => [],
    'PARAMETERS' => [
        'INDUSTRY_IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'Инфоблок отраслей',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'PRIVACY_URL' => [
            'PARENT' => 'BASE',
            'NAME' => 'Ссылка на политику конфиденциальности',
            'TYPE' => 'STRING',
            'DEFAULT' => '/privacy/',
        ],
        'CACHE_TIME' => ['DEFAULT' => 3600],
    ],
];
