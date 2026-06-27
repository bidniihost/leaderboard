<?php
/**
 * Admin settings page.
 */
$isRu = ($currentLang ?? 'en') === 'ru';
$tr = static function (string $ru, string $en, ?string $uk = null, ?string $pl = null) use ($currentLang): string {
    return match ($currentLang ?? 'en') {
        'ru' => $ru,
        'uk' => $uk ?? $en,
        'pl' => $pl ?? $en,
        default => $en,
    };
};

$steamRefreshSeconds = max(0, (int)($config['steam_profile_refresh_seconds'] ?? 259200));
$supportEmail = trim((string)($config['support_email'] ?? ''));
$businessEmail = trim((string)($config['business_email'] ?? ''));
$enabledLanguages = array_values(array_filter(
    (array)($config['enabled_languages'] ?? ['ru', 'en', 'uk', 'pl']),
    static fn($lang): bool => is_string($lang) && in_array($lang, ['ru', 'en', 'uk', 'pl'], true)
));
if (!$enabledLanguages) {
    $enabledLanguages = ['ru', 'en', 'uk', 'pl'];
}
$maintenance = is_array($config['maintenance'] ?? null) ? $config['maintenance'] : [];
$maintenanceEnabled = !empty($maintenance['enabled']);
$maintenanceHours = '';

if (!empty($maintenance['disable_at'])) {
    $disableTs = strtotime((string)$maintenance['disable_at']);
    if ($disableTs && $disableTs > time()) {
        $maintenanceHours = (string)round(($disableTs - time()) / 3600, 1);
    }
}

$copy = [
    'title' => $tr('Настройки сайта', 'Site settings', 'Налаштування сайту', 'Ustawienia strony'),
    'seo' => $tr('Название и SEO', 'Title and SEO', 'Назва та SEO', 'Nazwa i SEO'),
    'steam' => $tr('Steam и доступ', 'Steam and access', 'Steam і доступ', 'Steam i dostep'),
    'contacts' => $tr('Контакты', 'Contacts', 'Контакти', 'Kontakty'),
    'localization' => $tr('Локализация', 'Localization', 'Локалізація', 'Lokalizacja'),
    'maintenance' => $tr('Технические работы', 'Maintenance mode', 'Технічні роботи', 'Prace techniczne'),
    'navbar_name' => $tr('Название в навбаре', 'Navbar name', 'Назва в навбарі', 'Nazwa w navbarze'),
    'page_title' => $tr('Заголовок страницы (title)', 'Page title', 'Заголовок сторінки (title)', 'Tytul strony (title)'),
    'meta' => $tr('Описание для поисковиков (meta)', 'Meta description', 'Опис для пошуковиків (meta)', 'Opis dla wyszukiwarek (meta)'),
    'admin_steam' => $tr('SteamID администратора', 'Admin SteamID', 'SteamID адміністратора', 'SteamID administratora'),
    'refresh' => $tr('Обновление аватарок и ников игроков, сек.', 'Player avatar and nickname refresh, sec.', 'Оновлення аватарок і ніків гравців, сек.', 'Odswiezanie avatarow i nickow graczy, sek.'),
    'refresh_help' => $tr('Как часто подтягивать свежие аватарки и никнеймы из Steam. 0 = не обновлять автоматически.', 'How often to sync fresh avatars and nicknames from Steam. 0 = disable automatic refresh.', 'Як часто підтягувати свіжі аватарки і ніки зі Steam. 0 = не оновлювати автоматично.', 'Jak czesto pobierac swieze avatary i nicki ze Steam. 0 = bez automatycznej aktualizacji.'),
    'support_email' => $tr('Почта поддержки', 'Support email', 'Пошта підтримки', 'Email wsparcia'),
    'support_help' => $tr('Показывается в футере и legal-разделе внутри выпадающего пункта "Поддержка".', 'Shown in the footer and legal section inside the Support dropdown.', 'Показується у футері та в legal-розділі всередині пункту "Підтримка".', 'Pokazywane w footerze i sekcji legal wewnatrz pola "Wsparcie".'),
    'business_email' => $tr('Почта для сотрудничества', 'Business contact email', 'Пошта для співпраці', 'Email do wspolpracy'),
    'business_help' => $tr('Показывается в футере и legal-разделе внутри пункта "Контакты".', 'Shown in the footer and legal section inside the Contacts dropdown.', 'Показується у футері та в legal-розділі всередині пункту "Контакти".', 'Pokazywane w footerze i sekcji legal wewnatrz pola "Kontakty".'),
    'default_lang' => $tr('Язык по умолчанию', 'Default language', 'Мова за замовчуванням', 'Domyslny jezyk'),
    'navbar_langs' => $tr('Языки в навбаре', 'Languages in navbar', 'Мови в навбарі', 'Jezyki w navbarze'),
    'timezone' => $tr('Часовой пояс', 'Timezone', 'Часовий пояс', 'Strefa czasowa'),
    'maintenance_toggle' => $tr('Включить режим техработ', 'Enable maintenance mode', 'Увімкнути режим техробіт', 'Wlacz tryb techniczny'),
    'maintenance_hours' => $tr('Выключить автоматически через N часов', 'Disable automatically after N hours', 'Вимкнути автоматично через N годин', 'Wylacz automatycznie po N godzinach'),
    'maintenance_placeholder' => $tr('Пусто = не выключать автоматически', 'Empty = do not disable automatically', 'Порожньо = не вимикати автоматично', 'Puste = nie wylaczaj automatycznie'),
    'maintenance_help' => $tr('Пока режим активен, сайт доступен только владельцу сайта. Если поле пустое, автоматического отключения не будет.', 'While active, the site is available only to the site owner. Leave empty to keep it enabled until you disable it manually.', 'Поки режим активний, сайт доступний лише власнику сайту. Якщо поле порожнє, автоматичного вимкнення не буде.', 'Gdy tryb jest aktywny, strona jest dostepna tylko dla wlasciciela. Puste pole oznacza brak automatycznego wylaczenia.'),
    'saving' => $tr('Сохранение...', 'Saving...', 'Збереження...', 'Zapisywanie...'),
    'saved' => $tr('Настройки сохранены', 'Settings saved', 'Налаштування збережені', 'Ustawienia zapisane'),
    'save_error' => $tr('Не удалось сохранить настройки', 'Failed to save settings', 'Не вдалося зберегти налаштування', 'Nie udalo sie zapisac ustawien'),
];
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($copy['title']) ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260618a">
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php $adminActivePage = 'settings'; require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"><?= e($copy['saved']) ?></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <section class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow"><?= e($copy['title']) ?></div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div>
                <h1><?= e($copy['title']) ?></h1>
                <p><?= e($tr('Название проекта, SEO, Steam, языки, контакты и техработы в одном месте.', 'Project name, SEO, Steam, languages, contacts and maintenance in one place.', 'Назва проєкту, SEO, Steam, мови, контакти та техроботи в одному місці.', 'Nazwa projektu, SEO, Steam, jezyki, kontakty i tryb techniczny w jednym miejscu.')) ?></p>
            </div>
        </div>
    </section>

    <div class="row admin-settings-row">
        <div class="col-xl-6">
            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-heading me-2"></i><?= e($copy['seo']) ?></h5>

                <div class="mb-3">
                    <label class="form-label"><?= e($copy['navbar_name']) ?></label>
                    <input type="text" class="form-control" id="siteName" value="<?= e($config['name']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= e($copy['page_title']) ?></label>
                    <input type="text" class="form-control" id="pageTitle" value="<?= e($config['pageTitle'] ?? '') ?>">
                </div>

                <div>
                    <label class="form-label"><?= e($copy['meta']) ?></label>
                    <textarea class="form-control" id="metaDescription" rows="4"><?= e($config['metaDescription'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-life-ring me-2"></i><?= e($copy['contacts']) ?></h5>

                <div class="mb-3">
                    <label class="form-label"><?= e($copy['support_email']) ?></label>
                    <input type="email" class="form-control" id="supportEmail" value="<?= e($supportEmail) ?>" placeholder="support@example.com">
                    <div class="form-text text-secondary mt-2"><?= e($copy['support_help']) ?></div>
                </div>

                <div>
                    <label class="form-label"><?= e($copy['business_email']) ?></label>
                    <input type="email" class="form-control" id="businessEmail" value="<?= e($businessEmail) ?>" placeholder="partners@example.com">
                    <div class="form-text text-secondary mt-2"><?= e($copy['business_help']) ?></div>
                </div>
            </div>

            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-globe me-2"></i><?= e($copy['localization']) ?></h5>

                <div class="mb-3">
                    <label class="form-label"><?= e($copy['default_lang']) ?></label>
                    <select class="form-select" id="siteLang">
                        <option value="ru" <?= ($config['lang'] ?? 'en') === 'ru' ? 'selected' : '' ?>>Русский</option>
                        <option value="en" <?= ($config['lang'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                        <option value="uk" <?= ($config['lang'] ?? 'en') === 'uk' ? 'selected' : '' ?>>Українська</option>
                        <option value="pl" <?= ($config['lang'] ?? 'en') === 'pl' ? 'selected' : '' ?>>Polski</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= e($copy['navbar_langs']) ?></label>
                    <div class="d-grid gap-2">
                        <?php foreach (['ru' => 'Русский', 'en' => 'English', 'uk' => 'Українська', 'pl' => 'Polski'] as $langCode => $langLabel): ?>
                            <label class="form-check d-flex align-items-center gap-2">
                                <input class="form-check-input site-language-toggle" type="checkbox" value="<?= e($langCode) ?>" <?= in_array($langCode, $enabledLanguages, true) ? 'checked' : '' ?>>
                                <span class="form-check-label"><?= e($langLabel) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div>
                    <label class="form-label"><?= e($copy['timezone']) ?></label>
                    <input type="text" class="form-control" id="timezone" value="<?= e($config['timezone'] ?? 'Europe/Kiev') ?>" placeholder="Europe/Kiev">
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fab fa-steam me-2"></i><?= e($copy['steam']) ?></h5>

                <div class="mb-3">
                    <label class="form-label"><?= e($copy['admin_steam']) ?></label>
                    <input type="text" class="form-control" id="steamId" value="<?= e($config['steamId'] ?? '') ?>" placeholder="7656119...">
                </div>

                <div class="mb-3">
                    <label class="form-label">Steam Web API Key</label>
                    <input type="password" class="form-control" id="steamApiKey" value="<?= e($config['STEAMAPIKEY'] ?? '') ?>" placeholder="XXXXXXXXXXXXXXXX">
                </div>

                <div>
                    <label class="form-label"><?= e($copy['refresh']) ?></label>
                    <input type="number" class="form-control" id="steamProfileRefreshSeconds" min="0" step="1" value="<?= e((string)$steamRefreshSeconds) ?>" placeholder="259200">
                    <div class="form-text text-secondary mt-2"><?= e($copy['refresh_help']) ?></div>
                </div>
            </div>

            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-screwdriver-wrench me-2"></i><?= e($copy['maintenance']) ?></h5>

                <label class="admin-toggle mb-3">
                    <input type="checkbox" id="maintenanceEnabled" value="1" <?= $maintenanceEnabled ? 'checked' : '' ?>>
                    <span class="admin-toggle__thumb"></span>
                    <span class="admin-toggle__label"><?= e($copy['maintenance_toggle']) ?></span>
                </label>

                <div>
                    <label class="form-label"><?= e($copy['maintenance_hours']) ?></label>
                    <input type="number" class="form-control" id="maintenanceHours" min="0" step="0.5" value="<?= e($maintenanceHours) ?>" placeholder="<?= e($copy['maintenance_placeholder']) ?>">
                    <div class="form-text text-secondary mt-2"><?= e($copy['maintenance_help']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="save-all-container">
        <button type="button" class="btn btn-save-all" onclick="saveSettings()" id="saveBtn">
            <i class="fas fa-save"></i> <?= e(t('admin.save')) ?>
        </button>
    </div>
</div>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
const settingsText = <?= json_encode($copy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

async function saveSettings() {
    const btn = document.getElementById('saveBtn');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + settingsText.saving;

    const data = {
        name: document.getElementById('siteName').value,
        pageTitle: document.getElementById('pageTitle').value,
        metaDescription: document.getElementById('metaDescription').value,
        steamId: document.getElementById('steamId').value,
        STEAMAPIKEY: document.getElementById('steamApiKey').value,
        steam_profile_refresh_seconds: document.getElementById('steamProfileRefreshSeconds').value,
        support_email: document.getElementById('supportEmail').value,
        business_email: document.getElementById('businessEmail').value,
        lang: document.getElementById('siteLang').value,
        enabled_languages: Array.from(document.querySelectorAll('.site-language-toggle:checked')).map((el) => el.value),
        timezone: document.getElementById('timezone').value,
        maintenance_enabled: document.getElementById('maintenanceEnabled').checked ? 1 : 0,
        maintenance_hours: document.getElementById('maintenanceHours').value
    };

    try {
        const resp = await fetch('/api/admin/save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await resp.json();
        const toast = document.getElementById('saveToast');
        const msgSpan = toast.querySelector('.toast-body > span');
        const icon = toast.querySelector('.toast-body > i');
        const success = !!result.success;

        toast.classList.toggle('text-bg-success', success);
        toast.classList.toggle('text-bg-danger', !success);
        icon.className = success ? 'fas fa-check me-2' : 'fas fa-exclamation-triangle me-2';
        msgSpan.textContent = result.message || (success ? settingsText.saved : settingsText.save_error);
        new bootstrap.Toast(toast).show();
    } catch (err) {
        const toast = document.getElementById('saveToast');
        toast.classList.remove('text-bg-success');
        toast.classList.add('text-bg-danger');
        toast.querySelector('.toast-body > i').className = 'fas fa-exclamation-triangle me-2';
        toast.querySelector('.toast-body > span').textContent = settingsText.save_error;
        new bootstrap.Toast(toast).show();
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
}
</script>
</body>
</html>
