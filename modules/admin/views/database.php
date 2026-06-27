<?php
$langCode = $currentLang ?? 'en';
$adminActivePage = 'database';
$tr = static function (array $map) use ($langCode): string {
    return (string)($map[$langCode] ?? $map['en'] ?? reset($map) ?? '');
};

$siteDb = $config['siteDB'] ?? [];
$skinsDb = $config['DB'] ?? [];
$levelRanksDb = $config['levelranks'] ?? [];
$adminSystemDb = $config['adminsystem'] ?? [];
$vipDb = $config['vip'] ?? [];
$iksAdminDb = $config['iksadmin'] ?? [];
$iksAdminNewDb = $config['iksadminnew'] ?? [];

$normalizeProfiles = static function (array $entry, string $type, string $fallbackLabel) {
    $profiles = [];
    if (!empty($entry['profiles']) && is_array($entry['profiles'])) {
        foreach ($entry['profiles'] as $profile) {
            if (!is_array($profile)) {
                continue;
            }
            $item = [
                'id' => preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($profile['id'] ?? '')) ?: ('db_' . substr(md5(json_encode($profile)), 0, 10)),
                'label' => trim((string)($profile['label'] ?? '')) ?: $fallbackLabel,
                'tag' => trim((string)($profile['tag'] ?? '')),
                'host' => trim((string)($profile['host'] ?? 'localhost')) ?: 'localhost',
                'port' => (int)($profile['port'] ?? 3306) ?: 3306,
                'database' => trim((string)($profile['database'] ?? '')),
                'user' => trim((string)($profile['user'] ?? '')),
                'password' => (string)($profile['password'] ?? ''),
            ];
            if ($type === 'levelranks') {
                $item['enabled'] = !empty($profile['enabled']);
                $item['table'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($profile['table'] ?? 'lvl_base')) ?: 'lvl_base';
            }
            if ($type === 'adminsystem') {
                $item['enabled'] = !empty($profile['enabled']);
                $item['prefix'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($profile['prefix'] ?? 'as_')) ?: 'as_';
            }
            if ($type === 'vip' || $type === 'iksadmin' || $type === 'iksadminnew') {
                $item['enabled'] = !empty($profile['enabled']);
            }
            $profiles[] = $item;
        }
    }

    if (empty($profiles)) {
        $fallback = [
            'id' => 'primary',
            'label' => $fallbackLabel,
            'tag' => trim((string)($entry['tag'] ?? '')),
            'host' => trim((string)($entry['host'] ?? 'localhost')) ?: 'localhost',
            'port' => (int)($entry['port'] ?? 3306) ?: 3306,
            'database' => trim((string)($entry['database'] ?? '')),
            'user' => trim((string)($entry['user'] ?? '')),
            'password' => (string)($entry['password'] ?? ''),
        ];
        if ($type === 'levelranks') {
            $fallback['enabled'] = !empty($entry['enabled']);
            $fallback['table'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($entry['table'] ?? 'lvl_base')) ?: 'lvl_base';
        }
        if ($type === 'adminsystem') {
            $fallback['enabled'] = !empty($entry['enabled']);
            $fallback['prefix'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($entry['prefix'] ?? 'as_')) ?: 'as_';
        }
        if ($type === 'vip' || $type === 'iksadmin' || $type === 'iksadminnew') {
            $fallback['enabled'] = !empty($entry['enabled']);
        }
        $profiles[] = $fallback;
    }

    $activeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($entry['active_profile_id'] ?? ''));
    $activeProfile = $profiles[0];
    foreach ($profiles as $profile) {
        if ($activeId !== '' && $profile['id'] === $activeId) {
            $activeProfile = $profile;
            break;
        }
    }

    return [
        'profiles' => $profiles,
        'active_id' => $activeProfile['id'] ?? $profiles[0]['id'],
        'active' => $activeProfile,
    ];
};

$skinsProfiles = $normalizeProfiles($skinsDb, 'main', 'Skins Main');
$levelRanksProfiles = $normalizeProfiles($levelRanksDb, 'levelranks', 'LevelRanks Main');
$adminSystemProfiles = $normalizeProfiles($adminSystemDb, 'adminsystem', 'Admin System Main');
$vipProfiles = $normalizeProfiles($vipDb, 'vip', 'VIP Main');
$iksAdminProfiles = $normalizeProfiles($iksAdminDb, 'iksadmin', 'IksAdmin Main');
$iksAdminNewProfiles = $normalizeProfiles($iksAdminNewDb, 'iksadminnew', 'IksAdmin New Main');

$dbCards = [
    'site' => [
        'title' => 'Site DB',
        'subtitle' => $tr([
            'ru' => 'Главная база сайта',
            'uk' => 'Головна база сайту',
            'pl' => 'Główna baza strony',
            'en' => 'Primary website database',
        ]),
        'desc' => $tr([
            'ru' => 'Пользователи, настройки сайта, платежи, навигация и служебные данные.',
            'uk' => 'Користувачі, налаштування сайту, платежі, навігація та службові дані.',
            'pl' => 'Użytkownicy, ustawienia strony, płatności, nawigacja i dane systemowe.',
            'en' => 'Users, website settings, payments, navigation and service data.',
        ]),
        'icon' => 'fas fa-globe',
        'color' => 'blue',
        'single' => true,
        'data' => $siteDb,
    ],
    'main' => [
        'title' => 'Skins DB',
        'subtitle' => $tr([
            'ru' => 'Несколько подключений для WeaponPaints',
            'uk' => 'Кілька підключень для WeaponPaints',
            'pl' => 'Kilka połączeń dla WeaponPaints',
            'en' => 'Multiple WeaponPaints connections',
        ]),
        'desc' => $tr([
            'ru' => 'Можно держать основную, тестовую и резервную базу для скинов, ножей, брелков и стикеров.',
            'uk' => 'Можна тримати основну, тестову та резервну базу для скінів, ножів, брелоків і стікерів.',
            'pl' => 'Możesz trzymać główny, testowy i zapasowy serwer bazy dla skinów, noży, breloków i naklejek.',
            'en' => 'You can keep main, test and backup database servers for skins, knives, keychains and stickers.',
        ]),
        'icon' => 'fas fa-wand-magic-sparkles',
        'color' => 'gold',
        'profiles' => $skinsProfiles,
        'release_url' => 'https://github.com/Nereziel/cs2-WeaponPaints/releases',
    ],
    'levelranks' => [
        'title' => 'LevelRanks DB',
        'subtitle' => $tr([
            'ru' => 'Подключения для рангов и статистики',
            'uk' => 'Підключення для рангів і статистики',
            'pl' => 'Połączenia dla rang i statystyk',
            'en' => 'Connections for ranks and stats',
        ]),
        'desc' => $tr([
            'ru' => 'Можно добавить несколько баз рангов и пометить их тегами вроде Main, Test, EU, Arena.',
            'uk' => 'Можна додати кілька БД рангів і позначити їх тегами на кшталт Main, Test, EU, Arena.',
            'pl' => 'Możesz dodać kilka baz rang i oznaczyć je tagami typu Main, Test, EU, Arena.',
            'en' => 'You can add multiple rank databases and label them with tags like Main, Test, EU or Arena.',
        ]),
        'icon' => 'fas fa-trophy',
        'color' => 'green',
        'profiles' => $levelRanksProfiles,
        'release_url' => 'https://github.com/Pisex/cs2-lvl_ranks/releases/tag/1.2.4',
    ],
    'adminsystem' => [
        'title' => 'Admin System DB',
        'subtitle' => $tr([
            'ru' => 'Подключения для админки и модулей',
            'uk' => 'Підключення для адмінки та модулів',
            'pl' => 'Połączenia dla admin systemu i modułów',
            'en' => 'Connections for admin system and modules',
        ]),
        'desc' => $tr([
            'ru' => 'Отдельные базы для Pisex/cs2-admin_system и будущих модулей. Для каждой можно задать свой тег и prefix.',
            'uk' => 'Окремі БД для Pisex/cs2-admin_system і майбутніх модулів. Для кожної можна задати свій тег і prefix.',
            'pl' => 'Oddzielne bazy dla Pisex/cs2-admin_system i przyszłych modułów. Każda może mieć własny tag i prefix.',
            'en' => 'Separate databases for Pisex/cs2-admin_system and future modules. Each one can have its own tag and prefix.',
        ]),
        'icon' => 'fas fa-user-shield',
        'color' => 'blue',
        'profiles' => $adminSystemProfiles,
        'release_url' => 'https://github.com/Pisex/cs2-admin_system/releases',
    ],
    'vip' => [
        'title' => 'VIP DB',
        'subtitle' => $tr([
            'ru' => 'Отдельная база VIP',
            'uk' => 'Окрема база VIP',
            'pl' => 'Oddzielna baza VIP',
            'en' => 'Separate VIP database',
        ]),
        'desc' => $tr([
            'ru' => 'Используется для cs2-vip-main и таблицы vip_users. Магазин выдаёт VIP именно сюда.',
            'uk' => 'Використовується для cs2-vip-main і таблиці vip_users. Магазин видає VIP саме сюди.',
            'pl' => 'Uzywana dla cs2-vip-main i tabeli vip_users. Sklep nadaje VIP wlasnie tutaj.',
            'en' => 'Used for cs2-vip-main and the vip_users table. The shop writes VIP delivery here.',
        ]),
        'icon' => 'fas fa-crown',
        'color' => 'gold',
        'profiles' => $vipProfiles,
    ],
    'iksadmin' => [
        'title' => 'IksAdmin DB',
        'subtitle' => $tr([
            'ru' => 'Старая база IksAdmin',
            'uk' => 'Стара база IksAdmin',
            'pl' => 'Stara baza IksAdmin',
            'en' => 'Classic IksAdmin database',
        ]),
        'desc' => $tr([
            'ru' => 'Для iks_bans, iks_mutes, iks_gags, iks_admins и iks_groups. Punishment может читать её напрямую.',
            'uk' => 'Для iks_bans, iks_mutes, iks_gags, iks_admins та iks_groups. Punishment може читати її напряму.',
            'pl' => 'Dla iks_bans, iks_mutes, iks_gags, iks_admins i iks_groups. Punishment moze czytac ja bezposrednio.',
            'en' => 'For iks_bans, iks_mutes, iks_gags, iks_admins and iks_groups. Punishment can read it directly.',
        ]),
        'icon' => 'fas fa-user-lock',
        'color' => 'blue',
        'profiles' => $iksAdminProfiles,
    ],
    'iksadminnew' => [
        'title' => 'IksAdmin New DB',
        'subtitle' => $tr([
            'ru' => 'Новая база IksAdmin',
            'uk' => 'Нова база IksAdmin',
            'pl' => 'Nowa baza IksAdmin',
            'en' => 'New IksAdmin database',
        ]),
        'desc' => $tr([
            'ru' => 'Для схемы iks_bans / iks_comms / iks_admins. Оставлена отдельно от классического IksAdmin.',
            'uk' => 'Для схеми iks_bans / iks_comms / iks_admins. Залишена окремо від класичного IksAdmin.',
            'pl' => 'Dla schematu iks_bans / iks_comms / iks_admins. Osobno od klasycznego IksAdmin.',
            'en' => 'For the iks_bans / iks_comms / iks_admins schema. Kept separate from classic IksAdmin.',
        ]),
        'icon' => 'fas fa-user-gear',
        'color' => 'green',
        'profiles' => $iksAdminNewProfiles,
    ],
];

$checkDb = static function (array $db, bool $enabled = true): string {
    if (!$enabled) {
        return 'disabled';
    }
    if (empty($db['host']) || empty($db['database'])) {
        return 'empty';
    }
    try {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'] ?? 3306, $db['database']);
        new PDO($dsn, $db['user'] ?? '', $db['password'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
        return 'connected';
    } catch (Throwable $e) {
        return 'failed';
    }
};

$statusText = [
    'connected' => $tr(['ru' => 'Подключено', 'uk' => 'Підключено', 'pl' => 'Połączono', 'en' => 'Connected']),
    'failed' => $tr(['ru' => 'Ошибка', 'uk' => 'Помилка', 'pl' => 'Błąd', 'en' => 'Failed']),
    'empty' => $tr(['ru' => 'Не настроено', 'uk' => 'Не налаштовано', 'pl' => 'Nie skonfigurowano', 'en' => 'Not configured']),
    'disabled' => $tr(['ru' => 'Выключено', 'uk' => 'Вимкнено', 'pl' => 'Wyłączono', 'en' => 'Disabled']),
];

$uiProfiles = [
    'main' => $skinsProfiles,
    'levelranks' => $levelRanksProfiles,
    'adminsystem' => $adminSystemProfiles,
    'vip' => $vipProfiles,
    'iksadmin' => $iksAdminProfiles,
    'iksadminnew' => $iksAdminNewProfiles,
];
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($tr(['ru' => 'Базы данных', 'uk' => 'Бази даних', 'pl' => 'Bazy danych', 'en' => 'Databases'])) ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .db-map { display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:18px; margin-bottom:24px; }
        .db-node { position:relative; overflow:hidden; border-radius:26px; padding:22px; min-height:280px; background:linear-gradient(145deg, rgba(29,32,40,.93), rgba(13,15,20,.95)); border:1px solid rgba(255,255,255,.08); box-shadow:0 24px 70px rgba(0,0,0,.24); }
        .db-node::before { content:""; position:absolute; right:-50px; top:-50px; width:170px; height:170px; border-radius:50%; background:rgba(255,255,255,.055); }
        .db-node.gold::before { background:rgba(255,179,71,.14); }
        .db-node.blue::before { background:rgba(24,144,255,.08); }
        .db-node.green::before { background:rgba(46,229,143,.12); }
        .db-node-head { position:relative; display:flex; justify-content:space-between; gap:16px; align-items:flex-start; }
        .db-icon { width:52px; height:52px; display:grid; place-items:center; border-radius:18px; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.08); color:#ffd166; font-size:1.2rem; }
        .db-title { color:var(--text-primary); font-weight:950; font-size:1.28rem; margin:14px 0 2px; }
        .db-subtitle { color:var(--text-secondary); font-size:.84rem; font-weight:750; }
        .db-desc { color:var(--text-secondary); margin:18px 0; line-height:1.55; font-size:.92rem; }
        .db-meta { display:grid; gap:8px; margin:18px 0; }
        .db-meta-row { display:flex; justify-content:space-between; gap:14px; padding:9px 0; border-bottom:1px solid rgba(255,255,255,.06); color:var(--text-secondary); font-size:.82rem; }
        .db-meta-row strong { color:var(--text-primary); max-width:56%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .db-status-pill { display:inline-flex; align-items:center; gap:8px; border-radius:999px; padding:8px 12px; font-size:.76rem; font-weight:900; text-transform:uppercase; letter-spacing:.07em; background:rgba(255,255,255,.055); color:var(--text-secondary); }
        .db-status-pill::before { content:""; width:8px; height:8px; border-radius:50%; background:#8b93a6; }
        .db-status-pill.connected { color:#2ee58f; background:rgba(46,229,143,.1); }
        .db-status-pill.connected::before { background:#2ee58f; box-shadow:0 0 16px rgba(46,229,143,.65); }
        .db-status-pill.failed { color:#ff6b62; background:rgba(255,95,87,.1); }
        .db-status-pill.failed::before { background:#ff6b62; }
        .db-status-pill.empty { color:#ffd166; background:rgba(255,209,102,.1); }
        .db-status-pill.empty::before { background:#ffd166; }
        .db-actions { position:relative; display:flex; gap:10px; margin-top:auto; }
        .db-stack { display:grid; gap:12px; }
        .db-profile-pill { display:inline-flex; align-items:center; gap:8px; padding:6px 10px; border-radius:999px; background:rgba(255,255,255,.06); color:var(--text-primary); font-size:.74rem; font-weight:800; }
        .db-profile-count { color:var(--text-secondary); font-size:.8rem; font-weight:700; }
        .db-architecture { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; }
        .db-flow-step { border-radius:20px; padding:16px; background:rgba(255,255,255,.045); border:1px solid rgba(255,255,255,.07); }
        .db-flow-step strong { display:block; color:var(--text-primary); margin-bottom:6px; }
        .db-flow-step span { color:var(--text-secondary); font-size:.86rem; }
        .toast-container { position:fixed; top:100px; right:24px; z-index:1060; }
        .db-profile-editor { display:grid; gap:14px; }
        .db-profile-card { border:1px solid rgba(255,255,255,.08); border-radius:20px; background:rgba(255,255,255,.03); padding:16px; display:grid; gap:14px; }
        .db-profile-card.is-active { border-color:rgba(255,255,255,.18); background:rgba(255,255,255,.05); }
        .db-profile-head { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .db-profile-title { display:flex; align-items:center; gap:12px; color:var(--text-primary); font-weight:900; }
        .db-profile-note { color:var(--text-secondary); font-size:.8rem; }
        .db-profile-actions { display:flex; gap:8px; }
        .db-profile-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        .db-profile-grid .full { grid-column:1/-1; }
        .db-profile-card .form-label { font-size:.8rem; color:var(--text-secondary); font-weight:700; }
        .db-profile-card .form-control { min-height:44px; }
        .db-profile-badge { display:inline-flex; align-items:center; gap:8px; font-size:.72rem; color:var(--text-secondary); font-weight:800; }
        .db-profile-badge input { margin:0; }
        .db-profile-empty { padding:18px; text-align:center; border:1px dashed rgba(255,255,255,.1); border-radius:18px; color:var(--text-secondary); }
        @media (max-width:1100px){ .db-architecture{grid-template-columns:repeat(2,1fr);} }
        @media (max-width:900px){ .db-profile-grid{grid-template-columns:1fr;} }
        @media (max-width:700px){ .db-architecture{grid-template-columns:1fr;} }
    </style>
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <div class="admin-hero">
        <div class="admin-hero__eyebrow"><?= e($tr([
            'ru' => 'Архитектура данных',
            'uk' => 'Архітектура даних',
            'pl' => 'Architektura danych',
            'en' => 'Data architecture',
        ])) ?></div>
        <h1><?= e($tr([
            'ru' => 'Нормальные подключения без каши',
            'uk' => 'Нормальні підключення без каші',
            'pl' => 'Normalne połączenia bez chaosu',
            'en' => 'Clean database connections without chaos',
        ])) ?></h1>
        <p><?= e($tr([
            'ru' => 'Теперь можно держать несколько БД для скинов, рангов и admin system: основную, тестовую, резервную и помечать их своими тегами.',
            'uk' => 'Тепер можна тримати кілька БД для скінів, рангів і admin system: основну, тестову, резервну та позначати їх власними тегами.',
            'pl' => 'Teraz możesz trzymać kilka baz dla skinów, rang i admin systemu: główną, testową, zapasową i oznaczać je własnymi tagami.',
            'en' => 'You can now keep multiple databases for skins, ranks and admin system: main, test, backup, each with its own tag.',
        ])) ?></p>
    </div>

    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <div class="db-map">
        <?php foreach ($dbCards as $type => $card): ?>
            <?php
            $isSingle = !empty($card['single']);
            $cardData = $isSingle ? ($card['data'] ?? []) : ($card['profiles']['active'] ?? []);
            $enabled = $isSingle ? true : (($type === 'main') ? true : !empty($cardData['enabled']));
            $state = $checkDb($cardData, $enabled);
            $profilesCount = !$isSingle ? count($card['profiles']['profiles'] ?? []) : 1;
            ?>
            <article class="db-node <?= e($card['color']) ?>">
                <span class="admin-info-dot" data-bs-toggle="tooltip" title="<?= e($tr([
                    'ru' => 'Подсказка по назначению этой базы и тому, как лучше её использовать.',
                    'uk' => 'Підказка щодо призначення цієї бази та як краще її використовувати.',
                    'pl' => 'Podpowiedź do czego służy ta baza i jak najlepiej jej używać.',
                    'en' => 'Quick hint about what this database is for and how to use it.',
                ])) ?>">i</span>
                <div class="db-node-head">
                    <div class="db-icon"><i class="<?= e($card['icon']) ?>"></i></div>
                    <span class="db-status-pill <?= e($state) ?>"><?= e($statusText[$state]) ?></span>
                </div>
                <h3 class="db-title"><?= e($card['title']) ?></h3>
                <div class="db-subtitle"><?= e($card['subtitle']) ?></div>
                <p class="db-desc"><?= e($card['desc']) ?></p>
                <div class="db-stack">
                    <?php if (!$isSingle): ?>
                        <div class="db-profile-pill">
                            <i class="fas fa-layer-group"></i>
                            <span><?= e($cardData['label'] ?? $tr(['ru' => 'Активное подключение', 'uk' => 'Активне підключення', 'pl' => 'Aktywne połączenie', 'en' => 'Active connection'])) ?></span>
                            <?php if (!empty($cardData['tag'])): ?><strong><?= e($cardData['tag']) ?></strong><?php endif; ?>
                        </div>
                        <div class="db-profile-count"><?= e($tr([
                            'ru' => 'Профилей сохранено: ',
                            'uk' => 'Профілів збережено: ',
                            'pl' => 'Zapisanych profili: ',
                            'en' => 'Saved profiles: ',
                        ])) ?><?= (int)$profilesCount ?></div>
                    <?php endif; ?>
                </div>
                <div class="db-meta">
                    <div class="db-meta-row"><span><?= e($tr(['ru' => 'Хост', 'uk' => 'Хост', 'pl' => 'Host', 'en' => 'Host'])) ?></span><strong><?= e($cardData['host'] ?? 'localhost') ?>:<?= e($cardData['port'] ?? 3306) ?></strong></div>
                    <div class="db-meta-row"><span><?= e($tr(['ru' => 'База', 'uk' => 'База', 'pl' => 'Baza', 'en' => 'Database'])) ?></span><strong><?= e($cardData['database'] ?? '-') ?></strong></div>
                    <?php if (!$isSingle): ?>
                        <div class="db-meta-row"><span><?= e($tr(['ru' => 'Тег', 'uk' => 'Тег', 'pl' => 'Tag', 'en' => 'Tag'])) ?></span><strong><?= e($cardData['tag'] ?? '-') ?></strong></div>
                    <?php endif; ?>
                    <?php if ($type === 'levelranks'): ?><div class="db-meta-row"><span><?= e($tr(['ru' => 'Таблица', 'uk' => 'Таблиця', 'pl' => 'Tabela', 'en' => 'Table'])) ?></span><strong><?= e($cardData['table'] ?? 'lvl_base') ?></strong></div><?php endif; ?>
                    <?php if ($type === 'adminsystem'): ?><div class="db-meta-row"><span><?= e($tr(['ru' => 'Префикс', 'uk' => 'Префікс', 'pl' => 'Prefix', 'en' => 'Prefix'])) ?></span><strong><?= e($cardData['prefix'] ?? 'as_') ?></strong></div><?php endif; ?>
                </div>
                <div class="db-actions">
                    <button class="admin-soft-btn flex-fill" onclick="testDb('<?= e($type) ?>')"><i class="fas fa-plug me-2"></i><?= e($tr(['ru' => 'Тест', 'uk' => 'Тест', 'pl' => 'Test', 'en' => 'Test'])) ?></button>
                    <button class="admin-action-btn flex-fill" data-bs-toggle="modal" data-bs-target="#dbModal-<?= e($type) ?>"><i class="fas fa-gear me-2"></i><?= e($tr(['ru' => 'Настроить', 'uk' => 'Налаштувати', 'pl' => 'Konfiguruj', 'en' => 'Configure'])) ?></button>
                </div>
                <?php if (!empty($card['release_url'])): ?>
                    <div class="admin-inline-links">
                        <a class="admin-inline-link" href="<?= e($card['release_url']) ?>" target="_blank" rel="noopener">
                            <i class="fas fa-download"></i>
                            <span><?= e($tr(['ru' => 'Скачать релиз', 'uk' => 'Завантажити реліз', 'pl' => 'Pobierz release', 'en' => 'Download release'])) ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="admin-card">
        <div class="admin-card__eyebrow"><?= e($tr(['ru' => 'Как это должно работать', 'uk' => 'Як це має працювати', 'pl' => 'Jak to powinno dzialac', 'en' => 'Recommended layout'])) ?></div>
        <div class="db-architecture">
            <div class="db-flow-step"><strong>Site DB</strong><span><?= e($tr(['ru' => 'Одна база сайта: пользователи, платежи, настройки и навигация.', 'uk' => 'Одна база сайту: користувачі, платежі, налаштування та навігація.', 'pl' => 'Jedna baza strony: uzytkownicy, platnosci, ustawienia i nawigacja.', 'en' => 'One website database: users, payments, settings and navigation.'])) ?></span></div>
            <div class="db-flow-step"><strong>Skins DB</strong><span><?= e($tr(['ru' => 'Несколько профилей для WeaponPaints: Main, Test, Backup или по серверам.', 'uk' => 'Кілька профілів для WeaponPaints: Main, Test, Backup або за серверами.', 'pl' => 'Kilka profili dla WeaponPaints: Main, Test, Backup albo per serwer.', 'en' => 'Multiple WeaponPaints profiles: Main, Test, Backup or per server.'])) ?></span></div>
            <div class="db-flow-step"><strong>LevelRanks DB</strong><span><?= e($tr(['ru' => 'Профили рангов с тегами вроде EU, Arena, Season-2, чтобы сразу понимать назначение.', 'uk' => 'Профілі рангів з тегами на кшталт EU, Arena, Season-2, щоб одразу розуміти призначення.', 'pl' => 'Profile rang z tagami typu EU, Arena, Season-2, zeby od razu rozumiec przeznaczenie.', 'en' => 'Ranks profiles with tags like EU, Arena, Season-2 so their purpose is obvious.'])) ?></span></div>
            <div class="db-flow-step"><strong>Admin System DB</strong><span><?= e($tr(['ru' => 'Отдельные профили для Pisex admin system и будущих модулей с общим prefix.', 'uk' => 'Окремі профілі для Pisex admin system і майбутніх модулів зі спільним prefix.', 'pl' => 'Oddzielne profile dla Pisex admin system i przyszlych modulow ze wspolnym prefiksem.', 'en' => 'Separate profiles for Pisex admin system and future modules with a shared prefix.'])) ?></span></div>
        </div>
    </div>

    <div class="admin-card mt-4">
        <div class="admin-card__eyebrow"><?= e($tr(['ru' => 'Помощь с конфигурацией', 'uk' => 'Допомога з конфігурацією', 'pl' => 'Pomoc z konfiguracja', 'en' => 'Setup help'])) ?></div>
        <h3><?= e($tr([
            'ru' => 'Нужна помощь с установкой и связкой модулей?',
            'uk' => "Потрібна допомога з встановленням і зв'язуванням модулів?",
            'pl' => 'Potrzebujesz pomocy z instalacją i spięciem modułów?',
            'en' => 'Need help with installation and module wiring?',
        ])) ?></h3>
        <p><?= e($tr([
            'ru' => 'Человек по имени @6u6f за небольшую плату помогает связать базы данных, установить плагины, подключить модули и настроить всё под ваш сервер. Также занимается общей настройкой серверов.',
            'uk' => "Людина на ім'я @6u6f за невелику оплату допомагає зв'язати бази даних, встановити плагіни, підключити модулі та налаштувати все під ваш сервер. Також займається загальним налаштуванням серверів.",
            'pl' => 'Osoba o nicku @6u6f za niewielką opłatą pomaga spiąć bazy danych, zainstalować pluginy, podłączyć moduły i dostroić wszystko pod twój serwer. Zajmuje się też ogólną konfiguracją serwerów.',
            'en' => 'A specialist named @6u6f can help for a small fee with database wiring, plugin installation, module setup, and adapting everything to your server. They also handle broader server setup work.',
        ])) ?></p>
        <div class="admin-inline-links">
            <a class="admin-inline-link" href="https://discord.com/users/1218298609850646580" target="_blank" rel="noopener"><i class="fab fa-discord"></i><span>Discord developer profile</span></a>
        </div>
    </div>

    <div class="save-all-container">
        <button class="btn-save-all" onclick="saveAll()" id="saveAllBtn"><i class="fas fa-save"></i><?= e($tr(['ru' => 'Сохранить всё', 'uk' => 'Зберегти все', 'pl' => 'Zapisz wszystko', 'en' => 'Save all'])) ?></button>
    </div>
</div>

<div class="modal fade" id="dbModal-site" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="admin-card__eyebrow">Site DB</div>
                    <h5 class="modal-title"><?= e($tr(['ru' => 'Подключение базы сайта', 'uk' => 'Підключення бази сайту', 'pl' => 'Połączenie bazy strony', 'en' => 'Website database connection'])) ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label"><?= e($tr(['ru' => 'Хост', 'uk' => 'Хост', 'pl' => 'Host', 'en' => 'Host'])) ?></label><input class="form-control" id="siteHost" value="<?= e($siteDb['host'] ?? 'localhost') ?>"></div>
                    <div class="col-md-4"><label class="form-label"><?= e($tr(['ru' => 'Порт', 'uk' => 'Порт', 'pl' => 'Port', 'en' => 'Port'])) ?></label><input type="number" class="form-control" id="sitePort" value="<?= e($siteDb['port'] ?? 3306) ?>"></div>
                    <div class="col-12"><label class="form-label"><?= e($tr(['ru' => 'Имя базы', 'uk' => 'Назва бази', 'pl' => 'Nazwa bazy', 'en' => 'Database name'])) ?></label><input class="form-control" id="siteName" value="<?= e($siteDb['database'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label"><?= e($tr(['ru' => 'Пользователь', 'uk' => 'Користувач', 'pl' => 'UЕјytkownik', 'en' => 'User'])) ?></label><input class="form-control" id="siteUser" value="<?= e($siteDb['user'] ?? '') ?>"></div>
                    <div class="col-md-6"><label class="form-label"><?= e($tr(['ru' => 'Пароль', 'uk' => 'Пароль', 'pl' => 'Hasło', 'en' => 'Password'])) ?></label><input type="password" class="form-control" id="sitePassword" value="<?= e($siteDb['password'] ?? '') ?>"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="admin-soft-btn" type="button" onclick="testDb('site')"><i class="fas fa-plug me-2"></i><?= e($tr(['ru' => 'Тест', 'uk' => 'Тест', 'pl' => 'Test', 'en' => 'Test'])) ?></button>
                <button class="admin-action-btn" type="button" onclick="saveDb('site')"><i class="fas fa-save me-2"></i><?= e($tr(['ru' => 'Сохранить', 'uk' => 'Зберегти', 'pl' => 'Zapisz', 'en' => 'Save'])) ?></button>
            </div>
        </div>
    </div>
</div>

<?php foreach (['main' => 'Skins DB', 'levelranks' => 'LevelRanks DB', 'adminsystem' => 'Admin System DB', 'vip' => 'VIP DB', 'iksadmin' => 'IksAdmin DB', 'iksadminnew' => 'IksAdmin New DB'] as $type => $title): ?>
    <div class="modal fade" id="dbModal-<?= e($type) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="admin-card__eyebrow"><?= e($title) ?></div>
                        <h5 class="modal-title"><?= e($tr([
                            'ru' => 'Профили подключений',
                            'uk' => 'Профілі підключень',
                            'pl' => 'Profile połączeń',
                            'en' => 'Connection profiles',
                        ])) ?></h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="text-muted small">
                            <?= e($tr([
                                'ru' => 'Добавляй несколько БД и выбирай, какая из них сейчас активна. Поле "Тег" нужно для понятной пометки: Main, Test, EU, Backup, Arena и т. д.',
                                'uk' => 'Додавай кілька БД й обирай, яка з них зараз активна. Поле "Тег" потрібне для зрозумілої позначки: Main, Test, EU, Backup, Arena тощо.',
                                'pl' => 'Dodawaj kilka baz i wybieraj, która jest teraz aktywna. Pole "Tag" służy do czytelnych oznaczeń: Main, Test, EU, Backup, Arena itd.',
                                'en' => 'Add multiple databases and choose which one is currently active. The "Tag" field is for clear labels like Main, Test, EU, Backup or Arena.',
                            ])) ?>
                        </div>
                        <button type="button" class="admin-soft-btn" onclick="addProfile('<?= e($type) ?>')"><i class="fas fa-plus me-2"></i><?= e($tr(['ru' => 'Добавить БД', 'uk' => 'Додати БД', 'pl' => 'Dodaj bazę', 'en' => 'Add database'])) ?></button>
                    </div>
                    <div class="db-profile-editor" id="profiles-<?= e($type) ?>"></div>
                </div>
                <div class="modal-footer">
                    <button class="admin-soft-btn" type="button" onclick="testDb('<?= e($type) ?>')"><i class="fas fa-plug me-2"></i><?= e($tr(['ru' => 'Тест активной', 'uk' => 'Тест активної', 'pl' => 'Test aktywnej', 'en' => 'Test active'])) ?></button>
                    <button class="admin-action-btn" type="button" onclick="saveDb('<?= e($type) ?>')"><i class="fas fa-save me-2"></i><?= e($tr(['ru' => 'Сохранить', 'uk' => 'Зберегти', 'pl' => 'Zapisz', 'en' => 'Save'])) ?></button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
        ['main', 'levelranks', 'adminsystem', 'vip', 'iksadmin', 'iksadminnew'].forEach(renderProfiles);
    });

    const dbText = {
        saved: <?= json_encode($tr(['ru' => 'Сохранено', 'uk' => 'Збережено', 'pl' => 'Zapisano', 'en' => 'Saved'])) ?>,
        allSaved: <?= json_encode($tr(['ru' => 'Все базы сохранены', 'uk' => 'Усі бази збережені', 'pl' => 'Wszystkie bazy zapisane', 'en' => 'All databases saved'])) ?>,
        error: <?= json_encode($tr(['ru' => 'Ошибка', 'uk' => 'Помилка', 'pl' => 'Błąd', 'en' => 'Error'])) ?>,
        network: <?= json_encode($tr(['ru' => 'Ошибка сети', 'uk' => 'Помилка мережі', 'pl' => 'Błąd sieci', 'en' => 'Network error'])) ?>,
        saving: <?= json_encode($tr(['ru' => 'Сохранение...', 'uk' => 'Збереження...', 'pl' => 'Zapisywanie...', 'en' => 'Saving...'])) ?>,
        emptyProfiles: <?= json_encode($tr(['ru' => 'Пока нет дополнительных подключений. Добавь первую БД для этого модуля.', 'uk' => 'Поки немає додаткових підключень. Додай першу БД для цього модуля.', 'pl' => 'Na razie brak dodatkowych połączeń. Dodaj pierwszą bazę dla tego modułu.', 'en' => 'No extra connections yet. Add the first database for this module.'])) ?>,
        profileName: <?= json_encode($tr(['ru' => 'Название профиля', 'uk' => 'Назва профілю', 'pl' => 'Nazwa profilu', 'en' => 'Profile name'])) ?>,
        profileTag: <?= json_encode($tr(['ru' => 'Тег', 'uk' => 'Тег', 'pl' => 'Tag', 'en' => 'Tag'])) ?>,
        activeProfile: <?= json_encode($tr(['ru' => 'Сделать активной', 'uk' => 'Зробити активною', 'pl' => 'Ustaw aktywną', 'en' => 'Set active'])) ?>,
        enabledProfile: <?= json_encode($tr(['ru' => 'Модуль включен', 'uk' => 'Модуль увімкнений', 'pl' => 'Moduł włączony', 'en' => 'Module enabled'])) ?>,
        host: <?= json_encode($tr(['ru' => 'Хост', 'uk' => 'Хост', 'pl' => 'Host', 'en' => 'Host'])) ?>,
        port: <?= json_encode($tr(['ru' => 'Порт', 'uk' => 'Порт', 'pl' => 'Port', 'en' => 'Port'])) ?>,
        database: <?= json_encode($tr(['ru' => 'Имя базы', 'uk' => 'Назва бази', 'pl' => 'Nazwa bazy', 'en' => 'Database name'])) ?>,
        user: <?= json_encode($tr(['ru' => 'Пользователь', 'uk' => 'Користувач', 'pl' => 'UЕјytkownik', 'en' => 'User'])) ?>,
        password: <?= json_encode($tr(['ru' => 'Пароль', 'uk' => 'Пароль', 'pl' => 'Hasło', 'en' => 'Password'])) ?>,
        table: <?= json_encode($tr(['ru' => 'Таблица рангов', 'uk' => 'Таблиця рангів', 'pl' => 'Tabela rang', 'en' => 'Ranks table'])) ?>,
        prefix: <?= json_encode($tr(['ru' => 'Префикс таблиц', 'uk' => 'Префікс таблиць', 'pl' => 'Prefix tabel', 'en' => 'Table prefix'])) ?>,
        remove: <?= json_encode($tr(['ru' => 'Удалить', 'uk' => 'Видалити', 'pl' => 'Usuń', 'en' => 'Remove'])) ?>,
        atLeastOne: <?= json_encode($tr(['ru' => 'Нужен хотя бы один профиль БД', 'uk' => 'Потрібен хоча б один профіль БД', 'pl' => 'Potrzebny jest co najmniej jeden profil bazy', 'en' => 'At least one database profile is required'])) ?>
    };

    const dbProfilesState = <?= jsonForHtml($uiProfiles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    function showToast(message, success) {
        const toast = document.getElementById('saveToast');
        const msg = document.getElementById('toastMessage');
        const icon = toast.querySelector('.toast-body > i');
        toast.classList.toggle('text-bg-success', success);
        toast.classList.toggle('text-bg-danger', !success);
        icon.className = success ? 'fas fa-check me-2' : 'fas fa-exclamation-triangle me-2';
        msg.textContent = message;
        new bootstrap.Toast(toast).show();
    }

    function createProfile(type) {
        const now = Date.now().toString(36);
        const base = {
            id: 'db_' + now + '_' + Math.random().toString(36).slice(2, 7),
            label: type === 'main'
                ? 'Skins Main'
                : (type === 'levelranks'
                    ? 'LevelRanks Main'
                    : (type === 'adminsystem'
                        ? 'Admin System Main'
                        : (type === 'vip'
                            ? 'VIP Main'
                            : (type === 'iksadmin' ? 'IksAdmin Main' : 'IksAdmin New Main')))),
            tag: '',
            host: 'localhost',
            port: 3306,
            database: '',
            user: '',
            password: ''
        };
        if (type === 'levelranks') {
            base.enabled = true;
            base.table = 'lvl_base';
        }
        if (type === 'adminsystem') {
            base.enabled = true;
            base.prefix = 'as_';
        }
        if (type === 'vip' || type === 'iksadmin' || type === 'iksadminnew') {
            base.enabled = true;
        }
        return base;
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[ch]);
    }

    function renderProfiles(type) {
        const mount = document.getElementById('profiles-' + type);
        if (!mount) return;
        const state = dbProfilesState[type];
        const profiles = Array.isArray(state?.profiles) ? state.profiles : [];
        const activeId = String(state?.active_id || (profiles[0]?.id || ''));
        if (!profiles.length) {
            mount.innerHTML = '<div class="db-profile-empty">' + escapeHtml(dbText.emptyProfiles) + '</div>';
            return;
        }

        mount.innerHTML = profiles.map((profile, index) => {
            const isActive = String(profile.id) === activeId;
            return `
                <div class="db-profile-card ${isActive ? 'is-active' : ''}" data-type="${escapeHtml(type)}" data-id="${escapeHtml(profile.id)}">
                    <div class="db-profile-head">
                        <div>
                            <div class="db-profile-title">
                                <input type="radio" name="active-profile-${escapeHtml(type)}" value="${escapeHtml(profile.id)}" ${isActive ? 'checked' : ''} onchange="setActiveProfile('${escapeHtml(type)}','${escapeHtml(profile.id)}')">
                                <span>${escapeHtml(profile.label || ('Profile ' + (index + 1)))}</span>
                                ${profile.tag ? '<span class="db-profile-pill">' + escapeHtml(profile.tag) + '</span>' : ''}
                            </div>
                            <div class="db-profile-note">${escapeHtml(dbText.activeProfile)}</div>
                        </div>
                        <div class="db-profile-actions">
                            <button type="button" class="admin-soft-btn" onclick="removeProfile('${escapeHtml(type)}','${escapeHtml(profile.id)}')"><i class="fas fa-trash me-2"></i>${escapeHtml(dbText.remove)}</button>
                        </div>
                    </div>
                    <div class="db-profile-grid">
                        <div>
                            <label class="form-label">${escapeHtml(dbText.profileName)}</label>
                            <input class="form-control" data-field="label" value="${escapeHtml(profile.label || '')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','label', this.value)">
                        </div>
                        <div>
                            <label class="form-label">${escapeHtml(dbText.profileTag)}</label>
                            <input class="form-control" data-field="tag" placeholder="Main / Test / EU / Arena" value="${escapeHtml(profile.tag || '')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','tag', this.value)">
                        </div>
                        <div>
                            <label class="form-label">${escapeHtml(dbText.host)}</label>
                            <input class="form-control" data-field="host" value="${escapeHtml(profile.host || 'localhost')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','host', this.value)">
                        </div>
                        <div>
                            <label class="form-label">${escapeHtml(dbText.port)}</label>
                            <input type="number" class="form-control" data-field="port" value="${escapeHtml(profile.port || 3306)}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','port', this.value)">
                        </div>
                        <div class="full">
                            <label class="form-label">${escapeHtml(dbText.database)}</label>
                            <input class="form-control" data-field="database" value="${escapeHtml(profile.database || '')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','database', this.value)">
                        </div>
                        <div>
                            <label class="form-label">${escapeHtml(dbText.user)}</label>
                            <input class="form-control" data-field="user" value="${escapeHtml(profile.user || '')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','user', this.value)">
                        </div>
                        <div>
                            <label class="form-label">${escapeHtml(dbText.password)}</label>
                            <input type="password" class="form-control" data-field="password" value="${escapeHtml(profile.password || '')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','password', this.value)">
                        </div>
                        ${type === 'levelranks' ? `
                            <div>
                                <label class="form-label">${escapeHtml(dbText.table)}</label>
                                <input class="form-control" value="${escapeHtml(profile.table || 'lvl_base')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','table', this.value)">
                            </div>
                            <div class="d-flex align-items-end">
                                <label class="db-profile-badge">
                                    <input type="checkbox" ${profile.enabled ? 'checked' : ''} onchange="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','enabled', this.checked)">
                                    <span>${escapeHtml(dbText.enabledProfile)}</span>
                                </label>
                            </div>
                        ` : ''}
                        ${type === 'adminsystem' ? `
                            <div>
                                <label class="form-label">${escapeHtml(dbText.prefix)}</label>
                                <input class="form-control" value="${escapeHtml(profile.prefix || 'as_')}" oninput="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','prefix', this.value)">
                            </div>
                            <div class="d-flex align-items-end">
                                <label class="db-profile-badge">
                                    <input type="checkbox" ${profile.enabled ? 'checked' : ''} onchange="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','enabled', this.checked)">
                                    <span>${escapeHtml(dbText.enabledProfile)}</span>
                                </label>
                            </div>
                        ` : ''}
                        ${['vip', 'iksadmin', 'iksadminnew'].includes(type) ? `
                            <div class="d-flex align-items-end full">
                                <label class="db-profile-badge">
                                    <input type="checkbox" ${profile.enabled ? 'checked' : ''} onchange="updateProfileField('${escapeHtml(type)}','${escapeHtml(profile.id)}','enabled', this.checked)">
                                    <span>${escapeHtml(dbText.enabledProfile)}</span>
                                </label>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function updateProfileField(type, profileId, field, value) {
        const state = dbProfilesState[type];
        const profile = (state.profiles || []).find(item => String(item.id) === String(profileId));
        if (!profile) return;
        profile[field] = value;
    }

    function setActiveProfile(type, profileId) {
        if (!dbProfilesState[type]) return;
        dbProfilesState[type].active_id = profileId;
        renderProfiles(type);
    }

    function addProfile(type) {
        if (!dbProfilesState[type]) return;
        dbProfilesState[type].profiles.push(createProfile(type));
        if (!dbProfilesState[type].active_id) {
            dbProfilesState[type].active_id = dbProfilesState[type].profiles[0].id;
        }
        renderProfiles(type);
    }

    function removeProfile(type, profileId) {
        if (!dbProfilesState[type]) return;
        dbProfilesState[type].profiles = (dbProfilesState[type].profiles || []).filter(item => String(item.id) !== String(profileId));
        if (!dbProfilesState[type].profiles.length) {
            dbProfilesState[type].profiles.push(createProfile(type));
        }
        if (!dbProfilesState[type].profiles.some(item => String(item.id) === String(dbProfilesState[type].active_id))) {
            dbProfilesState[type].active_id = dbProfilesState[type].profiles[0].id;
        }
        renderProfiles(type);
    }

    function payload(type) {
        if (type === 'site') {
            return {
                type,
                host: document.getElementById('siteHost').value,
                port: parseInt(document.getElementById('sitePort').value, 10) || 3306,
                database: document.getElementById('siteName').value,
                user: document.getElementById('siteUser').value,
                password: document.getElementById('sitePassword').value
            };
        }

        const state = dbProfilesState[type];
        const profiles = (state?.profiles || []).map(profile => ({
            ...profile,
            port: parseInt(profile.port, 10) || 3306,
            enabled: !!profile.enabled
        }));
        if (!profiles.length) {
            throw new Error(dbText.atLeastOne);
        }
        return {
            type,
            profiles,
            active_profile_id: state.active_id || profiles[0].id
        };
    }

    async function testDb(type) {
        try {
            const resp = await fetch('/api/admin/database/test', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload(type))
            });
            const result = await resp.json();
            showToast(result.message || (result.success ? 'OK' : dbText.error), !!result.success);
        } catch (err) {
            showToast(err.message || dbText.network, false);
        }
    }

    async function saveDb(type, silent = false) {
        const resp = await fetch('/api/admin/database/save', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload(type))
        });
        const result = await resp.json();
        if (!result.success) {
            throw new Error(result.message || dbText.error);
        }
        if (!silent) {
            showToast(result.message || dbText.saved, true);
            setTimeout(() => location.reload(), 650);
        }
        return result;
    }

    async function saveAll() {
        const btn = document.getElementById('saveAllBtn');
        const old = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + dbText.saving;
        try {
            await Promise.all(['site', 'main', 'levelranks', 'adminsystem', 'vip', 'iksadmin', 'iksadminnew'].map(type => saveDb(type, true)));
            showToast(dbText.allSaved, true);
            setTimeout(() => location.reload(), 650);
        } catch (err) {
            showToast(err.message || dbText.error, false);
        } finally {
            btn.disabled = false;
            btn.innerHTML = old;
        }
    }
</script>
</body>
</html>
