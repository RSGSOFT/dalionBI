<?php

return [
    'url' => rtrim((string) env('DALION_ODATA_URL', ''), '/'),
    'user' => (string) env('DALION_ODATA_USER', ''),
    'password' => (string) env('DALION_ODATA_PASSWORD', ''),
    'timeout' => (int) env('DALION_ODATA_TIMEOUT', 60),

    // Care for the 1C server: after each request the loader rests as long as 1C worked, at least pause_ms and
    // at most 10 seconds (0 = no rest). Requests grow while answers are faster than fast_ms and shrink when
    // they are slower than slow_ms.
    'pause_ms' => (int) env('DALION_ODATA_PAUSE_MS', 300),
    'fast_ms' => 2000,
    'slow_ms' => 10000,

    // Panel administrator. An empty password blocks login.
    'admin' => [
        'login' => (string) env('ADMIN_LOGIN', ''),
        'password' => (string) env('ADMIN_PASSWORD', ''),
    ],

    'history_from' => env('DALION_HISTORY_FROM', '2000-01-01'),

    // Starting set offered on the overview page.
    'recommended' => [
        'Catalog_Фирмы', 'Catalog_Склады', 'Catalog_ТорговыеОбъекты', 'Catalog_Номенклатура',
        'Catalog_Контрагенты', 'Catalog_ДоговорыКонтрагентов', 'Catalog_КатегорииЦен', 'Catalog_ВидыОплаты',
        'Catalog_Сотрудники', 'Catalog_Чеки',
        'Document_ПриходнаяНакладная', 'Document_ВозвратТоваровПоставщику', 'Document_РасходнаяНакладная',
        'Document_ВозвратТоваровОтПокупателя', 'Document_ПеремещениеТоваров', 'Document_СписаниеТоваров',
        'Document_ИнвентаризацияТовара',
        'AccumulationRegister_Продажи', 'AccumulationRegister_Закупки', 'AccumulationRegister_ОстаткиНоменклатуры',
        'InformationRegister_ЦеныНоменклатуры', 'InformationRegister_КатегорииЦенСкладов',
    ],
];
