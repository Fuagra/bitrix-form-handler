<?php
/**
 * ============================================================================
 *  Формы сайта — панель запроса КП (siteforms:quote.panel)
 * ----------------------------------------------------------------------------
 *  Путь: /local/components/siteforms/quote.panel/component.php
 *
 *  Выезжающая панель с формой подбора. Подключается ОДИН раз в footer.php —
 *  тогда она доступна на всех страницах сайта.
 *
 *  ЗАЧЕМ ЭТО НУЖНО.
 *  В scripts.js вёрстки уже есть логика: клик по ссылке, оканчивающейся на
 *  #quote-form, открывает панель, если на текущей странице формы нет
 *  (см. обработчик a[href$="#quote-form"]). Но openPanel() начинается с
 *  `if (!panel) return;` — без разметки панели он молча ничего не делает.
 *  Разметка в вёрстке лежала ПОСЛЕ </footer>, то есть относится к «обвязке»
 *  сайта и в контент страниц не попадала. Этот компонент её и даёт.
 *
 *  Поля формы соответствуют инфоблоку quote_requests и обработчику
 *  \SiteForms\FormSubmitHandler (form_type = quote_panel).
 *
 *  Параметры:
 *    INDUSTRY_IBLOCK_ID — инфоблок отраслей для выпадающего списка
 *                         (по умолчанию резолвится по коду industries)
 *    PRIVACY_URL        — ссылка на политику конфиденциальности
 * ============================================================================
 */

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock')) {
    ShowError('Модуль iblock не подключён');
    return;
}

$arParams['INDUSTRY_IBLOCK_ID'] = (int)($arParams['INDUSTRY_IBLOCK_ID'] ?? 0);
$arParams['PRIVACY_URL'] = (string)($arParams['PRIVACY_URL'] ?? '') ?: '/privacy/';
$arParams['CACHE_TIME'] = isset($arParams['CACHE_TIME']) ? (int)$arParams['CACHE_TIME'] : 3600;

if ($this->startResultCache(false, [$arParams['INDUSTRY_IBLOCK_ID']])) {

    $iblockId = $arParams['INDUSTRY_IBLOCK_ID'];
    if (!$iblockId) {
        $row = CIBlock::GetList([], ['CODE' => 'industries', 'CHECK_PERMISSIONS' => 'N'])->Fetch();
        $iblockId = $row ? (int)$row['ID'] : 0;
    }

    // Отрасли для выпадающего списка — из инфоблока, а не хардкодом в разметке:
    // список отраслей уже ведётся в админке, дублировать его в форме незачем.
    $industries = [];
    if ($iblockId) {
        $rs = CIBlockElement::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'NAME']
        );
        while ($row = $rs->Fetch()) {
            $industries[] = $row['NAME'];
        }
    }
    $arResult['INDUSTRIES'] = $industries;

    /*
     * Типы документов берём из самого свойства DOCS инфоблока quote_requests,
     * а не списком в коде.
     *
     * Причина: обработчик формы сопоставляет присланные значения со списком
     * этого свойства. Если в форме окажется вариант, которого в свойстве нет,
     * он молча не сохранится — заявка придёт без него, и никто не заметит.
     * Раньше список был зашит здесь и уже разошёлся с формой на главной:
     * там пять пунктов, включая «Технические условия», а тут было четыре.
     */
    $docTypes = [];

    $formsIblock = CIBlock::GetList([], ['CODE' => 'quote_requests', 'CHECK_PERMISSIONS' => 'N'])->Fetch();
    if ($formsIblock) {
        $rsEnum = CIBlockPropertyEnum::GetList(
            ['SORT' => 'ASC', 'VALUE' => 'ASC'],
            ['IBLOCK_ID' => (int)$formsIblock['ID'], 'CODE' => 'DOCS']
        );
        while ($enum = $rsEnum->Fetch()) {
            $docTypes[] = $enum['VALUE'];
        }
    }

    // Свойства нет или оно пустое — показываем базовый набор, чтобы форма
    // не осталась без блока документов
    if (!$docTypes) {
        $docTypes = [
            'Технические описания',
            'Паспорта безопасности',
            'Декларации / сертификаты',
            'Инструкции по применению',
            'Технические условия',
        ];
    }

    $arResult['DOC_TYPES'] = $docTypes;

    $arResult['PRIVACY_URL'] = $arParams['PRIVACY_URL'];

    $this->includeComponentTemplate();
}
