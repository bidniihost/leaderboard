<?php
$adminActivePage = 'request';
require_once ROOT_DIR . '/modules/request/runtime.php';

$requestSettings = awesomeRequestDefaultConfig($config);
$isRu = ($currentLang ?? 'en') === 'ru';
$ticketStats = ['total' => 0, 'open' => 0, 'answered' => 0, 'closed' => 0];
$recentTickets = [];
$databaseError = !awesomePdoDriverAvailable('mysql');
try {
    if ($databaseError) {
        throw new RuntimeException('MySQL PDO driver is unavailable');
    }
    $requestPdo = getSiteDb($config);
    awesomeRequestInitDb($requestPdo);
    foreach ($requestPdo->query("SELECT `status`, COUNT(*) AS `count` FROM `requests` GROUP BY `status`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $status = (string)$row['status'];
        $count = (int)$row['count'];
        $ticketStats['total'] += $count;
        if (isset($ticketStats[$status])) {
            $ticketStats[$status] = $count;
        }
    }
    $recentTickets = $requestPdo->query("SELECT `id`, `display_name`, `steamid`, `category`, `title`, `status`, `updated_at` FROM `requests` ORDER BY `updated_at` DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $databaseError = true;
    if (stripos($e->getMessage(), 'driver is unavailable') === false && stripos($e->getMessage(), 'could not find driver') === false) {
        awesomeLog('warning', 'Request admin database unavailable: ' . $e->getMessage());
    }
}

$copy = [
    'title' => $isRu ? 'Поддержка' : 'Support',
    'subtitle' => $isRu ? 'Настройки обращений, категории и очередь ответов.' : 'Request settings, categories and reply queue.',
    'save' => $isRu ? 'Сохранить изменения' : 'Save changes',
    'open_portal' => $isRu ? 'Открыть поддержку' : 'Open support portal',
    'behavior' => $isRu ? 'Работа модуля' : 'Module behavior',
    'categories' => $isRu ? 'Категории обращений' : 'Request categories',
    'categories_help' => $isRu ? 'Пользователь выберет одну из включённых категорий перед отправкой обращения.' : 'Users choose one of the enabled categories before submitting a request.',
    'queue' => $isRu ? 'Последние обращения' : 'Recent requests',
];
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($copy['title']) ?> - <?= e($config['name'] ?? 'Awesome') ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=request-admin-20260619a">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .request-admin-grid{display:grid;grid-template-columns:minmax(0,1fr) 390px;gap:22px;align-items:start}.request-stack{display:grid;gap:18px}.request-settings-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.request-switch{display:flex;gap:12px;align-items:flex-start;padding:16px;border:1px solid rgba(255,255,255,.1);border-radius:16px;background:rgba(255,255,255,.025)}.request-switch input{margin-top:4px}.request-switch strong,.request-switch span{display:block}.request-switch span{font-size:12px;color:rgba(255,255,255,.5);margin-top:3px}.request-category-list{display:grid;gap:12px}.request-category{display:grid;grid-template-columns:48px minmax(120px,.55fr) minmax(180px,1fr) 82px 82px 42px;gap:10px;align-items:center;padding:12px;border:1px solid rgba(255,255,255,.1);border-radius:16px;background:rgba(255,255,255,.025)}.request-category__preview{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:color-mix(in srgb,var(--cat-color) 18%,transparent);color:var(--cat-color);font-size:17px}.request-category .form-control,.request-category .form-select{min-height:42px}.request-category__remove{width:38px;height:38px;border:0;border-radius:11px;background:rgba(255,90,90,.1);color:#ff7878}.request-category__remove:hover{background:rgba(255,90,90,.2)}.request-category__enabled{display:flex;justify-content:center}.request-stat-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}.request-stat{padding:16px;border-radius:15px;background:rgba(255,255,255,.035);border:1px solid rgba(255,255,255,.08)}.request-stat b{display:block;font-size:25px}.request-stat span{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.45)}.request-queue{display:grid;gap:8px}.request-ticket{display:grid;grid-template-columns:40px minmax(0,1fr) auto;gap:10px;align-items:center;padding:11px;border-radius:13px;color:inherit;text-decoration:none;border:1px solid transparent}.request-ticket:hover{background:rgba(255,255,255,.04);border-color:rgba(255,255,255,.08)}.request-ticket__id{font-size:12px;color:rgba(255,255,255,.4)}.request-ticket__title{font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.request-ticket__meta{font-size:11px;color:rgba(255,255,255,.45)}.request-status{font-size:10px;font-weight:800;text-transform:uppercase;padding:6px 8px;border-radius:99px;background:rgba(255,255,255,.06)}.request-status--open{color:#ffbd5b}.request-status--answered{color:#65dca7}.request-status--closed{color:#8d96a8}.request-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:18px}.request-card-head h2{font-size:18px;margin:0}.request-card-head p{font-size:13px;color:rgba(255,255,255,.5);margin:5px 0 0}.request-add-btn{border:1px solid rgba(255,255,255,.12);border-radius:11px;background:rgba(255,255,255,.06);color:#fff;padding:9px 13px;font-weight:700;font-size:12px}.request-limits{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-top:14px}.request-limits label{font-size:12px;color:rgba(255,255,255,.58)}.request-limits input{margin-top:7px}.request-actions{display:flex;gap:10px;flex-wrap:wrap}@media(max-width:1180px){.request-admin-grid{grid-template-columns:1fr}.request-settings-grid{grid-template-columns:1fr 1fr}}@media(max-width:820px){.request-category{grid-template-columns:42px 1fr 70px 38px}.request-category__label{grid-column:2/5}.request-settings-grid,.request-limits{grid-template-columns:1fr}.request-category__preview{grid-row:1/3}.request-category__icon{grid-column:2}.request-category__color{grid-column:3}.request-category__remove{grid-column:4}}
        .request-category{grid-template-columns:48px minmax(110px,.55fr) minmax(170px,1fr) 105px 54px 40px 62px 38px}.request-category__order{display:flex;gap:4px}.request-category__order button{width:28px;height:32px;border:1px solid rgba(255,255,255,.09);border-radius:9px;background:rgba(255,255,255,.035);color:rgba(255,255,255,.65)}.request-category__order button:hover{color:#fff;background:rgba(255,255,255,.08)}
        @media(max-width:820px){.request-category{position:relative;grid-template-columns:42px minmax(0,1fr) 54px 38px}.request-category__preview{grid-row:1/5}.request-category__id,.request-category__label{grid-column:2/5}.request-category__id{padding-right:48px}.request-category__icon{grid-column:2}.request-category__color{grid-column:3}.request-category__enabled{grid-column:4}.request-category__order{grid-column:2/5;justify-content:flex-end}.request-category__remove{position:absolute;right:15px;top:15px}}
    </style>
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <section class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow">Request</div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div><h1><?= e($copy['title']) ?></h1><p><?= e($copy['subtitle']) ?></p></div>
            <div class="request-actions">
                <a class="admin-soft-btn" href="/<?= e($currentLang) ?>/request" target="_blank"><i class="fas fa-arrow-up-right-from-square me-2"></i><?= e($copy['open_portal']) ?></a>
                <button class="admin-action-btn" type="button" id="requestSaveBtn" onclick="saveRequestSettings()"><i class="fas fa-floppy-disk me-2"></i><?= e($copy['save']) ?></button>
            </div>
        </div>
    </section>

    <div class="request-admin-grid">
        <div class="request-stack">
            <section class="admin-card">
                <div class="request-card-head"><div><h2><?= e($copy['behavior']) ?></h2><p><?= $isRu ? 'Основные ограничения применяются сразу после сохранения.' : 'Core limits apply immediately after saving.' ?></p></div></div>
                <div class="request-settings-grid">
                    <label class="request-switch"><input class="form-check-input" type="checkbox" id="requestEnabled" <?= $requestSettings['enabled'] ? 'checked' : '' ?>><span><strong><?= $isRu ? 'Модуль включён' : 'Module enabled' ?></strong><span><?= $isRu ? 'Страница и обработка обращений доступны.' : 'Portal and request processing are available.' ?></span></span></label>
                    <label class="request-switch"><input class="form-check-input" type="checkbox" id="requestAllowNew" <?= $requestSettings['allow_new_tickets'] ? 'checked' : '' ?>><span><strong><?= $isRu ? 'Новые обращения' : 'New requests' ?></strong><span><?= $isRu ? 'Разрешить пользователям создавать тикеты.' : 'Allow users to create tickets.' ?></span></span></label>
                    <label class="request-switch"><input class="form-check-input" type="checkbox" id="requestAllowReopen" <?= $requestSettings['allow_reopen'] ? 'checked' : '' ?>><span><strong><?= $isRu ? 'Повторное открытие' : 'Reopening' ?></strong><span><?= $isRu ? 'Разрешить возвращать закрытый тикет в работу.' : 'Allow closed tickets to be reopened.' ?></span></span></label>
                </div>
                <div class="request-limits">
                    <label><?= $isRu ? 'Активных тикетов на пользователя' : 'Active tickets per user' ?><input class="form-control" type="number" id="requestMaxOpen" min="1" max="50" value="<?= (int)$requestSettings['max_open_tickets_per_user'] ?>"></label>
                    <label><?= $isRu ? 'Минимум символов в теме' : 'Minimum title length' ?><input class="form-control" type="number" id="requestTitleMin" min="2" max="50" value="<?= (int)$requestSettings['title_min_length'] ?>"></label>
                    <label><?= $isRu ? 'Максимум символов в сообщении' : 'Maximum message length' ?><input class="form-control" type="number" id="requestMessageMax" min="300" max="10000" value="<?= (int)$requestSettings['message_max_length'] ?>"></label>
                </div>
            </section>

            <section class="admin-card">
                <div class="request-card-head"><div><h2><?= e($copy['categories']) ?></h2><p><?= e($copy['categories_help']) ?></p></div><div class="request-actions"><button class="request-add-btn" type="button" onclick="restoreRequestCategories()"><i class="fas fa-wand-magic-sparkles me-1"></i><?= $isRu ? 'Готовый набор' : 'Preset set' ?></button><button class="request-add-btn" type="button" onclick="addRequestCategory()"><i class="fas fa-plus me-1"></i><?= $isRu ? 'Добавить' : 'Add' ?></button></div></div>
                <div class="request-category-list" id="requestCategoryList"></div>
            </section>
        </div>

        <aside class="request-stack">
            <section class="admin-card">
                <div class="request-card-head"><div><h2><?= $isRu ? 'Очередь' : 'Queue' ?></h2><p><?= $databaseError ? ($isRu ? 'База обращений сейчас недоступна.' : 'Request database is unavailable.') : ($isRu ? 'Текущее состояние обращений.' : 'Current request status.') ?></p></div></div>
                <div class="request-stat-grid">
                    <div class="request-stat"><b><?= $ticketStats['open'] ?></b><span><?= $isRu ? 'Ожидают ответа' : 'Waiting' ?></span></div>
                    <div class="request-stat"><b><?= $ticketStats['answered'] ?></b><span><?= $isRu ? 'Есть ответ' : 'Answered' ?></span></div>
                    <div class="request-stat"><b><?= $ticketStats['closed'] ?></b><span><?= $isRu ? 'Закрыты' : 'Closed' ?></span></div>
                    <div class="request-stat"><b><?= $ticketStats['total'] ?></b><span><?= $isRu ? 'Всего' : 'Total' ?></span></div>
                </div>
            </section>
            <section class="admin-card">
                <div class="request-card-head"><div><h2><?= e($copy['queue']) ?></h2><p><?= $isRu ? 'Нажми на обращение, чтобы прочитать и ответить.' : 'Open a request to read and reply.' ?></p></div></div>
                <div class="request-queue">
                    <?php if (!$recentTickets): ?><div class="text-muted small py-3"><?= $isRu ? 'Обращений пока нет.' : 'No requests yet.' ?></div><?php endif; ?>
                    <?php foreach ($recentTickets as $ticket): ?>
                        <a class="request-ticket" href="/<?= e($currentLang) ?>/request?id=<?= (int)$ticket['id'] ?>">
                            <span class="request-ticket__id">#<?= (int)$ticket['id'] ?></span>
                            <span><span class="request-ticket__title"><?= e($ticket['title']) ?></span><span class="request-ticket__meta"><?= e($ticket['display_name'] ?: $ticket['steamid']) ?> · <?= e($ticket['category']) ?></span></span>
                            <span class="request-status request-status--<?= e($ticket['status']) ?>"><?= e($ticket['status']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        </aside>
    </div>
</div>

<script>
const requestInitialCategories = <?= jsonForHtml($requestSettings['categories']) ?>;
const requestDefaultCategories = <?= jsonForHtml(awesomeRequestDefaultCategories()) ?>;
const requestIsRu = <?= $isRu ? 'true' : 'false' ?>;
const categoryList = document.getElementById('requestCategoryList');
let categoryIndex = 0;

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>'"]/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[char]));
}
function categoryRow(id = '', category = {}) {
    const labels = category.labels || {};
    const row = document.createElement('div');
    row.className = 'request-category';
    row.dataset.categoryIndex = String(categoryIndex++);
    row.dataset.labels = JSON.stringify(labels);
    row.style.setProperty('--cat-color', category.color || '#6c8cff');
    row.innerHTML = `<span class="request-category__preview"><i class="fas ${escapeHtml(category.icon || 'fa-folder')}"></i></span>
        <input class="form-control request-category__id" maxlength="48" placeholder="general" value="${escapeHtml(id)}" aria-label="Category ID">
        <input class="form-control request-category__label" maxlength="80" placeholder="${requestIsRu ? 'Название категории' : 'Category name'}" value="${escapeHtml((requestIsRu ? labels.ru : labels.en) || labels.ru || labels.en || '')}" aria-label="Category label">
        <input class="form-control request-category__icon" maxlength="40" placeholder="fa-folder" value="${escapeHtml(category.icon || 'fa-folder')}" aria-label="Icon">
        <input class="form-control form-control-color request-category__color" type="color" value="${escapeHtml(category.color || '#6c8cff')}" aria-label="Color">
        <label class="request-category__enabled" title="${requestIsRu ? 'Включена' : 'Enabled'}"><input class="form-check-input" type="checkbox" ${category.enabled !== false ? 'checked' : ''}></label>
        <span class="request-category__order"><button type="button" title="${requestIsRu ? 'Выше' : 'Move up'}" onclick="moveRequestCategory(this,-1)"><i class="fas fa-chevron-up"></i></button><button type="button" title="${requestIsRu ? 'Ниже' : 'Move down'}" onclick="moveRequestCategory(this,1)"><i class="fas fa-chevron-down"></i></button></span>
        <button class="request-category__remove" type="button" onclick="this.closest('.request-category').remove()" title="${requestIsRu ? 'Удалить' : 'Remove'}"><i class="fas fa-trash"></i></button>`;
    row.querySelector('.request-category__color').addEventListener('input', event => row.style.setProperty('--cat-color', event.target.value));
    row.querySelector('.request-category__icon').addEventListener('input', event => row.querySelector('.request-category__preview i').className = 'fas ' + event.target.value.replace(/[^a-z0-9-]/gi, ''));
    return row;
}
Object.entries(requestInitialCategories).forEach(([id, category]) => categoryList.append(categoryRow(id, category)));
function addRequestCategory() { categoryList.append(categoryRow('', {enabled:true, icon:'fa-folder', color:'#6c8cff'})); categoryList.lastElementChild.querySelector('.request-category__id').focus(); }
function moveRequestCategory(button, direction) {
    const row = button.closest('.request-category');
    const sibling = direction < 0 ? row.previousElementSibling : row.nextElementSibling;
    if (!sibling) return;
    if (direction < 0) categoryList.insertBefore(row, sibling); else categoryList.insertBefore(sibling, row);
}
function restoreRequestCategories() {
    if (!confirm(requestIsRu ? 'Заменить текущие категории готовым стандартным набором?' : 'Replace current categories with the standard preset set?')) return;
    categoryList.replaceChildren();
    Object.entries(requestDefaultCategories).forEach(([id, category]) => categoryList.append(categoryRow(id, category)));
}

async function saveRequestSettings() {
    const button = document.getElementById('requestSaveBtn');
    const categories = {};
    for (const [sort, row] of [...categoryList.querySelectorAll('.request-category')].entries()) {
        const id = row.querySelector('.request-category__id').value.trim().toLowerCase().replace(/[^a-z0-9_-]+/g, '-').replace(/^-+|-+$/g, '');
        const label = row.querySelector('.request-category__label').value.trim();
        if (!id || !label) { alert(requestIsRu ? 'У каждой категории нужны ID и название.' : 'Every category needs an ID and a name.'); return; }
        if (categories[id]) { alert(requestIsRu ? 'ID категорий не должны повторяться.' : 'Category IDs must be unique.'); return; }
        let labels = {};
        try { labels = JSON.parse(row.dataset.labels || '{}'); } catch (_) {}
        labels[requestIsRu ? 'ru' : 'en'] = label;
        if (!labels.en) labels.en = label;
        categories[id] = {labels,icon:row.querySelector('.request-category__icon').value.trim(),color:row.querySelector('.request-category__color').value,enabled:row.querySelector('.request-category__enabled input').checked,sort:(sort + 1) * 10};
    }
    button.disabled = true;
    try {
        const response = await fetch('/api/admin/request/save', {method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({enabled:document.getElementById('requestEnabled').checked,allow_new_tickets:document.getElementById('requestAllowNew').checked,allow_reopen:document.getElementById('requestAllowReopen').checked,max_open_tickets_per_user:Number(document.getElementById('requestMaxOpen').value),title_min_length:Number(document.getElementById('requestTitleMin').value),message_max_length:Number(document.getElementById('requestMessageMax').value),categories})});
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.error || 'Save failed');
        button.innerHTML = `<i class="fas fa-check me-2"></i>${requestIsRu ? 'Сохранено' : 'Saved'}`;
        setTimeout(() => button.innerHTML = `<i class="fas fa-floppy-disk me-2"></i>${requestIsRu ? 'Сохранить изменения' : 'Save changes'}`, 1800);
    } catch (error) { alert(error.message); } finally { button.disabled = false; }
}
</script>
</body>
</html>
