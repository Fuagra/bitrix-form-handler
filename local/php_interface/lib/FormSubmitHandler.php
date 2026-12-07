<?php
/* Общий обработчик форм сайта*/

namespace SiteForms;

use Bitrix\Main\Loader;

class FormSubmitHandler
{
    /**
     * Конфигурация форм. IBLOCK_ID резолвится по CODE лениво (см. iblockId()).
     * FIELDS — карта "имя в $_POST" => "код свойства инфоблока" (или null,
     * если поле не сохраняется как отдельное свойство).
     * REQUIRED — какие поля обязательны (проверяются здесь же, независимо
     * от фронтовой валидации — та может быть отключена/обойдена).
     */
    private const CONFIG = [
        'quote_panel' => [
            'iblock' => 'quote_requests', 'event' => 'QUOTE_REQUEST',
            'variant' => 'quote_panel',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'inn' => 'INN',
                'phone' => 'PHONE', 'email' => 'EMAIL', 'industry' => 'INDUSTRY',
                'task' => 'TASK', 'products' => 'PRODUCTS', 'comment' => 'COMMENT',
            ],
            'multi_list' => ['docs' => 'DOCS'],
            'file' => ['attachment' => 'ATTACHMENT'],
            'required' => ['name', 'company', 'phone', 'email', 'industry'],
        ],
        'case_request' => [ // форма на детальной кейса — тот же запрос КП
            'iblock' => 'quote_requests', 'event' => 'QUOTE_REQUEST',
            'variant' => 'case_request',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'inn' => 'INN',
                'phone' => 'PHONE', 'email' => 'EMAIL', 'industry' => 'INDUSTRY',
                'task' => 'TASK', 'products' => 'PRODUCTS', 'comment' => 'COMMENT',
            ],
            'file' => ['attachment' => 'ATTACHMENT'],
            'required' => ['name', 'company', 'phone', 'email', 'industry', 'task'],
        ],
        'quote_main' => [ // тот же инфоблок/событие, отдельный вариант формы
            'iblock' => 'quote_requests', 'event' => 'QUOTE_REQUEST',
            'variant' => 'quote_main',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'inn' => 'INN',
                'phone' => 'PHONE', 'email' => 'EMAIL', 'industry' => 'INDUSTRY',
                'task' => 'TASK', 'products' => 'PRODUCTS', 'comment' => 'COMMENT',
            ],
            'multi_list' => ['docs' => 'DOCS'],
            'file' => ['attachment' => 'ATTACHMENT'],
            'required' => ['name', 'company', 'phone', 'email', 'industry'],
        ],
        'contact' => [
            'iblock' => 'feedback', 'event' => 'FEEDBACK_FORM',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'phone' => 'PHONE',
                'email' => 'EMAIL', 'message' => 'MESSAGE',
            ],
            'single_list' => ['topic' => 'TOPIC'],
            'required' => ['name', 'phone', 'message'],
        ],
        'documents_request' => [
            'iblock' => 'doc_requests', 'event' => 'DOC_REQUEST',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'phone' => 'PHONE',
                'email' => 'EMAIL', 'products' => 'PRODUCTS',
            ],
            'multi_list' => ['docs' => 'DOCS'],
            'required' => ['name', 'company', 'email', 'products'],
        ],
        'lab_consult' => [
            'iblock' => 'lab_consultations', 'event' => 'LAB_CONSULT_REQUEST',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'phone' => 'PHONE',
                'email' => 'EMAIL', 'task' => 'TASK', 'comment' => 'COMMENT',
            ],
            'required' => ['name', 'phone', 'task'],
        ],
        'tech_selection' => [ // подбор технолога, страница «Задачи»
            'iblock' => 'tech_selections', 'event' => 'TECH_SELECTION_REQUEST',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'inn' => 'INN',
                'phone' => 'PHONE', 'email' => 'EMAIL', 'industry' => 'INDUSTRY',
                'object' => 'OBJECT', 'soil' => 'SOIL', 'comment' => 'COMMENT',
            ],
            'file' => ['attachment' => 'ATTACHMENT'],
            // компания и e-mail не обязательны: форма для быстрого входа,
            // технологу хватает имени, телефона и объекта мойки
            'required' => ['name', 'phone', 'object'],
        ],
        'partner_request' => [
            'iblock' => 'partner_requests', 'event' => 'PARTNER_REQUEST',
            'fields' => [
                'name' => null, 'company' => 'COMPANY', 'phone' => 'PHONE',
                'email' => 'EMAIL', 'region' => 'REGION', 'comment' => 'COMMENT',
            ],
            'single_list' => ['type' => 'PARTNER_TYPE'],
            'required' => ['name', 'company', 'phone', 'email'],
        ],
    ];

    private static array $iblockIdCache = [];

    /**
     * Точка входа. $post — обычно $_POST, $files — обычно $_FILES.
     * Возвращает массив для json_encode.
     */
    public static function handle(string $formType, array $post, array $files = []): array
    {
        if (!Loader::includeModule('iblock')) {
            return self::fail([], 'Модуль iblock недоступен.');
        }
        $cfg = self::CONFIG[$formType] ?? null;
        if (!$cfg) {
            return self::fail([], 'Неизвестный тип формы.');
        }

        // honeypot: скрытое поле, которое боты заполняют, а люди — нет
        if (!empty($post['website'])) {
            return self::ok('Спасибо! Заявка отправлена.'); // тихо игнорируем, но не палим бота
        }

        $errors = self::validate($post, $cfg);
        if ($errors) {
            return self::fail($errors, 'Проверьте правильность заполнения формы.');
        }

        $iblockId = self::iblockId($cfg['iblock']);
        if (!$iblockId) {
            return self::fail([], 'Форма временно недоступна, попробуйте позже.');
        }

        $props = self::buildProperties($iblockId, $post, $files, $cfg);
        $name = trim((string)($post['name'] ?? 'Без имени'));

        $el = new \CIBlockElement;
        $elementId = $el->Add([
            'IBLOCK_ID'        => $iblockId,
            'NAME'             => $name,
            'ACTIVE'           => 'Y',
            'PROPERTY_VALUES'  => $props,
        ]);

        if (!$elementId) {
            return self::fail([], 'Не удалось сохранить заявку: ' . $el->LAST_ERROR);
        }

        self::sendEvent($cfg['event'], $post, $iblockId, $elementId, $cfg);

        /*
         * Номер заявки отдаём наружу: в панели запроса КП есть место под
         * «Заявка № …», и раньше оно оставалось пустым — фронт номера не знал.
         * Берём ID созданного элемента, а не случайную строку: по нему
         * менеджер сразу находит заявку в админке.
         */
        return self::ok(
            'Спасибо! Мы получили заявку и скоро свяжемся с вами.',
            self::leadNumber($elementId)
        );
    }

    private static function iblockId(string $code): int
    {
        if (isset(self::$iblockIdCache[$code])) return self::$iblockIdCache[$code];
        $row = \CIBlock::GetList([], ['CODE' => $code, 'CHECK_PERMISSIONS' => 'N'])->Fetch();
        return self::$iblockIdCache[$code] = $row ? (int)$row['ID'] : 0;
    }

    /** Простая серверная валидация — независимый бэкап от фронтовой. */
    private static function validate(array $post, array $cfg): array
    {
        $errors = [];
        foreach ($cfg['required'] as $field) {
            $val = $post[$field] ?? '';
            if (is_array($val) ? empty($val) : trim((string)$val) === '') {
                $errors[$field] = 'Обязательное поле';
            }
        }
        if (!empty($post['email']) && !filter_var($post['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Введите корректный e-mail';
        }
        if (!empty($post['phone'])) {
            $digits = preg_replace('/\D+/', '', $post['phone']);
            if (mb_strlen($digits) < 10) {
                $errors['phone'] = 'Введите корректный номер телефона';
            }
        }
        if (empty($post['consent'])) {
            $errors['consent'] = 'Необходимо согласие на обработку персональных данных';
        }
        return $errors;
    }

    /** Собирает PROPERTY_VALUES для CIBlockElement::Add из конфигурации формы. */
    private static function buildProperties(int $iblockId, array $post, array $files, array $cfg): array
    {
        $props = [];

        foreach ($cfg['fields'] as $postKey => $propCode) {
            if ($propCode === null) continue; // например name — уходит в NAME элемента, не в свойство
            if (isset($post[$postKey]) && $post[$postKey] !== '') {
                $props[$propCode] = trim((string)$post[$postKey]);
            }
        }

        // одиночный список (select) — резолв ID значения по тексту
        foreach ($cfg['single_list'] ?? [] as $postKey => $propCode) {
            if (!empty($post[$postKey])) {
                $enumId = self::resolveEnumId($iblockId, $propCode, (string)$post[$postKey]);
                if ($enumId) $props[$propCode] = $enumId;
            }
        }

        // множественный список (чекбоксы) — резолв ID каждого значения
        foreach ($cfg['multi_list'] ?? [] as $postKey => $propCode) {
            $vals = (array)($post[$postKey] ?? []);
            $ids = [];
            foreach ($vals as $v) {
                $id = self::resolveEnumId($iblockId, $propCode, (string)$v);
                if ($id) $ids[] = $id;
            }
            if ($ids) $props[$propCode] = $ids;
        }

        // файл — передаём как есть, Битрикс сам обработает $_FILES-массив для свойства типа F
        foreach ($cfg['file'] ?? [] as $postKey => $propCode) {
            if (!empty($files[$postKey]['tmp_name'])) {
                $props[$propCode] = $files[$postKey];
            }
        }

        // общие для всех форм
        $props['PHONE']      = $props['PHONE']      ?? trim((string)($post['phone'] ?? ''));
        $props['EMAIL']      = $props['EMAIL']      ?? trim((string)($post['email'] ?? ''));
        $props['SOURCE_URL'] = trim((string)($post['source_url'] ?? ($_SERVER['HTTP_REFERER'] ?? '')));
        $props['CONSENT']    = self::resolveEnumId($iblockId, 'CONSENT', 'Да') ?: false;
        if (isset($cfg['variant'])) {
            $props['FORM_VARIANT'] = $cfg['variant'];
        }

        return array_filter($props, function ($v) { return $v !== false && $v !== null && $v !== ''; });
    }

    private static function resolveEnumId(int $iblockId, string $propCode, string $value): ?int
    {
        static $cache = [];
        $key = "$iblockId:$propCode:$value";
        if (array_key_exists($key, $cache)) return $cache[$key];
        $row = \CIBlockPropertyEnum::GetList(
            [], ['IBLOCK_ID' => $iblockId, 'CODE' => $propCode, 'VALUE' => $value]
        )->Fetch();
        return $cache[$key] = $row ? (int)$row['ID'] : null;
    }

    /** Отправка почтового события со всеми плейсхолдерами, какие может понадобиться шаблону. */
    private static function sendEvent(string $eventName, array $post, int $iblockId, int $elementId, array $cfg): void
    {
        $adminLink = '/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=' . $iblockId . '&type=forms&ID=' . $elementId;

        $fields = [
            'NAME'         => (string)($post['name'] ?? ''),
            'COMPANY'      => (string)($post['company'] ?? ''),
            'PHONE'        => (string)($post['phone'] ?? ''),
            'EMAIL'        => (string)($post['email'] ?? ''),
            'INN'          => (string)($post['inn'] ?? ''),
            'INDUSTRY'     => (string)($post['industry'] ?? ''),
            'TASK'         => (string)($post['task'] ?? ''),
            'OBJECT'       => (string)($post['object'] ?? ''),
            'SOIL'         => (string)($post['soil'] ?? ''),
            'PRODUCTS'     => (string)($post['products'] ?? ''),
            'DOCS'         => implode(', ', (array)($post['docs'] ?? [])),
            'COMMENT'      => (string)($post['comment'] ?? ''),
            'MESSAGE'      => (string)($post['message'] ?? ''),
            'TOPIC'        => (string)($post['topic'] ?? ''),
            'REGION'       => (string)($post['region'] ?? ''),
            'TYPE'         => (string)($post['type'] ?? ''),
            'ATTACHMENT_LINK' => '', // при необходимости заполнить ссылкой после сохранения файла
            'SOURCE_URL'   => (string)($post['source_url'] ?? ($_SERVER['HTTP_REFERER'] ?? '')),
            'ADMIN_LINK'   => (self::isHttps() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . $adminLink,

            // в шаблонах писем в поле «Кому» стоит #MANAGER_EMAIL#
            'MANAGER_EMAIL' => self::managerEmail(),
        ];

        \CEvent::Send($eventName, 's1', $fields, 'Y', '');
    }

    /**
     * Адрес, на который уходят заявки: настройка UF_SEND_MAIL модуля
     * askaron.settings — там же, где остальные контакты сайта.
     *
     * Фолбэк нужен, чтобы незаполненная настройка не отправляла письма
     * в пустоту: заявка в инфоблоке есть, а уведомления нет, и пропажу
     * замечают не сразу.
     */
    private static function managerEmail(): string
    {
        if (class_exists('\Bitrix\Main\Config\Option')) {
            $email = trim((string)\Bitrix\Main\Config\Option::get('askaron.settings', 'UF_SEND_MAIL'));
            if ($email !== '') return $email;

            $email = trim((string)\Bitrix\Main\Config\Option::get('askaron.settings', 'UF_EMAIL'));
            if ($email !== '') return $email;
        }

        $site = \CSite::GetByID(SITE_ID)->Fetch();
        return trim((string)($site['EMAIL'] ?? ''));
    }

    private static function isHttps(): bool
    {
        return ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') == 443;
    }

    /** Человекочитаемый номер заявки из ID элемента: 121 → HX-000121. */
    private static function leadNumber(int $elementId): string
    {
        return 'HX-' . str_pad((string)$elementId, 6, '0', STR_PAD_LEFT);
    }

    private static function ok(string $message, string $number = ''): array
    {
        $out = ['success' => true, 'message' => $message];
        if ($number !== '') $out['number'] = $number;
        return $out;
    }

    private static function fail(array $errors, string $message): array
    {
        return ['success' => false, 'errors' => $errors, 'message' => $message];
    }
}
