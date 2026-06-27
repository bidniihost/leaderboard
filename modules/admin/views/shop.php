<?php
$adminActivePage = 'shop';
require_once ROOT_DIR . '/modules/shop/runtime.php';
require_once ROOT_DIR . '/src/payments_runtime.php';
require_once ROOT_DIR . '/src/site_db.php';

$shop = awesomeShopConfig($config);
$tr = static function (string $ru, string $en, ?string $uk = null, ?string $pl = null) use ($currentLang): string {
    return awesomeShopTr($currentLang, $ru, $en, $uk, $pl);
};
$shopLangLabels = [
    'ru' => 'Русский',
    'uk' => 'Українська',
    'en' => 'English',
    'pl' => 'Polski',
];
$siteDefaultLang = (string)($config['lang'] ?? 'en');
if (!in_array($siteDefaultLang, awesomeShopSupportedLangs(), true)) {
    $siteDefaultLang = 'en';
}
$enabledSiteLanguages = array_values(array_filter((array)($config['enabled_languages'] ?? ['ru', 'en', 'uk', 'pl']), static function (string $lang): bool {
    return in_array($lang, awesomeShopSupportedLangs(), true);
}));
if (!$enabledSiteLanguages) {
    $enabledSiteLanguages = [$siteDefaultLang];
}
if (!in_array($siteDefaultLang, $enabledSiteLanguages, true)) {
    array_unshift($enabledSiteLanguages, $siteDefaultLang);
}
$shopEditorLangs = array_values(array_filter((array)($shop['editor_languages'] ?? []), static function (string $lang) use ($enabledSiteLanguages): bool {
    return in_array($lang, $enabledSiteLanguages, true);
}));
if (!$shopEditorLangs) {
    $shopEditorLangs = [$siteDefaultLang];
}
if (!in_array($siteDefaultLang, $shopEditorLangs, true)) {
    array_unshift($shopEditorLangs, $siteDefaultLang);
}

$servers = [];
try {
    if (!empty($config['siteDB'])) {
        $sitePdo = getSiteDb($config);
        initSiteDatabase($sitePdo);
        $servers = getServers($sitePdo);
    }
} catch (Throwable $e) {
    $servers = [];
}

$orders = [];
try {
    $paymentsPdo = getPaymentsPdo($config);
    initPaymentsDatabase($paymentsPdo);
    $orders = awesomeShopFetchOrders($paymentsPdo, 60);
} catch (Throwable $e) {
    $orders = [];
}

$allLogs = awesomeGetLogs(250);
$shopErrorLogs = array_values(array_filter($allLogs, static function (array $log): bool {
    $channel = strtolower((string)($log['channel'] ?? ''));
    $message = strtolower((string)($log['message'] ?? ''));
    return strpos($message, 'shop') !== false || strpos($message, 'order') !== false || in_array($channel, ['errors', 'payments', 'admin'], true);
}));
$shopErrorLogs = array_slice($shopErrorLogs, 0, 40);
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($tr('Магазин', 'Shop', 'Магазин', 'Sklep')) ?> - <?= e($config['name'] ?? 'Awesome') ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260606c">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .shop-admin-shell { display: grid; gap: 18px; }
        .shop-admin-tabs { display: flex; gap: 10px; flex-wrap: wrap; }
        .shop-admin-tab { border: 1px solid rgba(255,255,255,.08); background: rgba(255,255,255,.03); color: var(--text-secondary); border-radius: 14px; padding: 11px 15px; font-weight: 850; }
        .shop-admin-tab.active { color: var(--text-primary); background: rgba(255,255,255,.08); }
        .shop-admin-pane { display: none; }
        .shop-admin-pane.active { display: grid; gap: 18px; }
        .shop-admin-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .shop-admin-card { border: 1px solid rgba(255,255,255,.08); border-radius: 22px; padding: 20px; background: rgba(255,255,255,.03); }
        .shop-admin-card h3 { margin: 0 0 8px; font-size: 1.1rem; font-weight: 950; color: #fff; }
        .shop-admin-hint { margin: 0 0 14px; color: var(--text-secondary); font-size: .84rem; }
        .shop-admin-stack, .shop-admin-list, .shop-admin-periods, .shop-admin-lang-grid { display: grid; gap: 12px; }
        .shop-admin-list { gap: 14px; }
        .shop-admin-item { border: 1px solid rgba(255,255,255,.08); border-radius: 20px; padding: 16px; background: rgba(0,0,0,.14); }
        .shop-admin-item__head { display: flex; justify-content: space-between; gap: 12px; align-items: center; margin-bottom: 12px; }
        .shop-admin-item__title { color: #fff; font-weight: 950; font-size: 1rem; }
        .shop-admin-item__meta { color: var(--text-secondary); font-size: .8rem; }
        .shop-admin-item__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .shop-admin-item__grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .shop-admin-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .shop-backup-list { display: grid; gap: 10px; max-height: 480px; overflow: auto; }
        .shop-backup-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 14px; border: 1px solid rgba(255,255,255,.08); border-radius: 16px; background: rgba(255,255,255,.025); }
        .shop-backup-item strong, .shop-backup-item span { display: block; }
        .shop-backup-item span { margin-top: 4px; color: var(--text-secondary); font-size: .78rem; }
        .shop-backup-item__actions { display: flex; gap: 7px; flex-wrap: wrap; justify-content: flex-end; }
        .shop-backup-empty { padding: 28px; color: var(--text-secondary); text-align: center; border: 1px dashed rgba(255,255,255,.1); border-radius: 16px; }
        .shop-admin-btn-sm { min-width: 40px; height: 38px; border-radius: 12px; }
        #shopBackupModal { z-index: 30000 !important; pointer-events: auto !important; }
        #shopBackupModal.show,
        #shopBackupModal .modal-dialog,
        #shopBackupModal .modal-content,
        #shopBackupModal button,
        #shopBackupModal a { pointer-events: auto !important; }
        #shopBackupModal .modal-dialog { width: min(760px, calc(100vw - 32px)); max-width: 760px; margin-left: auto; margin-right: auto; }
        body:has(#shopBackupModal.show) > .modal-backdrop { z-index: 29990 !important; opacity: .58 !important; }
        .shop-admin-lang-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .shop-admin-lang-grid--full { grid-template-columns: 1fr; }
        .shop-admin-period { display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 8px; align-items: center; }
        .shop-admin-server-picks { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; }
        .shop-admin-server-picks label { display: flex; align-items: center; gap: 8px; min-height: 42px; padding: 0 12px; border-radius: 12px; background: rgba(255,255,255,.03); border: 1px solid rgba(255,255,255,.06); color: var(--text-primary); }
        .shop-admin-log-row { display: grid; grid-template-columns: 120px minmax(0, 1fr) 160px; gap: 12px; align-items: start; padding: 12px; border-radius: 16px; border: 1px solid rgba(255,255,255,.075); background: rgba(255,255,255,.03); }
        .shop-admin-log-badge { text-transform: uppercase; font-size: .72rem; font-weight: 900; padding: 8px 10px; border-radius: 999px; text-align: center; background: rgba(255,255,255,.08); color: #fff; }
        .shop-admin-log-main strong { display: block; color: #fff; margin-bottom: 4px; word-break: break-word; }
        .shop-admin-log-main span, .shop-admin-log-side { color: var(--text-secondary); font-size: .78rem; word-break: break-word; }
        .shop-admin-json { min-height: 220px; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: 12px; }
        .shop-admin-sep { height: 1px; background: rgba(255,255,255,.08); margin: 4px 0; }
        .shop-admin-guide { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
        .shop-admin-guide__item { border: 1px solid rgba(255,255,255,.08); border-radius: 18px; padding: 16px; background: rgba(0,0,0,.14); }
        .shop-admin-guide__item strong { display: block; margin-bottom: 6px; color: #fff; font-weight: 950; }
        .shop-admin-guide__item span { display: block; color: var(--text-secondary); font-size: .82rem; line-height: 1.55; }
        .shop-admin-inline-note { margin-top: 10px; color: var(--text-secondary); font-size: .8rem; line-height: 1.5; }
        .shop-admin-details { border: 1px solid rgba(255,255,255,.08); border-radius: 18px; padding: 14px 16px; background: rgba(255,255,255,.02); }
        .shop-admin-details summary { cursor: pointer; color: #fff; font-weight: 900; }
        .shop-admin-help { margin-top: 12px; border: 1px solid rgba(255,255,255,.08); border-radius: 16px; padding: 14px; background: rgba(255,255,255,.025); }
        .shop-admin-help strong { display: block; color: #fff; margin-bottom: 6px; }
        .shop-admin-help p { margin: 0; color: var(--text-secondary); font-size: .8rem; line-height: 1.55; }
        .shop-admin-feature-group { border: 1px solid rgba(255,255,255,.08); border-radius: 18px; padding: 14px; background: rgba(255,255,255,.025); }
        .shop-admin-feature-group + .shop-admin-feature-group { margin-top: 12px; }
        .shop-admin-feature-group__head { display: flex; justify-content: space-between; gap: 10px; align-items: center; margin-bottom: 12px; }
        .shop-admin-feature-group__title { color: #fff; font-weight: 900; }
        .shop-admin-feature-group__body { display: grid; gap: 10px; }
        .shop-products-workspace { display: grid; grid-template-columns: 320px minmax(0, 1fr) 280px; gap: 18px; align-items: start; }
        .shop-product-rail, .shop-product-editor, .shop-product-sidecard { border: 1px solid rgba(255,255,255,.08); border-radius: 20px; background: rgba(0,0,0,.14); }
        .shop-admin-guide.mb-3, .shop-product-sidecard { display: none !important; }
        .shop-products-workspace { grid-template-columns: 320px minmax(0, 1fr); }
        .shop-product-rail { padding: 14px; display: grid; gap: 12px; align-content: start; position: sticky; top: 18px; max-height: calc(100vh - 120px); overflow: auto; }
        .shop-product-editor { padding: 18px; display: grid; gap: 14px; }
        .shop-product-sidecard { padding: 16px; display: grid; gap: 12px; position: sticky; top: 18px; }
        #productsList { display: grid; gap: 12px; align-content: start; }
        .shop-product-card { width: 100%; margin: 0; border: 1px solid rgba(255,255,255,.07); border-radius: 16px; background: rgba(255,255,255,.03); padding: 14px; display: grid; gap: 8px; text-align: left; color: var(--text-primary); }
        .shop-product-card.is-active { border-color: rgba(255,255,255,.18); background: rgba(255,255,255,.07); box-shadow: 0 10px 30px rgba(0,0,0,.18); }
        .shop-product-card strong { font-size: .98rem; color: #fff; }
        .shop-product-card span { display: none; }
        .shop-product-card small { color: var(--text-secondary); font-size: .76rem; }
        .shop-product-rail__head { display: flex; justify-content: space-between; gap: 10px; align-items: center; }
        .shop-product-rail__head strong { color: #fff; font-size: 1rem; }
        .shop-product-empty { border: 1px dashed rgba(255,255,255,.1); border-radius: 16px; padding: 20px; color: var(--text-secondary); text-align: center; }
        .shop-product-editor__head { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; flex-wrap: wrap; }
        .shop-product-editor__title { display: grid; gap: 4px; }
        .shop-product-editor__title strong { color: #fff; font-size: 1.08rem; }
        .shop-product-editor__title span { color: var(--text-secondary); font-size: .82rem; }
        .shop-product-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        .shop-product-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .shop-product-sidecard strong { color: #fff; }
        .shop-product-sidecard p, .shop-product-sidecard li { color: var(--text-secondary); font-size: .82rem; line-height: 1.55; }
        .shop-product-sidecard ul { margin: 0; padding-left: 18px; display: grid; gap: 8px; }
        .shop-product-section { border: 1px solid rgba(255,255,255,.08); border-radius: 16px; background: rgba(255,255,255,.02); padding: 14px; }
        .shop-product-section summary { cursor: pointer; color: #fff; font-weight: 900; }
        .shop-product-section[open] summary { margin-bottom: 12px; }
        @media (max-width: 1200px) { .shop-admin-grid { grid-template-columns: 1fr; } }
        @media (max-width: 820px) {
            .shop-admin-item__grid, .shop-admin-item__grid--3, .shop-admin-period, .shop-admin-log-row, .shop-admin-lang-grid, .shop-product-grid-3, .shop-product-grid-2, .shop-products-workspace { grid-template-columns: 1fr; }
            .shop-product-rail, .shop-product-sidecard { position: static; max-height: none; }
        }
    </style>
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <section class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow"><?= e($tr('Модуль магазина', 'Shop module', 'Модуль магазину', 'Modul sklepu')) ?></div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div>
                <h1><?= e($tr('Управление магазином', 'Shop management', 'Керування магазином', 'Zarzadzanie sklepem')) ?></h1>
                <p><?= e($tr('Тут создаются категории, товары, сроки в днях, тип выдачи, сервера и многоязычные тексты.', 'Create categories, products, day-based periods, delivery type, servers and multilingual texts here.', 'Тут створюються категорії, товари, терміни у днях, тип видачі, сервери та багатомовні тексти.', 'Tutaj tworzysz kategorie, produkty, okresy w dniach, typ dostawy, serwery i teksty wielojezyczne.')) ?></p>
            </div>
            <div class="shop-admin-actions">
                <a class="admin-soft-btn" href="/<?= e($currentLang) ?>/shop" target="_blank"><i class="fas fa-store me-2"></i><?= e($tr('Открыть магазин', 'Open shop', 'Відкрити магазин', 'Otworz sklep')) ?></a>
                <button type="button" class="admin-soft-btn" onclick="createShopBackup()"><i class="fas fa-box-archive me-2"></i><?= e($tr('Создать backup', 'Create backup', 'Створити backup', 'Utworz backup')) ?></button>
                <button type="button" class="admin-soft-btn" onclick="openShopBackupManager()"><i class="fas fa-clock-rotate-left me-2"></i><?= e($tr('Восстановить backup', 'Restore backup', 'Відновити backup', 'Przywroc backup')) ?></button>
                <button type="button" class="admin-action-btn" onclick="saveShop()"><i class="fas fa-save me-2"></i><?= e($tr('Сохранить магазин', 'Save shop', 'Зберегти магазин', 'Zapisz sklep')) ?></button>
            </div>
        </div>
    </section>

    <div class="toast-container position-fixed top-0 end-0 p-3">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage"><?= e($tr('Сохранено', 'Saved', 'Збережено', 'Zapisano')) ?></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <div class="modal fade" id="shopBackupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div><h5 class="modal-title mb-1"><?= e($tr('Резервные копии Shop', 'Shop backups', 'Резервні копії Shop', 'Backupy Shop')) ?></h5><small class="text-muted"><?= e($tr('Выбери конкретную версию по названию и времени.', 'Choose a specific version by its name and time.', 'Оберіть конкретну версію за назвою та часом.', 'Wybierz konkretna wersje wedlug nazwy i czasu.')) ?></small></div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"><div class="shop-backup-list" id="shopBackupList"><div class="shop-backup-empty"><?= e($tr('Загрузка...', 'Loading...', 'Завантаження...', 'Ladowanie...')) ?></div></div></div>
                <div class="modal-footer"><button type="button" class="admin-soft-btn" onclick="createShopBackup(true)"><i class="fas fa-plus me-2"></i><?= e($tr('Создать новый backup', 'Create new backup', 'Створити новий backup', 'Utworz nowy backup')) ?></button></div>
            </div>
        </div>
    </div>

    <div class="shop-admin-shell">
        <div class="shop-admin-tabs">
            <button class="shop-admin-tab active" type="button" data-pane="general"><?= e($tr('Общее', 'General', 'Загальне', 'Glowne')) ?></button>
            <button class="shop-admin-tab" type="button" data-pane="categories"><?= e($tr('Категории', 'Categories', 'Категорії', 'Kategorie')) ?></button>
            <button class="shop-admin-tab" type="button" data-pane="products"><?= e($tr('Товары', 'Products', 'Товари', 'Produkty')) ?></button>
            <button class="shop-admin-tab" type="button" data-pane="logs"><?= e($tr('Логи', 'Logs', 'Логи', 'Logi')) ?></button>
        </div>

        <section class="shop-admin-pane active" data-pane="general">
            <div class="shop-admin-grid">
                <article class="shop-admin-card">
                    <h3><?= e($tr('Основное', 'Base settings', 'Основне', 'Podstawowe')) ?></h3>
                    <div class="shop-admin-stack">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="shopEnabled" <?= !empty($shop['enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="shopEnabled"><?= e($tr('Включить магазин', 'Enable shop', 'Увімкнути магазин', 'Wlacz sklep')) ?></label>
                        </div>
                        <div>
                            <label class="form-label"><?= e($tr('Валюта', 'Currency', 'Валюта', 'Waluta')) ?></label>
                            <input class="form-control" id="shopCurrency" value="<?= e($shop['currency'] ?? 'Yu') ?>">
                        </div>
                        <div>
                            <label class="form-label">Cards in one row</label>
                            <input class="form-control" id="shopCardsPerRow" type="number" min="3" max="6" value="<?= (int)($shop['cards_per_row'] ?? 4) ?>">
                            <div class="shop-admin-inline-note">Recommended: 4. On desktop the range is 3-6, and smaller screens adapt automatically.</div>
                        </div>
                        <div>
                            <label class="form-label">Purchase webhook URL</label>
                            <input class="form-control" id="shopPurchaseWebhookUrl" value="<?= e((string)($shop['purchase_webhook_url'] ?? '')) ?>" placeholder="https://discord.com/api/webhooks/...">
                            <div class="shop-admin-inline-note">After a successful shop purchase, the site sends a webhook with the buyer, product, duration and amount.</div>
                        </div>
                        <div>
                            <label class="form-label">Role ID for mention</label>
                            <input class="form-control" id="shopPurchaseWebhookRoleId" value="<?= e((string)($shop['purchase_webhook_role_id'] ?? '')) ?>" placeholder="123456789012345678">
                            <div class="shop-admin-inline-note">Optional. If filled, the webhook will mention this Discord role.</div>
                        </div>
                        <div class="shop-admin-guide">
                            <label class="shop-admin-guide__item">
                                <input class="form-check-input me-2" type="checkbox" id="shopHeroEnabled" <?= !empty($shop['hero_enabled']) ? 'checked' : '' ?>>
                                <span><strong><?= e($tr('Верхний блок магазина', 'Top intro block', 'Верхній блок магазину', 'Gorny blok sklepu')) ?></strong><?= e($tr('Если выключить, страница начнется сразу с категорий.', 'If disabled, the page starts right from categories.', 'Якщо вимкнути, сторінка почнеться одразу з категорій.', 'Po wylaczeniu strona zacznie sie od kategorii.')) ?></span>
                            </label>
                            <label class="shop-admin-guide__item">
                                <input class="form-check-input me-2" type="checkbox" id="shopBalanceEnabled" <?= !empty($shop['show_balance']) ? 'checked' : '' ?>>
                                <span><strong><?= e($tr('Показывать баланс игрока', 'Show user balance', 'Показувати баланс гравця', 'Pokaz saldo gracza')) ?></strong><?= e($tr('Нужно только если вы хотите вывести баланс на витрине.', 'Useful only if you want the balance card visible on the storefront.', 'Потрібно лише якщо ви хочете вивести баланс на вітрині.', 'Przydatne tylko jesli chcesz pokazywac saldo na witrynie.')) ?></span>
                            </label>
                            <label class="shop-admin-guide__item">
                                <input class="form-check-input me-2" type="checkbox" id="shopStatusHintEnabled" <?= !empty($shop['show_status_hint']) ? 'checked' : '' ?>>
                                <span><strong><?= e($tr('Показывать текст про баланс', 'Show balance hint text', 'Показувати текст про баланс', 'Pokaz tekst o saldzie')) ?></strong><?= e($tr('Если выключено, игрок видит только кнопку покупки или пополнения без лишнего текста.', 'If disabled, the player only sees buy or top-up buttons without extra noise.', 'Якщо вимкнено, гравець бачить лише кнопку покупки або поповнення без зайвого тексту.', 'Po wylaczeniu gracz widzi tylko przycisk zakupu lub doladowania bez zbednego tekstu.')) ?></span>
                            </label>
                        </div>
                        <div class="shop-admin-card" style="padding:16px; background:rgba(0,0,0,.14);">
                            <h3 style="margin-bottom:6px;"><?= e($tr('Языки переводов магазина', 'Shop translation languages', 'Мови перекладу магазину', 'Jezyki tlumaczen sklepu')) ?></h3>
                            <p class="shop-admin-hint" style="margin-bottom:12px;"><?= e($tr('Основной язык магазина берется из настроек сайта. Дополнительные переводы включайте только если они реально нужны.', 'The main shop language comes from site settings. Enable extra translations only if you really need them.', 'Основна мова магазину береться з налаштувань сайту. Додаткові переклади вмикайте лише якщо вони справді потрібні.', 'Glowny jezyk sklepu bierze sie z ustawien strony. Dodatkowe tlumaczenia wlaczaj tylko jesli sa naprawde potrzebne.')) ?></p>
                            <div class="shop-admin-server-picks">
                                <?php foreach ($enabledSiteLanguages as $langCode): ?>
                                    <label>
                                        <input
                                            class="shop-editor-lang-toggle"
                                            type="checkbox"
                                            value="<?= e($langCode) ?>"
                                            <?= in_array($langCode, $shopEditorLangs, true) ? 'checked' : '' ?>
                                            <?= $langCode === $siteDefaultLang ? 'checked disabled' : '' ?>
                                        >
                                        <span>
                                            <?= e($shopLangLabels[$langCode] ?? strtoupper($langCode)) ?>
                                            <?= $langCode === $siteDefaultLang ? ' · ' . e($tr('основной', 'primary', 'основна', 'glowny')) : '' ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="shop-admin-lang-grid">
                            <?php foreach ($enabledSiteLanguages as $langCode): ?>
                                <div class="shop-lang-field" data-shop-lang-field="<?= e($langCode) ?>">
                                    <label class="form-label">Title (<?= strtoupper($langCode) ?>)</label>
                                    <input class="form-control shop-loc-input" data-target="title" data-lang="<?= e($langCode) ?>" value="<?= e($shop['title'][$langCode] ?? '') ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="shop-admin-lang-grid--full">
                            <?php foreach ($enabledSiteLanguages as $langCode): ?>
                                <div class="shop-lang-field" data-shop-lang-field="<?= e($langCode) ?>">
                                    <label class="form-label">Subtitle (<?= strtoupper($langCode) ?>)</label>
                                    <textarea class="form-control shop-loc-textarea" data-target="subtitle" data-lang="<?= e($langCode) ?>" rows="2"><?= e($shop['subtitle'][$langCode] ?? '') ?></textarea>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </article>

                <article class="shop-admin-card">
                    <h3><?= e($tr('Инфо-блок над товарами', 'Info block above products', 'Інфо-блок над товарами', 'Blok info nad produktami')) ?></h3>
                    <p class="shop-admin-hint"><?= e($tr('Старый блок со статистикой убран. Здесь можно включить короткое важное сообщение для покупателей.', 'The old stats block is removed. You can enable a short important message for buyers here.', 'Старий блок зі статистикою прибраний. Тут можна увімкнути коротке важливе повідомлення для покупців.', 'Stary blok statystyk jest usuniety. Tutaj mozesz wlaczyc wazna informacje dla kupujacych.')) ?></p>
                    <div class="shop-admin-stack">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="shopInfoEnabled" <?= !empty($shop['info_enabled']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="shopInfoEnabled"><?= e($tr('Показывать инфо-блок', 'Show info block', 'Показувати інфо-блок', 'Pokaz blok info')) ?></label>
                        </div>
                        <div class="shop-admin-lang-grid">
                            <?php foreach ($enabledSiteLanguages as $langCode): ?>
                                <div class="shop-lang-field" data-shop-lang-field="<?= e($langCode) ?>">
                                    <label class="form-label">Info title (<?= strtoupper($langCode) ?>)</label>
                                    <input class="form-control shop-loc-input" data-target="info_title" data-lang="<?= e($langCode) ?>" value="<?= e($shop['info_title'][$langCode] ?? '') ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="shop-admin-lang-grid--full">
                            <?php foreach ($enabledSiteLanguages as $langCode): ?>
                                <div class="shop-lang-field" data-shop-lang-field="<?= e($langCode) ?>">
                                    <label class="form-label">Info text (<?= strtoupper($langCode) ?>)</label>
                                    <textarea class="form-control shop-loc-textarea" data-target="info_text" data-lang="<?= e($langCode) ?>" rows="3"><?= e($shop['info_text'][$langCode] ?? '') ?></textarea>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <section class="shop-admin-pane" data-pane="categories">
            <article class="shop-admin-card">
                <div class="shop-admin-item__head">
                    <div>
                        <h3><?= e($tr('Категории магазина', 'Shop categories', 'Категорії магазину', 'Kategorie sklepu')) ?></h3>
                        <p class="shop-admin-hint"><?= e($tr('Чем больше категорий, тем уже карточка сама ужмется на витрине.', 'More categories automatically make cards narrower on the storefront.', 'Що більше категорій, то компактніше вони самі стануть на вітрині.', 'Im wiecej kategorii, tym bardziej karty same sie zwęzą na witrynie.')) ?></p>
                    </div>
                    <button type="button" class="admin-soft-btn" onclick="addCategory()"><i class="fas fa-plus me-2"></i><?= e($tr('Добавить категорию', 'Add category', 'Додати категорію', 'Dodaj kategorie')) ?></button>
                </div>
                <div class="shop-admin-list" id="categoriesList"></div>
            </article>
        </section>

        <section class="shop-admin-pane" data-pane="products">
            <article class="shop-admin-card">
                <div class="shop-admin-item__head">
                    <div>
                        <h3><?= e($tr('Товары и выдача', 'Products and delivery', 'Товари та видача', 'Produkty i dostawa')) ?></h3>
                        <p class="shop-admin-hint"><?= e($tr('Сначала товаров нет. Потом админ создает товар, выбирает срок в днях, тип выдачи и сервера.', 'Start with no products. Then create a product, choose periods in days, delivery type and servers.', 'Спочатку товарів немає. Потім адмін створює товар, обирає термін у днях, тип видачі та сервери.', 'Na poczatku nie ma produktow. Potem admin tworzy produkt, wybiera okres w dniach, typ dostawy i serwery.')) ?></p>
                    </div>
                    <button type="button" class="admin-soft-btn" onclick="addProduct()"><i class="fas fa-plus me-2"></i><?= e($tr('Добавить товар', 'Add product', 'Додати товар', 'Dodaj produkt')) ?></button>
                </div>
                <div class="shop-admin-actions mb-3">
                    <button type="button" class="admin-soft-btn" onclick="seedDemoShop()"><i class="fas fa-wand-magic-sparkles me-2"></i>Demo VIP</button>
                </div>
                <div class="shop-admin-guide mb-3">
                    <div class="shop-admin-guide__item">
                        <strong><?= e($tr('Картинка товара', 'Product image', 'Зображення С\'овару', 'Obraz produktu')) ?></strong>
                        <span><?= e($tr('Положите файл в modules/shop/assets/img и впишите тут только имя файла, например vip-premium.png.', 'Place the file in modules/shop/assets/img and enter only the filename here, for example vip-premium.png.', 'Покладіть файл у modules/shop/assets/img і впишіть тут лише його назву, наприклад vip-premium.png.', 'Umiesc plik w modules/shop/assets/img i wpisz tu tylko jego nazwe, na przyklad vip-premium.png.')) ?></span>
                    </div>
                    <div class="shop-admin-guide__item">
                        <strong><?= e($tr('Поле Group', 'Group field', 'Поле Group', 'Pole Group')) ?></strong>
                        <span><?= e($tr('Здесь пишется то, что выдается: VIP-группа, админ-группа или команда RCON. Название поля подскажется автоматически после выбора типа выдачи.', 'This is where you enter what gets issued: a VIP group, admin group or RCON command. The field label changes automatically after you choose a delivery type.', 'Тут пишеться те, що видається: VIP-група, адмін-група або команда RCON. Назва поля підкажеться автоматично після вибору типу видачі.', 'Tutaj wpisujesz to, co jest wydawane: grupe VIP, grupe admina albo komende RCON. Nazwa pola zmieni sie automatycznie po wyborze typu dostawy.')) ?></span>
                    </div>
                    <div class="shop-admin-guide__item">
                        <strong><?= e($tr('Сроки в днях', 'Periods in days', 'Терміни у днях', 'Okresy w dniach')) ?></strong>
                        <span><?= e($tr('0 = навсегда. Можно добавить 30, 90 и 0, чтобы у игрока было сразу несколько вариантов.', '0 = forever. You can add 30, 90 and 0 to give the player several options at once.', '0 = назавжди. Можна додати 30, 90 та 0, щоб гравець мав одразу кілька варіантів.', '0 = na zawsze. Mozesz dodac 30, 90 i 0, aby gracz od razu widzial kilka opcji.')) ?></span>
                    </div>
                </div>
                <div class="shop-products-workspace">
                    <aside class="shop-product-rail">
                        <div class="shop-product-rail__head">
                            <strong><?= e($tr('Список товаров', 'Product list', 'Список товарів', 'Lista produktow')) ?></strong>
                            <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="addProduct()" title="<?= e($tr('Добавить товар', 'Add product', 'Додати товар', 'Dodaj produkt')) ?>">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div id="productsList"></div>
                    </aside>

                    <section class="shop-product-editor" id="productEditor"></section>

                    <aside class="shop-product-sidecard">
                        <strong><?= e($tr('Быстрое добавление', 'Quick add', 'Швидке додавання', 'Szybkie dodawanie')) ?></strong>
                        <p><?= e($tr('Сначала создай категорию, потом добавь товар, выбери тип выдачи и впиши нужные группы. Редактируется только выбранный товар, поэтому больше не нужно листать всю простыню.', 'Create a category, add a product, choose delivery type and enter the required groups. Only the selected product is edited, so you no longer need to scroll through the whole page.', 'Спочатку створи категорію, потім додай товар, обери тип видачі та впиши потрібні групи. Редагується лише вибраний товар, тому більше не треба гортати всю сторінку.', 'Najpierw utworz kategorie, potem dodaj produkt, wybierz typ dostawy i wpisz wymagane grupy. Edytujesz tylko wybrany produkt, wiec nie musisz przewijac calej strony.')) ?></p>
                        <button type="button" class="admin-soft-btn" onclick="addProduct()"><i class="fas fa-plus me-2"></i><?= e($tr('Добавить пустой товар', 'Add empty product', 'Додати порожній товар', 'Dodaj pusty produkt')) ?></button>
                        <button type="button" class="admin-soft-btn" onclick="seedDemoShop()"><i class="fas fa-wand-magic-sparkles me-2"></i><?= e($tr('Добавить demo VIP', 'Add demo VIP', 'Додати demo VIP', 'Dodaj demo VIP')) ?></button>
                        <ul>
                            <li><?= e($tr('Для VIP укажи точное имя VIP-группы.', 'For VIP enter the exact VIP group name.', 'Для VIP вкажи точну назву VIP-групи.', 'Dla VIP wpisz dokladna nazwe grupy VIP.')) ?></li>
                            <li><?= e($tr('Для Admin System + VIP пиши в одно поле строго так: группаадминки;группавипки. Пример: moderator;premium.', 'For Admin System + VIP write one field strictly like this: adminGroup;vipGroup. Example: moderator;premium.', 'Для Admin System + VIP пиши в одне поле строго так: групаадмінки;групавіпки. Приклад: moderator;premium.', 'Dla Admin System + VIP wpisz w jednym polu dokladnie tak: grupaadmina;grupavip. Przyklad: moderator;premium.')) ?></li>
                            <li><?= e($tr('Для IksAdmin + VIP пиши в одно поле строго так: группаадминки;группавипки. Пример: helper;premium.', 'For IksAdmin + VIP write one field strictly like this: adminGroup;vipGroup. Example: helper;premium.', 'Для IksAdmin + VIP пиши в одне поле строго так: групаадмінки;групавіпки. Приклад: helper;premium.', 'Dla IksAdmin + VIP wpisz w jednym polu dokladnie tak: grupaadmina;grupavip. Przyklad: helper;premium.')) ?></li>
                            <li><?= e($tr('Для IksAdminNew + VIP пиши в одно поле строго так: группаадминки;группавипки. Пример: helper;premium.', 'For IksAdminNew + VIP write one field strictly like this: adminGroup;vipGroup. Example: helper;premium.', 'Для IksAdminNew + VIP пиши в одне поле строго так: групаадмінки;групавіпки. Приклад: helper;premium.', 'Dla IksAdminNew + VIP wpisz w jednym polu dokladnie tak: grupaadmina;grupavip. Przyklad: helper;premium.')) ?></li>
                        </ul>
                    </aside>
                </div>
            </article>

            <article class="shop-admin-card">
                <h3><?= e($tr('Резервный JSON', 'Backup JSON', 'Резервний JSON', 'Zapasowy JSON')) ?></h3>
                <p class="shop-admin-hint"><?= e($tr('Это запасной редактор на случай массовой вставки. Основная работа теперь выше.', 'This is a fallback editor for bulk paste. The main UI is above now.', 'Це запасний редактор для масової вставки. Основна робота тепер вище.', 'To zapasowy edytor do wklejania hurtowego. Główny interfejs jest wyżej.')) ?></p>
                <label class="form-label">Categories JSON</label>
                <textarea class="form-control shop-admin-json mb-3" id="categoriesJson"></textarea>
                <label class="form-label">Products JSON</label>
                <textarea class="form-control shop-admin-json" id="productsJson"></textarea>
            </article>
        </section>

        <section class="shop-admin-pane" data-pane="logs">
            <div class="shop-admin-grid">
                <article class="shop-admin-card">
                    <h3><?= e($tr('Лог покупок магазина', 'Shop purchase log', 'Лог покупок магазину', 'Log zakupow sklepu')) ?></h3>
                    <div class="shop-admin-actions mb-3">
                        <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="clearShopOrders()"><i class="fas fa-trash me-2"></i><?= e($tr('Очистить покупки', 'Clear purchases', 'Очистити покупки', 'Wyczysc zakupy')) ?></button>
                    </div>
                    <div class="shop-admin-list">
                        <?php if (!$orders): ?>
                            <div class="admin-empty-state">
                                <i class="fas fa-basket-shopping"></i>
                                <strong><?= e($tr('Покупок пока нет', 'No purchases yet', 'Покупок поки немає', 'Brak zakupow')) ?></strong>
                            </div>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <article class="shop-admin-log-row">
                                    <div class="shop-admin-log-badge"><?= e((string)($order['status'] ?? 'paid')) ?></div>
                                    <div class="shop-admin-log-main">
                                        <strong><?= e((string)($order['product_name'] ?? '')) ?> · <?= e((string)($order['steamid'] ?? '')) ?></strong>
                                        <span><?= e((string)($order['delivery_type'] ?? 'manual')) ?> · <?= e((string)($order['created_at'] ?? '')) ?></span>
                                    </div>
                                    <div class="shop-admin-log-side">
                                        <?= number_format((float)($order['price'] ?? 0), 2, '.', ' ') ?> <?= e((string)($order['currency'] ?? 'Yu')) ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="shop-admin-card">
                    <h3><?= e($tr('Ошибки и события', 'Errors and events', 'Помилки та події', 'Bledy i zdarzenia')) ?></h3>
                    <div class="shop-admin-actions mb-3">
                        <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="clearShopLogs()"><i class="fas fa-broom me-2"></i><?= e($tr('Очистить ошибки', 'Clear errors', 'Очистити помилки', 'Wyczysc bledy')) ?></button>
                    </div>
                    <div class="shop-admin-list">
                        <?php if (!$shopErrorLogs): ?>
                            <div class="admin-empty-state">
                                <i class="fas fa-shield-check"></i>
                                <strong><?= e($tr('Критичных логов нет', 'No critical logs found', 'Критичних логів немає', 'Brak krytycznych logow')) ?></strong>
                            </div>
                        <?php else: ?>
                            <?php foreach ($shopErrorLogs as $log): ?>
                                <article class="shop-admin-log-row">
                                    <div class="shop-admin-log-badge"><?= e((string)($log['level'] ?? 'info')) ?></div>
                                    <div class="shop-admin-log-main">
                                        <strong><?= e((string)($log['message'] ?? '')) ?></strong>
                                        <span><?= e(trim((string)($log['time'] ?? '') . '  ' . (string)($log['channel'] ?? ''))) ?></span>
                                    </div>
                                    <div class="shop-admin-log-side">
                                        <?= e((string)($log['level'] ?? 'info')) ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        </section>
    </div>
</div>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
const shopDefaultLang = <?= jsonForHtml($siteDefaultLang, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const shopEnabledLangs = <?= jsonForHtml(array_values($enabledSiteLanguages), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
let shopLangs = <?= jsonForHtml(array_values($shopEditorLangs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const shopServers = <?= jsonForHtml(array_map(static function (array $server): array {
    return ['id' => (string)($server['id'] ?? ''), 'name' => (string)($server['name'] ?? ''), 'mode' => (string)($server['mode'] ?? '')];
}, $servers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const shopText = {
    saved: <?= json_encode($tr('Магазин сохранен', 'Shop saved', 'Магазин збережено', 'Sklep zapisany')) ?>,
    error: <?= json_encode($tr('Не удалось сохранить магазин', 'Failed to save shop', 'Не вдалося зберегти магазин', 'Nie udalo sie zapisac sklepu')) ?>,
    backupWarning: <?= json_encode($tr('Магазин сохранён, но backup создать не удалось', 'Shop saved, but backup could not be created', 'Магазин збережено, але backup створити не вдалося', 'Sklep zapisano, ale nie udalo sie utworzyc backupu')) ?>,
    backupName: <?= json_encode($tr('Название backup', 'Backup name', 'Назва backup', 'Nazwa backupu')) ?>,
    backupCreated: <?= json_encode($tr('Backup создан', 'Backup created', 'Backup створено', 'Backup utworzony')) ?>,
    noBackups: <?= json_encode($tr('Резервных копий пока нет', 'No backups yet', 'Резервних копій ще немає', 'Brak backupow')) ?>,
    restoreConfirm: <?= json_encode($tr('Восстановить эту версию магазина?', 'Restore this shop version?', 'Відновити цю версію магазину?', 'Przywroc te wersje sklepu?')) ?>,
    deleteBackupConfirm: <?= json_encode($tr('Удалить этот backup без возможности восстановления?', 'Delete this backup permanently?', 'Видалити цей backup без можливості відновлення?', 'Usunac ten backup bezpowrotnie?')) ?>,
    restored: <?= json_encode($tr('Прошлая версия восстановлена', 'Previous version restored', 'Минулу версію відновлено', 'Przywrocono poprzednia wersje')) ?>,
    removeConfirm: <?= json_encode($tr('Удалить этот элемент?', 'Delete this item?', 'Видалити цей елемент?', 'Usunac ten element?')) ?>,
    category: <?= json_encode($tr('Категория', 'Category', 'Категорія', 'Kategoria')) ?>,
    product: <?= json_encode($tr('Товар', 'Product', 'Товар', 'Produkt')) ?>,
    forever: <?= json_encode($tr('Навсегда', 'Forever', 'Назавжди', 'Na zawsze')) ?>,
    noProducts: <?= json_encode($tr('Товаров пока нет. Нажми "Добавить товар".', 'No products yet. Click "Add product".', 'Товарів поки немає. Натисни "Додати товар".', 'Nie ma jeszcze produktow. Kliknij "Dodaj produkt".')) ?>,
    editorTitle: <?= json_encode($tr('Редактор товара', 'Product editor', 'Редактор товару', 'Edytor produktu')) ?>,
    editorHint: <?= json_encode($tr('Редактируется только выбранный товар. Так проще не потеряться и не листать всю страницу.', 'Only the selected product is edited. This makes the page easier to manage and removes endless scrolling.', 'Редагується лише вибраний товар. Так простіше не загубитися й не гортати всю сторінку.', 'Edytujesz tylko wybrany produkt. Tak latwiej sie nie pogubic i nie przewijac calej strony.')) ?>,
    basicSettings: <?= json_encode($tr('Основные настройки', 'Basic settings', 'Основні налаштування', 'Ustawienia podstawowe')) ?>,
    translations: <?= json_encode($tr('Переводы и тексты', 'Translations and texts', 'Переклади й тексти', 'Tlumaczenia i teksty')) ?>,
    periods: <?= json_encode($tr('Сроки и цены', 'Periods and prices', 'Терміни й ціни', 'Okresy i ceny')) ?>,
    sections: <?= json_encode($tr('Секции модалки', 'Modal sections', 'Секції модалки', 'Sekcje modalu')) ?>,
    servers: <?= json_encode($tr('Серверы', 'Servers', 'Сервери', 'Serwery')) ?>,
    idLabel: <?= json_encode($tr('ID', 'ID', 'ID', 'ID')) ?>,
    sortLabel: <?= json_encode($tr('Порядок', 'Sort', 'Порядок', 'Sortowanie')) ?>,
    imageFile: <?= json_encode($tr('Файл картинки', 'Image file', 'Файл картинки', 'Plik obrazka')) ?>,
    currencyLabel: <?= json_encode($tr('Валюта', 'Currency', 'Валюта', 'Waluta')) ?>,
    deliveryTypeLabel: <?= json_encode($tr('Тип выдачи', 'Delivery type', 'Тип видачі', 'Typ dostawy')) ?>,
    serverModeLabel: <?= json_encode($tr('Режим серверов', 'Server mode', 'Режим серверів', 'Tryb serwerow')) ?>,
    allServers: <?= json_encode($tr('Все серверы', 'All servers', 'Усі сервери', 'Wszystkie serwery')) ?>,
    selectedServers: <?= json_encode($tr('Только выбранные', 'Selected servers', 'Лише вибрані', 'Wybrane serwery')) ?>,
    enabledLabel: <?= json_encode($tr('Включено', 'Enabled', 'Увімкнено', 'Wlaczone')) ?>,
    typeHelpTitle: <?= json_encode($tr('Что вводить сюда', 'How this type works', 'Що вводити сюди', 'Co wpisac tutaj')) ?>,
    addPeriodLabel: <?= json_encode($tr('Добавить срок', 'Add period', 'Додати термін', 'Dodaj okres')) ?>
};

const deliveryTypes = [
    { value: 'vip', label: 'VIP' },
    { value: 'admin_system', label: 'Admin System' },
    { value: 'iksadmin', label: 'IksAdmin' },
    { value: 'iksadminnew', label: 'IksAdminNew' },
    { value: 'admin_system_vip', label: 'Admin System + VIP' },
    { value: 'iksadmin_vip', label: 'IksAdmin + VIP' },
    { value: 'iksadminnew_vip', label: 'IksAdminNew + VIP' },
    { value: 'rcon', label: 'RCON' }
];

const deliveryTypeMeta = {
    vip: {
        valueLabel: 'VIP group',
        valuePlaceholder: 'premium',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Enter the exact VIP group name from the server. Example: premium'
    },
    admin_system: {
        valueLabel: 'Admin System group',
        valuePlaceholder: 'moderator',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Enter the exact Admin System group name. Example: moderator'
    },
    iksadmin: {
        valueLabel: 'IksAdmin group',
        valuePlaceholder: 'helper',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Enter the exact classic IksAdmin group name. Example: helper'
    },
    iksadminnew: {
        valueLabel: 'IksAdminNew group',
        valuePlaceholder: 'helper',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Enter the exact IksAdminNew group name. Example: helper'
    },
    admin_system_vip: {
        valueLabel: 'Groups (admin;vip)',
        valuePlaceholder: 'moderator;premium',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Write exactly like this: adminGroup;vipGroup. Example: moderator;premium'
    },
    iksadmin_vip: {
        valueLabel: 'Groups (admin;vip)',
        valuePlaceholder: 'helper;premium',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Write exactly like this: adminGroup;vipGroup. Example: helper;premium'
    },
    iksadminnew_vip: {
        valueLabel: 'Groups (admin;vip)',
        valuePlaceholder: 'helper;premium',
        extraLabel: '',
        extraPlaceholder: '',
        help: 'Write exactly like this: adminGroup;vipGroup. Example: helper;premium'
    },
    rcon: {
        valueLabel: 'RCON command',
        valuePlaceholder: 'css_vip_adduser {steamid} premium {seconds}',
        extraLabel: 'Second command',
        extraPlaceholder: 'Optional',
        help: 'The command is executed immediately on the target servers. You can use {steamid}, {accountid}, {days} and {seconds}.'
    }
};

const shopState = {
    title: <?= jsonForHtml($shop['title'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    subtitle: <?= jsonForHtml($shop['subtitle'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    info_title: <?= jsonForHtml($shop['info_title'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    info_text: <?= jsonForHtml($shop['info_text'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    purchase_webhook_url: <?= jsonForHtml((string)($shop['purchase_webhook_url'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    purchase_webhook_role_id: <?= jsonForHtml((string)($shop['purchase_webhook_role_id'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    enabled: <?= json_encode(!empty($shop['enabled'])) ?>,
    hero_enabled: <?= json_encode(!empty($shop['hero_enabled'])) ?>,
    editor_languages: <?= jsonForHtml(array_values($shopEditorLangs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    cards_per_row: <?= json_encode((int)($shop['cards_per_row'] ?? 4)) ?>,
    info_enabled: <?= json_encode(!empty($shop['info_enabled'])) ?>,
    modes_enabled: <?= json_encode(!empty($shop['modes_enabled'])) ?>,
    modes: <?= jsonForHtml($shop['modes'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    benefits: <?= jsonForHtml($shop['benefits'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    categories: <?= jsonForHtml($shop['categories'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    products: <?= jsonForHtml($shop['products'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
    active_product_index: 0
};

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' }[ch]));
}

function removeLegacyGeneralFields() {
    ['shopCurrency', 'shopBalanceEnabled', 'shopStatusHintEnabled'].forEach((id) => {
        const input = document.getElementById(id);
        input?.closest('div, label')?.remove();
    });
}

function syncGeneralInputs() {
    document.querySelectorAll('.shop-loc-input, .shop-loc-textarea').forEach((input) => {
        const target = input.dataset.target;
        const lang = input.dataset.lang;
        if (!shopState[target]) {
            shopState[target] = {};
        }
        shopState[target][lang] = input.value;
    });
    shopState.enabled = document.getElementById('shopEnabled').checked;
    shopState.info_enabled = document.getElementById('shopInfoEnabled').checked;
    shopState.hero_enabled = document.getElementById('shopHeroEnabled').checked;
    shopState.purchase_webhook_url = String(document.getElementById('shopPurchaseWebhookUrl')?.value || '').trim();
    shopState.purchase_webhook_role_id = String(document.getElementById('shopPurchaseWebhookRoleId')?.value || '').replace(/\D+/g, '');
    shopState.editor_languages = Array.from(document.querySelectorAll('.shop-editor-lang-toggle:checked'))
        .map((input) => String(input.value || '').trim())
        .filter((lang, index, array) => lang && array.indexOf(lang) === index);
    if (!shopState.editor_languages.includes(shopDefaultLang)) {
        shopState.editor_languages.unshift(shopDefaultLang);
    }
    shopState.cards_per_row = Math.min(6, Math.max(3, Number(document.getElementById('shopCardsPerRow').value || 4)));
}

function applyGeneralLanguageVisibility() {
    document.querySelectorAll('[data-shop-lang-field]').forEach((node) => {
        const lang = String(node.getAttribute('data-shop-lang-field') || '');
        node.hidden = !shopLangs.includes(lang);
    });
}

function updateShopEditorLanguages() {
    const selected = Array.from(document.querySelectorAll('.shop-editor-lang-toggle:checked'))
        .map((input) => String(input.value || '').trim())
        .filter((lang, index, array) => lang && array.indexOf(lang) === index);
    if (!selected.includes(shopDefaultLang)) {
        selected.unshift(shopDefaultLang);
    }
    shopLangs = selected.filter((lang) => shopEnabledLangs.includes(lang) || lang === shopDefaultLang);
    shopState.editor_languages = [...shopLangs];
    applyGeneralLanguageVisibility();
    renderCategories();
    renderProducts();
}

function syncJsonEditors() {
    const categoriesJson = document.getElementById('categoriesJson');
    const productsJson = document.getElementById('productsJson');
    if (categoriesJson) {
        categoriesJson.value = JSON.stringify(shopState.categories, null, 2);
    }
    if (productsJson) {
        productsJson.value = JSON.stringify(shopState.products, null, 2);
    }
}

function cleanShopText(value) {
    return String(value ?? '')
        .replace(/\u00a0/g, ' ')
        .replace(/[ \t]+/g, ' ')
        .replace(/\r\n/g, '\n')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}

function sanitizeShopState() {
    const categoryIds = new Set();
    shopState.categories = (Array.isArray(shopState.categories) ? shopState.categories : []).map((category, index) => {
        const safe = category && typeof category === 'object' ? category : {};
        const idBase = String(safe.id || `category-${index + 1}`).trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '') || `category-${index + 1}`;
        let id = idBase;
        let suffix = 2;
        while (categoryIds.has(id)) {
            id = `${idBase}-${suffix++}`;
        }
        categoryIds.add(id);
        const name = safe.name && typeof safe.name === 'object' ? safe.name : {};
        const subtitle = safe.subtitle && typeof safe.subtitle === 'object' ? safe.subtitle : {};
        return {
            ...safe,
            id,
            enabled: safe.enabled !== false,
            accent: cleanShopText(safe.accent || '#f4f4f4') || '#f4f4f4',
            sort: index,
            name: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, cleanShopText(name[lang] || '')])),
            subtitle: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, cleanShopText(subtitle[lang] || '')]))
        };
    });

    const validCategoryIds = new Set(shopState.categories.map((category) => String(category.id)));
    const productIds = new Set();
    shopState.products = (Array.isArray(shopState.products) ? shopState.products : []).map((product, index) => {
        const safe = product && typeof product === 'object' ? product : {};
        const idBase = String(safe.id || `product-${index + 1}`).trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '') || `product-${index + 1}`;
        let id = idBase;
        let suffix = 2;
        while (productIds.has(id)) {
            id = `${idBase}-${suffix++}`;
        }
        productIds.add(id);
        const name = safe.name && typeof safe.name === 'object' ? safe.name : {};
        const description = safe.description && typeof safe.description === 'object' ? safe.description : {};
        const badge = safe.badge && typeof safe.badge === 'object' ? safe.badge : {};
        const details = safe.details && typeof safe.details === 'object' ? safe.details : {};
        const category = validCategoryIds.has(String(safe.category || '')) ? String(safe.category) : String(shopState.categories[0]?.id || 'general');
        const periods = (Array.isArray(safe.periods) ? safe.periods : [])
            .map((period) => ({
                days: Math.max(0, Number(period?.days || 0)),
                price: Math.max(0, Number(period?.price || 0)),
                old_price: Math.max(0, Number(period?.old_price || 0)),
            }))
            .filter((period) => Number.isFinite(period.days) && Number.isFinite(period.price) && Number.isFinite(period.old_price));
        return {
            ...safe,
            id,
            enabled: safe.enabled !== false,
            media_enabled: safe.media_enabled !== false,
            image: cleanShopText(safe.image || ''),
            delivery_type: String(safe.delivery_type || 'vip') === 'manual' ? 'vip' : String(safe.delivery_type || 'vip'),
            delivery_value: cleanShopText(safe.delivery_value || ''),
            delivery_extra: cleanShopText(safe.delivery_extra || ''),
            sort: index,
            name: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, cleanShopText(name[lang] || '')])),
            description: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, cleanShopText(description[lang] || '')])),
            badge: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, cleanShopText(badge[lang] || '')])),
            details: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, Array.isArray(details[lang]) ? details[lang].map(cleanShopText).filter(Boolean) : cleanShopText(details[lang] || '').split(/\r\n|\r|\n/).map(cleanShopText).filter(Boolean)])),
            periods: periods.length ? periods : [{ days: 30, price: 0, old_price: 0 }],
        };
    });
}

function readJsonEditors() {
    const categoriesJson = document.getElementById('categoriesJson');
    const productsJson = document.getElementById('productsJson');
    try { if (categoriesJson) shopState.categories = JSON.parse(categoriesJson.value || '[]'); } catch (error) {}
    try { if (productsJson) shopState.products = JSON.parse(productsJson.value || '[]'); } catch (error) {}
    sanitizeShopState();
}

function localFieldInputs(target, langMap, multiline = false) {
    return shopLangs.map((lang) => `
        <div>
            <label class="form-label">${target} (${lang.toUpperCase()})</label>
            ${multiline
                ? `<textarea class="form-control" rows="2" oninput="updateLocalized('${target}', '${lang}', this.value)">${escapeHtml(langMap?.[lang] || '')}</textarea>`
                : `<input class="form-control" value="${escapeHtml(langMap?.[lang] || '')}" oninput="updateLocalized('${target}', '${lang}', this.value)">`}
        </div>
    `).join('');
}

function renderCategories() {
    const root = document.getElementById('categoriesList');
    root.innerHTML = '';
    shopState.categories.forEach((category, index) => {
        const item = document.createElement('article');
        item.className = 'shop-admin-item';
        item.innerHTML = `
            <div class="shop-admin-item__head">
                <div>
                    <div class="shop-admin-item__title">${escapeHtml(category.name?.[shopLangs[0]] || category.id || shopText.category)}</div>
                    <div class="shop-admin-item__meta">${escapeHtml(category.id || '')}</div>
                </div>
                <div class="shop-admin-actions">
                    <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="moveCategory(${index}, -1)"><i class="fas fa-arrow-up"></i></button>
                    <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="moveCategory(${index}, 1)"><i class="fas fa-arrow-down"></i></button>
                    <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="duplicateCategory(${index})"><i class="fas fa-copy"></i></button>
                    <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="removeCategory(${index})"><i class="fas fa-trash"></i></button>
                </div>
            </div>
            <div class="shop-admin-item__grid">
                <div><label class="form-label">ID</label><input class="form-control" value="${escapeHtml(category.id || '')}" onchange="updateCategory(${index}, 'id', this.value)"></div>
                <div><label class="form-label">Accent</label><input class="form-control" value="${escapeHtml(category.accent || '#f4f4f4')}" onchange="updateCategory(${index}, 'accent', this.value)"></div>
                <div><label class="form-label">Sort</label><input class="form-control" type="number" value="${Number(category.sort || index)}" onchange="updateCategory(${index}, 'sort', Number(this.value || 0))"></div>
            </div>
            <div class="form-check form-switch mt-3">
                <input class="form-check-input" type="checkbox" ${category.enabled !== false ? 'checked' : ''} onchange="updateCategory(${index}, 'enabled', this.checked)">
                <label class="form-check-label">Enabled</label>
            </div>
            <div class="shop-admin-sep"></div>
            <div class="shop-admin-lang-grid">
                ${shopLangs.map((lang) => `
                    <div>
                        <label class="form-label">Name (${lang.toUpperCase()})</label>
                        <input class="form-control" value="${escapeHtml(category.name?.[lang] || '')}" onchange="updateCategoryLocalized(${index}, 'name', '${lang}', this.value)">
                    </div>
                `).join('')}
            </div>
            <div class="shop-admin-lang-grid">
                ${shopLangs.map((lang) => `
                    <div>
                        <label class="form-label">Subtitle (${lang.toUpperCase()})</label>
                        <input class="form-control" value="${escapeHtml(category.subtitle?.[lang] || '')}" onchange="updateCategoryLocalized(${index}, 'subtitle', '${lang}', this.value)">
                    </div>
                `).join('')}
            </div>
        `;
        root.appendChild(item);
    });
    syncJsonEditors();
}

function renderPeriods(index) {
    return (shopState.products[index].periods || []).map((period, periodIndex) => `
        <div class="shop-admin-period">
            <input class="form-control" type="number" min="0" value="${Number(period.days || 0)}" oninput="updatePeriod(${index}, ${periodIndex}, 'days', Number(this.value || 0))" placeholder="Days">
            <input class="form-control" type="number" step="0.01" min="0" value="${Number(period.price || 0)}" oninput="updatePeriod(${index}, ${periodIndex}, 'price', Number(this.value || 0))" placeholder="Price">
            <input class="form-control" type="number" step="0.01" min="0" value="${Number(period.old_price || 0)}" oninput="updatePeriod(${index}, ${periodIndex}, 'old_price', Number(this.value || 0))" placeholder="Old price">
            <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="removePeriod(${index}, ${periodIndex})"><i class="fas fa-trash"></i></button>
        </div>
    `).join('');
}

function ensureFeatureGroups(product) {
    if (!Array.isArray(product.feature_groups)) {
        product.feature_groups = [];
    }
    product.feature_groups.forEach((group, index) => {
        if (!group || typeof group !== 'object') {
            product.feature_groups[index] = {};
        }
        if (!group.id) {
            group.id = `group-${index + 1}`;
        }
        if (!group.title || typeof group.title !== 'object') {
            group.title = Object.fromEntries(shopEnabledLangs.map((lang) => [lang, '']));
        }
        if (!group.items || typeof group.items !== 'object') {
            group.items = Object.fromEntries(shopEnabledLangs.map((lang) => [lang, []]));
        }
    });
}

function normalizeProductDeliveryType(product) {
    const allowed = deliveryTypes.map((type) => type.value);
    if (!allowed.includes(String(product.delivery_type || ''))) {
        product.delivery_type = 'vip';
    }
}

function deliveryTypeLabel(value) {
    return deliveryTypes.find((type) => type.value === value)?.label || 'VIP';
}

function renderFeatureGroupsEditor(productIndex) {
    const product = shopState.products[productIndex];
    ensureFeatureGroups(product);
    return `
        <div class="shop-admin-item__head">
            <div>
                <div class="shop-admin-item__title">Modal sections</div>
                <div class="shop-admin-item__meta">These sections open inside the product modal: General, PUBLIC, AWP and any other mode you need.</div>
            </div>
            <button type="button" class="admin-soft-btn" onclick="addFeatureGroup(${productIndex})"><i class="fas fa-plus me-2"></i>Add section</button>
        </div>
        ${(product.feature_groups || []).map((group, groupIndex) => `
            <div class="shop-admin-feature-group">
                <div class="shop-admin-feature-group__head">
                    <div class="shop-admin-feature-group__title">${escapeHtml(group.title?.[shopLangs[0]] || group.id || `Section ${groupIndex + 1}`)}</div>
                    <div class="shop-admin-actions">
                        <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="moveFeatureGroup(${productIndex}, ${groupIndex}, -1)"><i class="fas fa-arrow-up"></i></button>
                        <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="moveFeatureGroup(${productIndex}, ${groupIndex}, 1)"><i class="fas fa-arrow-down"></i></button>
                        <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="removeFeatureGroup(${productIndex}, ${groupIndex})"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
                <div class="shop-admin-feature-group__body">
                    <div>
                        <label class="form-label">Section ID</label>
                        <input class="form-control" value="${escapeHtml(group.id || '')}" oninput="updateFeatureGroup(${productIndex}, ${groupIndex}, 'id', this.value)" placeholder="public">
                    </div>
                    <div class="shop-admin-lang-grid">
                        ${shopLangs.map((lang) => `
                            <div>
                                <label class="form-label">Section title (${lang.toUpperCase()})</label>
                                <input class="form-control" value="${escapeHtml(group.title?.[lang] || '')}" oninput="updateFeatureGroupLocalized(${productIndex}, ${groupIndex}, 'title', '${lang}', this.value)" placeholder="Mode PUBLIC">
                            </div>
                        `).join('')}
                    </div>
                    <div class="shop-admin-lang-grid--full">
                        ${shopLangs.map((lang) => `
                            <div>
                                <label class="form-label">Items (${lang.toUpperCase()})</label>
                                <textarea class="form-control" rows="4" oninput="updateFeatureGroupItems(${productIndex}, ${groupIndex}, '${lang}', this.value)" placeholder="One feature per line">${escapeHtml((group.items?.[lang] || []).join('\n'))}</textarea>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
        `).join('')}
    `;
}

function normalizeActiveProductIndex() {
    if (!shopState.products.length) {
        shopState.active_product_index = 0;
        return;
    }
    if (Number(shopState.active_product_index) < 0 || Number(shopState.active_product_index) >= shopState.products.length) {
        shopState.active_product_index = 0;
    }
}

function selectProduct(index) {
    shopState.active_product_index = Number(index || 0);
    renderProducts();
}

function renderProductCards() {
    const root = document.getElementById('productsList');
    root.innerHTML = '';
    if (!shopState.products.length) {
        root.innerHTML = `<div class="shop-product-empty">${escapeHtml(shopText.noProducts)}</div>`;
        return;
    }
    shopState.products.forEach((product, index) => {
        normalizeProductDeliveryType(product);
        const selected = Number(shopState.active_product_index) === index;
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `shop-product-card${selected ? ' is-active' : ''}`;
        button.innerHTML = `
            <strong>${escapeHtml(product.name?.[shopLangs[0]] || product.id || shopText.product)}</strong>
            <span>${escapeHtml(product.category || '')} · ${escapeHtml(product.delivery_type || 'manual')}</span>
            <small>${escapeHtml(product.id || '')}</small>
        `;
        button.addEventListener('click', () => selectProduct(index));
        root.appendChild(button);
    });
}

function renderCategorySelect(productIndex, product) {
    if (!shopState.categories.length) {
        return `<input class="form-control" value="${escapeHtml(product.category || '')}" oninput="updateProduct(${productIndex}, 'category', this.value)">`;
    }
    return `
        <select class="form-select" onchange="updateProductAndRender(${productIndex}, 'category', this.value)">
            ${shopState.categories.map((category) => `
                <option value="${escapeHtml(category.id || '')}" ${String(product.category || '') === String(category.id || '') ? 'selected' : ''}>
                    ${escapeHtml(category.name?.[shopLangs[0]] || category.id || shopText.category)}
                </option>
            `).join('')}
        </select>
    `;
}

function renderActiveProductEditor() {
    const root = document.getElementById('productEditor');
    normalizeActiveProductIndex();
    const product = shopState.products[shopState.active_product_index];
    if (!product) {
        root.innerHTML = `<div class="shop-product-empty">${escapeHtml(shopText.noProducts)}</div>`;
        return;
    }

    const index = Number(shopState.active_product_index);
    const selectedIds = new Set((product.server_ids || []).map((id) => String(id)));
    normalizeProductDeliveryType(product);
    const meta = deliveryTypeMeta[product.delivery_type || 'vip'] || deliveryTypeMeta.vip;

    root.innerHTML = `
        <div class="shop-product-editor__head">
            <div class="shop-product-editor__title">
                <strong>${escapeHtml(product.name?.[shopLangs[0]] || product.id || shopText.editorTitle)}</strong>
                <span>${escapeHtml(shopText.editorHint)}</span>
            </div>
            <div class="shop-admin-actions">
                <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="moveProduct(${index}, -1)"><i class="fas fa-arrow-up"></i></button>
                <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="moveProduct(${index}, 1)"><i class="fas fa-arrow-down"></i></button>
                <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="duplicateProduct(${index})"><i class="fas fa-copy"></i></button>
                <button type="button" class="admin-soft-btn shop-admin-btn-sm" onclick="removeProduct(${index})"><i class="fas fa-trash"></i></button>
            </div>
        </div>

        <section class="shop-product-section">
            <strong>${escapeHtml(shopText.basicSettings)}</strong>
            <div class="shop-product-grid-3 mt-3">
                <div><label class="form-label">${escapeHtml(shopText.idLabel)}</label><input class="form-control" value="${escapeHtml(product.id || '')}" oninput="updateProduct(${index}, 'id', this.value)"></div>
                <div><label class="form-label">${escapeHtml(shopText.category)}</label>${renderCategorySelect(index, product)}</div>
                <div><label class="form-label">${escapeHtml(shopText.sortLabel)}</label><input class="form-control" type="number" value="${Number(product.sort || index)}" oninput="updateProduct(${index}, 'sort', Number(this.value || 0))"></div>
                <div><label class="form-label">${escapeHtml(shopText.imageFile)}</label><input class="form-control" value="${escapeHtml(product.image || '')}" oninput="updateProduct(${index}, 'image', this.value)" placeholder="vip-premium.png / vip.mp4 / modules/shop/assets/img/vip-premium.png / https://site/image.png"><div class="shop-admin-inline-note">PNG, JPG, WEBP, GIF, MP4, WEBM. If the file is in <code>modules/shop/assets/img</code>, you can enter only the filename like <code>vip-premium.png</code> or <code>promo.mp4</code>.</div></div>
                <div><label class="form-label">${escapeHtml(shopText.deliveryTypeLabel)}</label>
                    <select class="form-select" onchange="updateProductAndRender(${index}, 'delivery_type', this.value)">
                        ${deliveryTypes.map((type) => `<option value="${type.value}" ${product.delivery_type === type.value ? 'selected' : ''}>${type.label}</option>`).join('')}
                    </select>
                </div>
                <div><label class="form-label">${escapeHtml(meta.valueLabel)}</label><input class="form-control" value="${escapeHtml(product.delivery_value || '')}" oninput="updateProduct(${index}, 'delivery_value', this.value)" placeholder="${escapeHtml(meta.valuePlaceholder)}"></div>
                ${meta.extraLabel ? `<div><label class="form-label">${escapeHtml(meta.extraLabel)}</label><input class="form-control" value="${escapeHtml(product.delivery_extra || '')}" oninput="updateProduct(${index}, 'delivery_extra', this.value)" placeholder="${escapeHtml(meta.extraPlaceholder)}"></div>` : ''}
                <div><label class="form-label">${escapeHtml(shopText.serverModeLabel)}</label>
                    <select class="form-select" onchange="updateProductAndRender(${index}, 'server_mode', this.value)">
                        <option value="all" ${product.server_mode !== 'selected' ? 'selected' : ''}>${escapeHtml(shopText.allServers)}</option>
                        <option value="selected" ${product.server_mode === 'selected' ? 'selected' : ''}>${escapeHtml(shopText.selectedServers)}</option>
                    </select>
                </div>
            </div>
            <div class="shop-admin-help">
                <strong>${escapeHtml(shopText.typeHelpTitle)}</strong>
                <p>${escapeHtml(meta.help)}</p>
            </div>
            <div class="form-check form-switch mt-3">
                <input class="form-check-input" type="checkbox" ${product.enabled !== false ? 'checked' : ''} onchange="updateProductAndRender(${index}, 'enabled', this.checked)">
                <label class="form-check-label">${escapeHtml(shopText.enabledLabel)}</label>
            </div>
            <div class="form-check form-switch mt-2">
                <input class="form-check-input" type="checkbox" ${product.media_enabled !== false ? 'checked' : ''} onchange="updateProductAndRender(${index}, 'media_enabled', this.checked)">
                <label class="form-check-label">Show product media</label>
            </div>
        </section>

        <details class="shop-product-section" open>
            <summary>${escapeHtml(shopText.translations)}</summary>
            <div class="shop-product-grid-2">
                ${shopLangs.map((lang) => `
                    <div>
                        <label class="form-label">Name (${lang.toUpperCase()})</label>
                        <input class="form-control" value="${escapeHtml(product.name?.[lang] || '')}" oninput="updateProductLocalized(${index}, 'name', '${lang}', this.value)">
                    </div>
                `).join('')}
            </div>
            <div class="shop-product-grid-2 mt-3">
                ${shopLangs.map((lang) => `
                    <div>
                        <label class="form-label">Badge (${lang.toUpperCase()})</label>
                        <input class="form-control" value="${escapeHtml(product.badge?.[lang] || '')}" oninput="updateProductLocalized(${index}, 'badge', '${lang}', this.value)">
                    </div>
                `).join('')}
            </div>
            <div class="shop-admin-lang-grid--full mt-3">
                ${shopLangs.map((lang) => `
                    <div>
                        <label class="form-label">Description (${lang.toUpperCase()})</label>
                        <textarea class="form-control" rows="2" oninput="updateProductLocalized(${index}, 'description', '${lang}', this.value)">${escapeHtml(product.description?.[lang] || '')}</textarea>
                    </div>
                `).join('')}
            </div>
            <div class="shop-admin-lang-grid--full mt-3">
                ${shopLangs.map((lang) => `
                    <div>
                        <label class="form-label">General features (${lang.toUpperCase()})</label>
                        <textarea class="form-control" rows="3" oninput="updateProductDetails(${index}, '${lang}', this.value)">${escapeHtml((product.details?.[lang] || []).join('\n'))}</textarea>
                    </div>
                `).join('')}
            </div>
        </details>

        <details class="shop-product-section" open>
            <summary>${escapeHtml(shopText.periods)}</summary>
            <div class="shop-admin-item__head mt-3">
                <div class="shop-admin-item__meta">Use days. 0 means forever.</div>
                <button type="button" class="admin-soft-btn" onclick="addPeriod(${index})"><i class="fas fa-plus me-2"></i>${escapeHtml(shopText.addPeriodLabel)}</button>
            </div>
            <div class="shop-admin-periods">${renderPeriods(index)}</div>
        </details>

        <details class="shop-product-section">
            <summary>${escapeHtml(shopText.sections)}</summary>
            <div class="mt-3">${renderFeatureGroupsEditor(index)}</div>
        </details>

        <details class="shop-product-section">
            <summary>${escapeHtml(shopText.servers)}</summary>
            <div class="shop-admin-server-picks mt-3">
                ${shopServers.map((server) => `
                    <label>
                        <input type="checkbox" ${selectedIds.has(String(server.id)) ? 'checked' : ''} onchange="toggleServer(${index}, '${server.id}', this.checked)">
                        <span>${escapeHtml(server.name)}${server.mode ? ' · ' + escapeHtml(server.mode) : ''}</span>
                    </label>
                `).join('')}
            </div>
        </details>
    `;
}

function renderProducts() {
    normalizeActiveProductIndex();
    renderProductCards();
    renderActiveProductEditor();
    syncJsonEditors();
}

function updateLocalized(target, lang, value) {
    if (!shopState[target]) shopState[target] = {};
    shopState[target][lang] = value;
}

function updateCategory(index, key, value) {
    shopState.categories[index][key] = value;
    renderCategories();
    renderProducts();
}

function updateCategoryLocalized(index, key, lang, value) {
    if (!shopState.categories[index][key]) shopState.categories[index][key] = {};
    shopState.categories[index][key][lang] = value;
    renderCategories();
    renderProducts();
    syncJsonEditors();
}

function updateProduct(index, key, value) {
    shopState.products[index][key] = value;
    syncJsonEditors();
}

function updateProductAndRender(index, key, value) {
    shopState.products[index][key] = value;
    renderProducts();
}

function updateProductLocalized(index, key, lang, value) {
    if (!shopState.products[index][key]) shopState.products[index][key] = {};
    shopState.products[index][key][lang] = value;
    if (key === 'name' && String(lang) === String(shopLangs[0] || '')) {
        renderProductCards();
        if (Number(shopState.active_product_index) === Number(index)) {
            const titleNode = document.querySelector('.shop-product-editor__title strong');
            if (titleNode) {
                titleNode.textContent = String(value || shopState.products[index].id || shopText.editorTitle);
            }
        }
    }
    syncJsonEditors();
}

function updateProductDetails(index, lang, value) {
    if (!shopState.products[index].details) shopState.products[index].details = {};
    shopState.products[index].details[lang] = String(value || '').split(/\r\n|\r|\n/).map((line) => line.trim()).filter(Boolean);
    syncJsonEditors();
}

function addFeatureGroup(productIndex) {
    ensureFeatureGroups(shopState.products[productIndex]);
    const number = shopState.products[productIndex].feature_groups.length + 1;
    shopState.products[productIndex].feature_groups.push({
        id: `group-${number}`,
        title: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, ''])),
        items: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, []]))
    });
    renderProducts();
}

function removeFeatureGroup(productIndex, groupIndex) {
    if (!confirm(shopText.removeConfirm)) return;
    ensureFeatureGroups(shopState.products[productIndex]);
    shopState.products[productIndex].feature_groups.splice(groupIndex, 1);
    renderProducts();
}

function moveFeatureGroup(productIndex, groupIndex, direction) {
    ensureFeatureGroups(shopState.products[productIndex]);
    const target = groupIndex + direction;
    const groups = shopState.products[productIndex].feature_groups;
    if (target < 0 || target >= groups.length) return;
    const [group] = groups.splice(groupIndex, 1);
    groups.splice(target, 0, group);
    renderProducts();
}

function updateFeatureGroup(productIndex, groupIndex, key, value) {
    ensureFeatureGroups(shopState.products[productIndex]);
    shopState.products[productIndex].feature_groups[groupIndex][key] = value;
    syncJsonEditors();
}

function updateFeatureGroupLocalized(productIndex, groupIndex, key, lang, value) {
    ensureFeatureGroups(shopState.products[productIndex]);
    if (!shopState.products[productIndex].feature_groups[groupIndex][key]) {
        shopState.products[productIndex].feature_groups[groupIndex][key] = {};
    }
    shopState.products[productIndex].feature_groups[groupIndex][key][lang] = value;
    syncJsonEditors();
}

function updateFeatureGroupItems(productIndex, groupIndex, lang, value) {
    ensureFeatureGroups(shopState.products[productIndex]);
    if (!shopState.products[productIndex].feature_groups[groupIndex].items) {
        shopState.products[productIndex].feature_groups[groupIndex].items = {};
    }
    shopState.products[productIndex].feature_groups[groupIndex].items[lang] = String(value || '')
        .split(/\r\n|\r|\n/)
        .map((line) => line.trim())
        .filter(Boolean);
    syncJsonEditors();
}

function addCategory() {
    const idx = shopState.categories.length + 1;
    shopState.categories.push({
        id: `category-${idx}`,
        enabled: true,
        name: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, ''])),
        subtitle: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, ''])),
        image: '',
        accent: '#f4f4f4',
        sort: shopState.categories.length
    });
    renderCategories();
}

function duplicateCategory(index) {
    const copy = JSON.parse(JSON.stringify(shopState.categories[index]));
    copy.id = `${copy.id || 'category'}-copy`;
    shopState.categories.splice(index + 1, 0, copy);
    renderCategories();
}

function removeCategory(index) {
    if (!confirm(shopText.removeConfirm)) return;
    shopState.categories.splice(index, 1);
    renderCategories();
}

function moveCategory(index, direction) {
    const target = index + direction;
    if (target < 0 || target >= shopState.categories.length) return;
    const [item] = shopState.categories.splice(index, 1);
    shopState.categories.splice(target, 0, item);
    shopState.categories.forEach((category, idx) => category.sort = idx);
    renderCategories();
}

function addProduct() {
    const idx = shopState.products.length + 1;
    shopState.products.push({
        id: `product-${idx}`,
        enabled: true,
        media_enabled: true,
        category: shopState.categories[0]?.id || 'general',
        name: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, ''])),
        description: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, ''])),
        badge: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, ''])),
        details: Object.fromEntries(shopEnabledLangs.map((lang) => [lang, []])),
        feature_groups: [],
        image: '',
        delivery_type: 'vip',
        delivery_value: '',
        delivery_extra: '',
        server_mode: 'all',
        server_ids: [],
        sort: shopState.products.length,
        periods: [{ days: 30, price: 0, old_price: 0 }]
    });
    shopState.active_product_index = shopState.products.length - 1;
    renderProducts();
}

function seedDemoShop() {
    const hasDemoCategory = shopState.categories.some((category) => String(category.id) === 'vip');
    if (!hasDemoCategory) {
        shopState.categories.unshift({
            id: 'vip',
            enabled: true,
            name: { ru: 'VIP', uk: 'VIP', en: 'VIP', pl: 'VIP' },
            subtitle: {
                ru: 'Привилегии сервера',
                uk: 'Привілеї сервера',
                en: 'Server privileges',
                pl: 'Przywileje serwera'
            },
            feature_groups: [
                {
                    id: 'public',
                    title: { ru: 'Режим PUBLIC', uk: 'Режим PUBLIC', en: 'Mode PUBLIC', pl: 'Tryb PUBLIC' },
                    items: {
                        ru: ['VIP меню', 'Цветной чат', 'Резерв слота'],
                        uk: ['VIP меню', 'Кольоровий чат', 'Резерв слота'],
                        en: ['VIP menu', 'Colored chat', 'Reserved slot'],
                        pl: ['Menu VIP', 'Kolorowy czat', 'Rezerwacja slota']
                    }
                },
                {
                    id: 'awp',
                    title: { ru: 'Режим AWP', uk: 'Режим AWP', en: 'Mode AWP', pl: 'Tryb AWP' },
                    items: {
                        ru: ['Бонусные AWP команды', 'Расширенный HUD'],
                        uk: ['Бонусні AWP команди', 'Розширений HUD'],
                        en: ['Bonus AWP commands', 'Extended HUD'],
                        pl: ['Dodatkowe komendy AWP', 'Rozszerzony HUD']
                    }
                },
                {
                    id: 'maniac',
                    title: { ru: 'Режим MANIAC', uk: 'Режим MANIAC', en: 'Mode MANIAC', pl: 'Tryb MANIAC' },
                    items: {
                        ru: ['Отдельные перки режима', 'Приоритет входа'],
                        uk: ['Окремі перки режиму', 'Пріоритет входу'],
                        en: ['Separate mode perks', 'Join priority'],
                        pl: ['Osobne bonusy trybu', 'Priorytet wejscia']
                    }
                }
            ],
            image: '',
            accent: '#f0c36b',
            sort: 0
        });
    }

    const hasDemoProduct = shopState.products.some((product) => String(product.id) === 'vip-premium');
    if (!hasDemoProduct) {
        shopState.products.unshift({
            id: 'vip-premium',
            enabled: true,
            media_enabled: true,
            category: 'vip',
            name: { ru: 'VIP Premium', uk: 'VIP Premium', en: 'VIP Premium', pl: 'VIP Premium' },
            description: {
                ru: 'Готовый тестовый товар для старта магазина.',
                uk: 'Готовий тестовий товар для старту магазину.',
                en: 'A ready demo product to start the shop.',
                pl: 'Gotowy produkt demo na start sklepu.'
            },
            badge: { ru: 'VIP', uk: 'VIP', en: 'VIP', pl: 'VIP' },
            details: {
                ru: ['Выдается VIP группа premium', 'Сроки: 30, 90 или навсегда', 'Работает на всех серверах'],
                uk: ['Видається VIP група premium', 'Терміни: 30, 90 або назавжди', 'Працює на всіх серверах'],
                en: ['Issues VIP group premium', 'Periods: 30, 90 or forever', 'Works on all servers'],
                pl: ['Wydaje grupe VIP premium', 'Okresy: 30, 90 lub na zawsze', 'Dziala na wszystkich serwerach']
            },
            feature_groups: [
                {
                    id: 'public',
                    title: { ru: 'Режим PUBLIC', uk: 'Режим PUBLIC', en: 'Mode PUBLIC', pl: 'Tryb PUBLIC' },
                    items: {
                        ru: ['VIP меню', 'Цветной чат', 'Резерв слота'],
                        uk: ['VIP меню', 'Кольоровий чат', 'Резерв слота'],
                        en: ['VIP menu', 'Colored chat', 'Reserved slot'],
                        pl: ['Menu VIP', 'Kolorowy czat', 'Rezerwacja slota']
                    }
                },
                {
                    id: 'awp',
                    title: { ru: 'Режим AWP', uk: 'Режим AWP', en: 'Mode AWP', pl: 'Tryb AWP' },
                    items: {
                        ru: ['Бонусные AWP команды', 'Расширенный HUD'],
                        uk: ['Бонусні AWP команди', 'Розширений HUD'],
                        en: ['Bonus AWP commands', 'Extended HUD'],
                        pl: ['Dodatkowe komendy AWP', 'Rozszerzony HUD']
                    }
                },
                {
                    id: 'maniac',
                    title: { ru: 'Режим MANIAC', uk: 'Режим MANIAC', en: 'Mode MANIAC', pl: 'Tryb MANIAC' },
                    items: {
                        ru: ['Отдельные перки режима', 'Приоритет входа'],
                        uk: ['Окремі перки режиму', 'Пріоритет входу'],
                        en: ['Separate mode perks', 'Join priority'],
                        pl: ['Osobne bonusy trybu', 'Priorytet wejscia']
                    }
                }
            ],
            image: '',
            delivery_type: 'vip',
            delivery_value: 'premium',
            delivery_extra: '',
            server_mode: 'all',
            server_ids: [],
            sort: 0,
            periods: [
                { days: 30, price: 60, old_price: 0 },
                { days: 90, price: 150, old_price: 180 },
                { days: 0, price: 420, old_price: 0 }
            ]
        });
    }

    shopState.categories.forEach((category, idx) => category.sort = idx);
    shopState.products.forEach((product, idx) => product.sort = idx);
    shopState.active_product_index = 0;
    renderCategories();
    renderProducts();
}

function duplicateProduct(index) {
    const copy = JSON.parse(JSON.stringify(shopState.products[index]));
    copy.id = `${copy.id || 'product'}-copy`;
    shopState.products.splice(index + 1, 0, copy);
    shopState.active_product_index = index + 1;
    renderProducts();
}

function removeProduct(index) {
    if (!confirm(shopText.removeConfirm)) return;
    shopState.products.splice(index, 1);
    if (shopState.active_product_index >= shopState.products.length) {
        shopState.active_product_index = Math.max(0, shopState.products.length - 1);
    }
    renderProducts();
}

function moveProduct(index, direction) {
    const target = index + direction;
    if (target < 0 || target >= shopState.products.length) return;
    const [item] = shopState.products.splice(index, 1);
    shopState.products.splice(target, 0, item);
    shopState.products.forEach((product, idx) => product.sort = idx);
    shopState.active_product_index = target;
    renderProducts();
}

function addPeriod(index) {
    shopState.products[index].periods.push({ days: 30, price: 0, old_price: 0 });
    renderProducts();
}

function updatePeriod(productIndex, periodIndex, key, value) {
    shopState.products[productIndex].periods[periodIndex][key] = value;
    syncJsonEditors();
}

function removePeriod(productIndex, periodIndex) {
    shopState.products[productIndex].periods.splice(periodIndex, 1);
    if (!shopState.products[productIndex].periods.length) {
        shopState.products[productIndex].periods.push({ days: 30, price: 0, old_price: 0 });
    }
    renderProducts();
}

function toggleServer(productIndex, serverId, checked) {
    const set = new Set((shopState.products[productIndex].server_ids || []).map((id) => String(id)));
    if (checked) set.add(String(serverId));
    else set.delete(String(serverId));
    shopState.products[productIndex].server_ids = Array.from(set);
    syncJsonEditors();
}

document.getElementById('categoriesJson')?.addEventListener('change', () => {
    readJsonEditors();
    renderCategories();
    renderProducts();
});

document.getElementById('productsJson')?.addEventListener('change', () => {
    readJsonEditors();
    renderProducts();
});

function activateShopAdminPane(paneId) {
    document.querySelectorAll('.shop-admin-tab').forEach((tab) => {
        tab.classList.toggle('active', String(tab.dataset.pane || '') === String(paneId || ''));
    });
    document.querySelectorAll('.shop-admin-pane').forEach((pane) => {
        pane.classList.toggle('active', String(pane.dataset.pane || '') === String(paneId || ''));
    });
}

document.querySelectorAll('.shop-admin-tab').forEach((button) => {
    button.addEventListener('click', () => activateShopAdminPane(button.dataset.pane));
});

document.querySelectorAll('.shop-editor-lang-toggle').forEach((input) => {
    input.addEventListener('change', updateShopEditorLanguages);
});

async function parseShopJsonResponse(response) {
    const text = await response.text();
    try {
        return text ? JSON.parse(text) : {};
    } catch (error) {
        throw new Error(text.slice(0, 240) || error.message || shopText.error);
    }
}

async function saveShop() {
    syncGeneralInputs();
    readJsonEditors();
    sanitizeShopState();
    syncJsonEditors();
    const payload = {
        enabled: !!shopState.enabled,
        hero_enabled: !!shopState.hero_enabled,
        editor_languages: shopState.editor_languages || [shopDefaultLang],
        cards_per_row: Math.min(6, Math.max(3, Number(shopState.cards_per_row || 4))),
        title: shopState.title || {},
        subtitle: shopState.subtitle || {},
        purchase_webhook_url: shopState.purchase_webhook_url || '',
        purchase_webhook_role_id: shopState.purchase_webhook_role_id || '',
        info_enabled: !!shopState.info_enabled,
        info_title: shopState.info_title || {},
        info_text: shopState.info_text || {},
        modes_enabled: !!shopState.modes_enabled,
        modes: shopState.modes || [],
        benefits: shopState.benefits || {},
        categories: shopState.categories || [],
        products: shopState.products || []
    };

    try {
        const response = await fetch('/api/admin/shop/save', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) {
            throw new Error(result.message || shopText.error);
        }
        document.getElementById('toastMessage').textContent = result.backup_saved === false ? shopText.backupWarning : shopText.saved;
        new bootstrap.Toast(document.getElementById('saveToast')).show();
    } catch (error) {
        document.getElementById('toastMessage').textContent = error.message || shopText.error;
        new bootstrap.Toast(document.getElementById('saveToast')).show();
    }
}

let shopBackupModalInstance = null;
let shopBackupItems = [];

function showShopBackupToast(message) {
    document.getElementById('toastMessage').textContent = message;
    new bootstrap.Toast(document.getElementById('saveToast')).show();
}

async function openShopBackupManager() {
    const modalNode = document.getElementById('shopBackupModal');
    if (modalNode.parentElement !== document.body) {
        document.body.appendChild(modalNode);
    }
    if (!shopBackupModalInstance) shopBackupModalInstance = new bootstrap.Modal(modalNode);
    shopBackupModalInstance.show();
    await loadShopBackups();
}

async function loadShopBackups() {
    const root = document.getElementById('shopBackupList');
    try {
        const response = await fetch('/api/admin/shop/backup/list');
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) throw new Error(result.message || shopText.error);
        renderShopBackups(result.backups || []);
    } catch (error) {
        root.innerHTML = `<div class="shop-backup-empty">${escapeHtml(error.message || shopText.error)}</div>`;
    }
}

function renderShopBackups(backups) {
    const root = document.getElementById('shopBackupList');
    shopBackupItems = Array.isArray(backups) ? backups : [];
    if (!Array.isArray(backups) || !backups.length) {
        root.innerHTML = `<div class="shop-backup-empty">${escapeHtml(shopText.noBackups)}</div>`;
        return;
    }
    root.innerHTML = backups.map((backup) => {
        const id = String(backup.id || '');
        const name = String(backup.name || id);
        const date = backup.saved_at ? new Date(backup.saved_at) : null;
        const dateLabel = date && !Number.isNaN(date.getTime()) ? date.toLocaleString() : String(backup.saved_at || '');
        const sizeLabel = Math.max(1, Math.round(Number(backup.size || 0) / 1024)) + ' KB';
        return `<article class="shop-backup-item">
            <div><strong>${escapeHtml(name)}</strong><span>${escapeHtml(dateLabel)} · ${escapeHtml(sizeLabel)} · ${escapeHtml(id)}</span></div>
            <div class="shop-backup-item__actions">
                <a class="admin-soft-btn shop-admin-btn-sm" href="/api/admin/shop/backup/download?id=${encodeURIComponent(id)}" title="Download"><i class="fas fa-download"></i></a>
                <button class="admin-soft-btn shop-admin-btn-sm" type="button" onclick="restoreShopBackup('${id}')" title="Restore"><i class="fas fa-clock-rotate-left"></i></button>
                <button class="admin-soft-btn shop-admin-btn-sm" type="button" onclick="deleteShopBackup('${id}')" title="Delete"><i class="fas fa-trash"></i></button>
            </div>
        </article>`;
    }).join('');
}

async function createShopBackup(keepManagerOpen = false) {
    const suggested = `Shop ${new Date().toLocaleString()}`;
    const name = prompt(shopText.backupName, suggested);
    if (name === null) return;
    try {
        const response = await fetch('/api/admin/shop/backup/create', {
            method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({name: String(name || '').trim()})
        });
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) throw new Error(result.message || shopText.error);
        showShopBackupToast(shopText.backupCreated);
        if (keepManagerOpen || shopBackupModalInstance) renderShopBackups(result.backups || []);
    } catch (error) { showShopBackupToast(error.message || shopText.error); }
}

async function restoreShopBackup(id) {
    const name = String(shopBackupItems.find((item) => String(item.id) === String(id))?.name || id);
    if (!confirm(`${shopText.restoreConfirm}\n${name}`)) return;
    try {
        const response = await fetch('/api/admin/shop/backup/restore', {
            method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({id})
        });
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) {
            throw new Error(result.message || shopText.error);
        }
        showShopBackupToast(shopText.restored);
        setTimeout(() => window.location.reload(), 500);
    } catch (error) { showShopBackupToast(error.message || shopText.error); }
}

async function deleteShopBackup(id) {
    const name = String(shopBackupItems.find((item) => String(item.id) === String(id))?.name || id);
    if (!confirm(`${shopText.deleteBackupConfirm}\n${name}`)) return;
    try {
        const response = await fetch('/api/admin/shop/backup/delete', {
            method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({id})
        });
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) throw new Error(result.message || shopText.error);
        renderShopBackups(result.backups || []);
    } catch (error) { showShopBackupToast(error.message || shopText.error); }
}

async function clearShopOrders() {
    if (!confirm(shopText.removeConfirm)) return;
    try {
        const response = await fetch('/api/admin/shop/clear-orders', { method: 'POST' });
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) {
            throw new Error(result.message || shopText.error);
        }
        location.reload();
    } catch (error) {
        document.getElementById('toastMessage').textContent = error.message || shopText.error;
        new bootstrap.Toast(document.getElementById('saveToast')).show();
    }
}

async function clearShopLogs() {
    if (!confirm(shopText.removeConfirm)) return;
    try {
        const response = await fetch('/api/admin/shop/clear-logs', { method: 'POST' });
        const result = await parseShopJsonResponse(response);
        if (!response.ok || !result.success) {
            throw new Error(result.message || shopText.error);
        }
        location.reload();
    } catch (error) {
        document.getElementById('toastMessage').textContent = error.message || shopText.error;
        new bootstrap.Toast(document.getElementById('saveToast')).show();
    }
}

if (!shopState.categories.length && !shopState.products.length) {
    seedDemoShop();
}

sanitizeShopState();
removeLegacyGeneralFields();
applyGeneralLanguageVisibility();
renderCategories();
renderProducts();
</script>
</body>
</html>
