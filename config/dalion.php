<?php

return [
    'url' => rtrim((string) env('DALION_ODATA_URL', ''), '/'),
    'user' => (string) env('DALION_ODATA_USER', ''),
    'password' => (string) env('DALION_ODATA_PASSWORD', ''),
    'timeout' => (int) env('DALION_ODATA_TIMEOUT', 60),

    // Panel administrator. An empty password blocks login.
    'admin' => [
        'login' => (string) env('ADMIN_LOGIN', ''),
        'password' => (string) env('ADMIN_PASSWORD', ''),
    ],

    'history_from' => env('DALION_HISTORY_FROM', now()->startOfYear()->toDateString()),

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
