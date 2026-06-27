<?php
$adminActivePage = 'navigation';
$isRu = ($currentLang ?? 'en') === 'ru';
$footerText = $config['footer']['text'] ?? '';
$navLinks = $config['navigation'] ?? [];
$navbarLinks = $navLinks['navbar'] ?? [];
$footerLinks = $navLinks['footer'] ?? [];
$footerGroups = $config['footer']['groups'] ?? [];
$social = $config['footer']['social'] ?? [];

$dedupeLinks = function(array $links): array {
    $seen = [];
    $result = [];
    foreach ($links as $link) {
        $path = trim((string)($link['path'] ?? ''));
        $name = trim((string)($link['name'] ?? ''));
        $key = strtolower($name . '|' . $path);
        if ($path === '' || $name === '' || isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $result[] = $link;
    }
    usort($result, function($a, $b) { return ($a['sort'] ?? 0) <=> ($b['sort'] ?? 0); });
    return $result;
};

$navbarLinks = $dedupeLinks($navbarLinks);
$footerLinks = $dedupeLinks($footerLinks);
if (!is_array($footerGroups) || empty($footerGroups)) {
    $footerGroups = [['links' => $footerLinks]];
}

$socials = [
    ['id' => 'discord', 'icon' => 'fab fa-discord', 'label' => 'Discord'],
    ['id' => 'telegram', 'icon' => 'fab fa-telegram', 'label' => 'Telegram'],
    ['id' => 'youtube', 'icon' => 'fab fa-youtube', 'label' => 'YouTube'],
    ['id' => 'github', 'icon' => 'fab fa-github', 'label' => 'GitHub'],
];

$copy = [
    'title' => $isRu ? 'Навигация' : 'Navigation',
    'hero' => $isRu ? 'Структура сайта' : 'Website structure',
    'hero_text' => $isRu ? 'Управление верхним меню, футером и ссылками проекта.' : 'Manage the top menu, footer and project links.',
    'add_top' => $isRu ? 'Добавить пункт в верхнее меню' : 'Add item to top menu',
    'top_menu' => $isRu ? 'Верхнее меню' : 'Top menu',
    'footer' => $isRu ? 'Футер' : 'Footer',
    'footer_text' => $isRu ? 'Текст под названием сайта' : 'Text under the site name',
    'footer_rows' => $isRu ? 'Ряды ссылок' : 'Link rows',
    'add_row' => $isRu ? 'Добавить ряд' : 'Add row',
    'add_link' => $isRu ? 'Добавить ссылку' : 'Add link',
    'row' => $isRu ? 'Ряд' : 'Row',
    'social' => $isRu ? 'Социальные сети' : 'Social networks',
    'save_all' => $isRu ? 'Сохранить всё' : 'Save all',
    'saving' => $isRu ? 'Сохранение...' : 'Saving...',
    'saved' => $isRu ? 'Навигация сохранена' : 'Navigation saved',
    'error' => $isRu ? 'Ошибка сохранения' : 'Save error',
    'name' => $isRu ? 'Название' : 'Name',
    'path' => $isRu ? 'Ссылка' : 'Path',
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
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <div class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow"><?= e($copy['hero']) ?></div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div>
                <h1><?= e($copy['title']) ?></h1>
                <p><?= e($copy['hero_text']) ?></p>
            </div>
            <button type="button" class="admin-action-btn" onclick="addNavbarRow()"><i class="fas fa-plus me-2"></i><?= e($copy['add_top']) ?></button>
        </div>
    </div>

    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"><?= e($copy['saved']) ?></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <section class="admin-nav-grid">
        <article class="admin-card admin-nav-panel">
            <div class="admin-nav-panel-head">
                <div>
                    <div class="admin-card__eyebrow"><?= e($copy['top_menu']) ?></div>
                    <h5><?= e($copy['top_menu']) ?></h5>
                </div>
                <span class="admin-status-pill"><i class="fas fa-bars"></i><?= count($navbarLinks) ?></span>
            </div>
            <div class="admin-nav-list" id="navbarLinksContainer">
                <?php foreach ($navbarLinks as $link): ?>
                    <div class="admin-nav-row nav-item-wrapper" data-type="navbar">
                        <span class="admin-nav-grip"><i class="fas fa-grip-vertical"></i></span>
                        <input type="text" class="form-control nav-name" value="<?= e($link['name'] ?? '') ?>" placeholder="<?= e($copy['name']) ?>">
                        <input type="text" class="form-control nav-path" value="<?= e($link['path'] ?? '') ?>" placeholder="/skins">
                        <input type="number" class="form-control nav-sort" value="<?= e($link['sort'] ?? 0) ?>" placeholder="0">
                        <input type="hidden" class="nav-icon" value="<?= e($link['icon'] ?? '') ?>">
                        <button type="button" class="admin-row-danger" onclick="deleteRow(this)"><i class="fas fa-trash"></i></button>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="admin-card admin-nav-panel">
            <div class="admin-nav-panel-head">
                <div>
                    <div class="admin-card__eyebrow"><?= e($copy['footer']) ?></div>
                    <h5><?= e($copy['footer']) ?></h5>
                </div>
                <button type="button" class="admin-soft-btn" onclick="addFooterGroup()"><i class="fas fa-layer-group me-2"></i><?= e($copy['add_row']) ?></button>
            </div>
            <label class="form-label"><?= e($copy['footer_text']) ?></label>
            <textarea class="form-control admin-compact-textarea" id="footerText" rows="3"><?= e($footerText) ?></textarea>
            <div class="mt-3">
                <div class="form-label mb-2"><?= e($copy['footer_rows']) ?></div>
                <div id="footerGroupsContainer" class="d-grid gap-3">
                    <?php foreach ($footerGroups as $groupIndex => $group): ?>
                        <?php $groupLinks = $dedupeLinks((array)($group['links'] ?? [])); ?>
                        <div class="admin-card p-3 footer-group-editor" data-group-index="<?= (int)$groupIndex ?>">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                <strong><?= e($copy['row']) ?> <?= (int)$groupIndex + 1 ?></strong>
                                <div class="d-flex gap-2">
                                    <button type="button" class="admin-soft-btn" onclick="addFooterGroupLink(this)"><i class="fas fa-plus me-2"></i><?= e($copy['add_link']) ?></button>
                                    <button type="button" class="admin-row-danger" onclick="deleteFooterGroup(this)"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                            <div class="d-grid gap-2 footer-group-links">
                                <?php foreach ($groupLinks as $link): ?>
                                    <div class="admin-nav-row admin-nav-row--footer">
                                        <input type="text" class="form-control footer-link-name" value="<?= e($link['name'] ?? '') ?>" placeholder="<?= e($copy['name']) ?>">
                                        <input type="text" class="form-control footer-link-path" value="<?= e($link['path'] ?? '') ?>" placeholder="/legal">
                                        <button type="button" class="admin-row-danger" onclick="deleteRow(this)"><i class="fas fa-trash"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
    </section>

    <section class="admin-card admin-social-panel">
        <div class="admin-nav-panel-head">
            <div>
                <div class="admin-card__eyebrow"><?= e($copy['social']) ?></div>
                <h5><?= e($copy['social']) ?></h5>
            </div>
        </div>
        <div class="admin-social-grid">
            <?php foreach ($socials as $soc): ?>
                <label class="admin-social-input">
                    <span><i class="<?= e($soc['icon']) ?>"></i><?= e($soc['label']) ?></span>
                    <input type="text" class="form-control social-link" data-id="<?= e($soc['id']) ?>" value="<?= e($social[$soc['id']] ?? '') ?>" placeholder="https://...">
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="save-all-container">
        <button class="btn btn-save-all" onclick="saveNavigation()" id="saveBtn">
            <i class="fas fa-save"></i><span><?= e($copy['save_all']) ?></span>
        </button>
    </div>
</div>
<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
const navText = <?= jsonForHtml($copy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function deleteRow(btn) {
    const row = btn.closest('.admin-nav-row, .nav-item-wrapper');
    if (row) row.remove();
}

function addNavbarRow() {
    const container = document.getElementById('navbarLinksContainer');
    const row = document.createElement('div');
    row.className = 'admin-nav-row nav-item-wrapper';
    row.dataset.type = 'navbar';
    row.innerHTML = `
        <span class="admin-nav-grip"><i class="fas fa-grip-vertical"></i></span>
        <input type="text" class="form-control nav-name" placeholder="${navText.name}">
        <input type="text" class="form-control nav-path" placeholder="/skins">
        <input type="number" class="form-control nav-sort" value="0" placeholder="0">
        <input type="hidden" class="nav-icon" value="">
        <button type="button" class="admin-row-danger" onclick="deleteRow(this)"><i class="fas fa-trash"></i></button>
    `;
    container.appendChild(row);
}

function addFooterGroup() {
    const container = document.getElementById('footerGroupsContainer');
    const group = document.createElement('div');
    group.className = 'admin-card p-3 footer-group-editor';
    group.innerHTML = `
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <strong>${navText.row}</strong>
            <div class="d-flex gap-2">
                <button type="button" class="admin-soft-btn" onclick="addFooterGroupLink(this)"><i class="fas fa-plus me-2"></i>${navText.add_link}</button>
                <button type="button" class="admin-row-danger" onclick="deleteFooterGroup(this)"><i class="fas fa-trash"></i></button>
            </div>
        </div>
        <div class="d-grid gap-2 footer-group-links"></div>
    `;
    container.appendChild(group);
    addFooterGroupLink(group.querySelector('.admin-soft-btn'));
    refreshFooterGroupNumbers();
}

function addFooterGroupLink(trigger) {
    const group = trigger.closest('.footer-group-editor');
    const linksContainer = group.querySelector('.footer-group-links');
    const row = document.createElement('div');
    row.className = 'admin-nav-row admin-nav-row--footer';
    row.innerHTML = `
        <input type="text" class="form-control footer-link-name" placeholder="${navText.name}">
        <input type="text" class="form-control footer-link-path" placeholder="/legal">
        <button type="button" class="admin-row-danger" onclick="deleteRow(this)"><i class="fas fa-trash"></i></button>
    `;
    linksContainer.appendChild(row);
}

function deleteFooterGroup(btn) {
    const group = btn.closest('.footer-group-editor');
    if (group) {
        group.remove();
        refreshFooterGroupNumbers();
    }
}

function refreshFooterGroupNumbers() {
    document.querySelectorAll('.footer-group-editor').forEach((group, index) => {
        const title = group.querySelector('strong');
        if (title) title.textContent = `${navText.row} ${index + 1}`;
    });
}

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

async function saveNavigation() {
    const btn = document.getElementById('saveBtn');
    const old = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + navText.saving;

    const headerLinks = [];
    document.querySelectorAll('.nav-item-wrapper[data-type="navbar"]').forEach((el, index) => {
        const name = el.querySelector('.nav-name').value.trim();
        const path = el.querySelector('.nav-path').value.trim();
        if (!name || !path) return;
        headerLinks.push({
            name,
            path,
            sort: parseInt(el.querySelector('.nav-sort').value, 10) || index,
            icon: el.querySelector('.nav-icon')?.value || ''
        });
    });

    const footerGroups = [];
    const footerFlatLinks = [];
    document.querySelectorAll('.footer-group-editor').forEach((groupEl, groupIndex) => {
        const groupLinks = [];
        groupEl.querySelectorAll('.admin-nav-row--footer').forEach((el, linkIndex) => {
            const name = el.querySelector('.footer-link-name').value.trim();
            const path = el.querySelector('.footer-link-path').value.trim();
            if (!name || !path) return;
            const link = { name, path, sort: groupIndex * 100 + linkIndex, icon: '' };
            groupLinks.push(link);
            footerFlatLinks.push(link);
        });
        if (groupLinks.length) {
            footerGroups.push({ links: groupLinks });
        }
    });

    const social = {};
    document.querySelectorAll('.social-link').forEach(el => { social[el.dataset.id] = el.value.trim(); });

    try {
        const resp = await fetch('/api/admin/navigation/save', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                navbar: headerLinks,
                footer: footerFlatLinks,
                footerSettings: {
                    text: document.getElementById('footerText').value,
                    links: footerFlatLinks,
                    groups: footerGroups,
                    social
                }
            })
        });
        const result = await resp.json();
        showToast(result.message || navText.saved, !!(result.success || result.status === 'success'));
    } catch (e) {
        showToast(navText.error, false);
    } finally {
        btn.disabled = false;
        btn.innerHTML = old;
    }
}
</script>
</body>
</html>
