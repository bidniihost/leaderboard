<?php
$isRu = ($currentLang ?? 'en') === 'ru';
$tr = static function (string $ru, string $en, ?string $uk = null, ?string $pl = null) use ($currentLang): string {
    return match ($currentLang ?? 'en') {
        'ru' => $ru,
        'uk' => $uk ?? $en,
        'pl' => $pl ?? $en,
        default => $en,
    };
};
$adminActivePage = 'users';
$currentAdminSteamId = preg_replace('/[^0-9]/', '', (string)($_SESSION['steam_user']['steamid'] ?? $config['steamId'] ?? ''));
$users = awesomeGetUsers();
$roles = awesomeGetRoles();
$balanceSymbol = 'Yu';
try {
    require_once ROOT_DIR . '/src/payments_runtime.php';
    $paymentsPdo = getPaymentsPdo($config);
    initPaymentsDatabase($paymentsPdo);
    $balanceSymbol = getPaymentSetting($paymentsPdo, 'base_currency_symbol', 'Yu');
    $steamIds = array_values(array_filter(array_map(static fn($u) => (string)($u['steamid'] ?? ''), $users)));
    if (!empty($steamIds)) {
        $placeholders = implode(',', array_fill(0, count($steamIds), '?'));
        $stmtBalances = $paymentsPdo->prepare("SELECT id, balance FROM users WHERE id IN ($placeholders)");
        $stmtBalances->execute($steamIds);
        $balances = [];
        foreach ($stmtBalances->fetchAll(PDO::FETCH_ASSOC) as $balanceRow) {
            $balances[(string)$balanceRow['id']] = (float)$balanceRow['balance'];
        }
        foreach ($users as &$userRow) {
            $userRow['balance'] = $balances[(string)($userRow['steamid'] ?? '')] ?? 0.0;
        }
        unset($userRow);
    }
} catch (Throwable $e) {
    foreach ($users as &$userRow) {
        $userRow['balance'] = 0.0;
    }
    unset($userRow);
}
$totalUsers = count($users);
$bannedUsers = count(array_filter($users, static fn($u) => !empty($u['is_banned'])));
$activeToday = count(array_filter($users, static function ($u) {
    $last = strtotime((string)($u['last_seen'] ?? '')) ?: 0;
    return $last >= strtotime('today');
}));
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($isRu ? 'Пользователи' : 'Users') ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <section class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow"><?= e($isRu ? 'Контроль доступа' : 'Access control') ?></div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div>
                <h1><?= e($isRu ? 'Пользователи' : 'Users') ?></h1>
                <p><?= e($isRu ? 'Steam-входы, баны, готовые роли и кастомные теги для профиля.' : 'Steam sign-ins, bans, preset roles and custom profile tags.') ?></p>
            </div>
        </div>
    </section>

    <div class="admin-user-metrics">
        <article><span><?= e($isRu ? 'Всего' : 'Total') ?></span><strong><?= $totalUsers ?></strong></article>
        <article><span><?= e($isRu ? 'Сегодня' : 'Today') ?></span><strong><?= $activeToday ?></strong></article>
        <article><span><?= e($isRu ? 'Забанено' : 'Banned') ?></span><strong><?= $bannedUsers ?></strong></article>
    </div>

    <section class="admin-card admin-users-card">
        <div class="admin-table-toolbar">
            <div>
                <div class="admin-card__eyebrow"><?= e($isRu ? 'Steam авторизации' : 'Steam logins') ?></div>
                <h5><?= e($isRu ? 'Список пользователей' : 'User list') ?></h5>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="admin-soft-btn" onclick="openRoleModal()"><i class="fas fa-tags me-2"></i><?= e($isRu ? 'Роли' : 'Roles') ?></button>
                <input type="search" class="form-control admin-table-search" id="userSearch" placeholder="<?= e($isRu ? 'Поиск по имени, SteamID, IP...' : 'Search by name, SteamID, IP...') ?>">
            </div>
        </div>

        <?php if (empty($users)): ?>
            <div class="admin-empty-state">
                <i class="fas fa-user-clock"></i>
                <strong><?= e($isRu ? 'Пока нет авторизаций' : 'No sign-ins yet') ?></strong>
                <span><?= e($isRu ? 'Когда игрок войдёт через Steam, он появится здесь.' : 'When a player signs in through Steam, they will appear here.') ?></span>
            </div>
        <?php else: ?>
            <div class="admin-user-list" id="userList">
                <?php foreach ($users as $u): ?>
                    <?php
                    $steamId = (string)($u['steamid'] ?? '');
                    $isSelfUser = $currentAdminSteamId !== '' && $steamId === $currentAdminSteamId;
                    $payload = htmlspecialchars(json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                    ?>
                    <article class="admin-user-row <?= !empty($u['is_banned']) ? 'is-banned' : '' ?>" data-search="<?= e(strtolower(($u['displayName'] ?? '') . ' ' . $steamId . ' ' . ($u['ip'] ?? ''))) ?>">
                        <img src="<?= e($u['avatar'] ?? '') ?>" alt="" class="admin-user-avatar">
                        <div class="admin-user-main">
                            <strong><?= e($u['displayName'] ?? 'Unknown') ?></strong>
                            <span><?= e($steamId) ?></span>
                            <?php if (!empty($u['custom_tag']['text'])): ?>
                                <span class="admin-user-tag">
                                    <?php if (!empty($u['custom_tag']['icon_url'])): ?><img src="<?= e($u['custom_tag']['icon_url']) ?>" alt=""><?php endif; ?>
                                    <?= e($u['custom_tag']['text']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="admin-user-meta"><span>IP</span><button type="button" onclick="copyText('<?= e($u['ip'] ?? '') ?>')"><?= e($u['ip'] ?? '-') ?></button></div>
                        <div class="admin-user-meta"><span><?= e($tr('Баланс', 'Balance', 'Баланс', 'Saldo')) ?></span><b><?= e(number_format((float)($u['balance'] ?? 0), 2, '.', ' ') . ' ' . $balanceSymbol) ?></b></div>
                        <div class="admin-user-meta"><span><?= e($isRu ? 'Заходил' : 'Last seen') ?></span><b><?= e($u['last_seen'] ?? '-') ?></b></div>
                        <div class="admin-user-status <?= !empty($u['is_banned']) ? 'danger' : 'ok' ?>"><?= e(!empty($u['is_banned']) ? $tr('Бан', 'Banned', 'Бан', 'Ban') : $tr('ОК', 'OK', 'ОК', 'OK')) ?></div>
                        <div class="admin-user-actions">
                            <button type="button" class="admin-soft-btn" data-user="<?= $payload ?>" onclick="openUserModal(this)"><i class="fas fa-eye"></i></button>
                            <a class="admin-soft-btn" href="<?= e(sanitizeSteamCommunityUrl((string)($u['profileurl'] ?? ('https://steamcommunity.com/profiles/' . $steamId))) ?: ('https://steamcommunity.com/profiles/' . $steamId)) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                            <?php if ($isSelfUser): ?>
                                <button type="button" class="admin-action-btn admin-action-btn--muted" disabled><?= e($isRu ? 'Это вы' : 'You') ?></button>
                            <?php elseif (!empty($u['is_banned'])): ?>
                                <button type="button" class="admin-action-btn admin-action-btn--green" onclick="toggleBan('<?= e($steamId) ?>', false)"><?= e($isRu ? 'Разбан' : 'Unban') ?></button>
                            <?php else: ?>
                                <button type="button" class="admin-action-btn admin-action-btn--danger" onclick="toggleBan('<?= e($steamId) ?>', true)"><?= e($tr('Бан', 'Ban', 'Бан', 'Ban')) ?></button>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="modal fade" id="userInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content admin-modal-card">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle"><?= e($isRu ? 'Пользователь' : 'User') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre class="admin-user-json" id="userJsonBox"></pre>
                <hr>
                <form id="userBalanceForm" onsubmit="saveUserBalance(event)" class="mb-4">
                    <input type="hidden" id="userBalanceSteamId" name="steamid">
                    <div class="admin-card__eyebrow"><?= e($tr('Баланс игрока', 'Player balance', 'Баланс гравця', 'Saldo gracza')) ?></div>
                    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                        <strong id="userBalanceCurrent">0.00 <?= e($balanceSymbol) ?></strong>
                        <span class="text-muted small"><?= e($isRu ? 'Изменение сразу применяется к профилю игрока.' : 'Changes are applied to the player profile immediately.') ?></span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label"><?= e($isRu ? 'Действие' : 'Action') ?></label>
                            <select class="form-select" id="userBalanceAction" name="action">
                                <option value="add"><?= e($tr('Прибавить', 'Add', 'Додати', 'Dodaj')) ?></option>
                                <option value="subtract"><?= e($isRu ? 'Списать' : 'Subtract') ?></option>
                                <option value="set"><?= e($isRu ? 'Установить' : 'Set') ?></option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label"><?= e($tr('Сумма', 'Amount', 'Сума', 'Kwota')) ?></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="userBalanceAmount" name="amount" placeholder="0.00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?= e($tr('Причина', 'Reason', 'Причина', 'Powód')) ?></label>
                            <input type="text" class="form-control" id="userBalanceReason" name="reason" placeholder="<?= e($tr('Например: компенсация, тест, покупка', 'Example: compensation, test, purchase', 'Наприклад: компенсація, тест, покупка', 'Na przykład: rekompensata, test, zakup')) ?>">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="admin-action-btn"><i class="fas fa-wallet me-2"></i><?= e($isRu ? 'Сохранить баланс' : 'Save balance') ?></button>
                    </div>
                </form>
                <hr>
                <form id="userTagForm" onsubmit="saveUserTag(event)">
                    <input type="hidden" id="userTagSteamId" name="steamid">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><?= e($isRu ? 'Готовая роль' : 'Preset role') ?></label>
                            <select class="form-select" id="userRoleSelect" name="role_id">
                                <option value=""><?= e($tr('Без роли', 'No role', 'Без ролі', 'Bez roli')) ?></option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= e($role['id']) ?>"><?= e($role['name']) ?> - <?= e($role['tag_text']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><?= e($isRu ? 'Текст тега' : 'Tag text') ?></label>
                            <input type="text" class="form-control" id="userCustomText" name="custom_text" placeholder="<?= e($tr('Например: Основатель', 'Example: Founder', 'Наприклад: Засновник', 'Na przykład: Założyciel')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label"><?= e($tr('Ссылка на иконку', 'Icon URL', 'Посилання на іконку', 'Link do ikony')) ?></label>
                            <input type="url" class="form-control" id="userCustomIcon" name="custom_icon" placeholder="https://...">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-3">
                        <div class="admin-user-tag-preview" id="userTagPreview"><?= e($isRu ? 'Тег не задан' : 'No tag yet') ?></div>
                        <button type="submit" class="admin-action-btn"><?= e($isRu ? 'Сохранить тег' : 'Save tag') ?></button>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="admin-soft-btn" onclick="copyUserInfo()"><i class="fas fa-copy me-2"></i><?= e($isRu ? 'Скопировать' : 'Copy') ?></button>
                <button type="button" class="admin-action-btn" data-bs-dismiss="modal"><?= e($isRu ? 'Готово' : 'Done') ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="roleManagerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content admin-modal-card">
            <div class="modal-header">
                <h5 class="modal-title"><?= e($isRu ? 'Роли и готовые теги' : 'Roles and preset tags') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="roleForm" onsubmit="saveRole(event)">
                    <input type="hidden" id="roleId" name="id">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label"><?= e($tr('Название роли', 'Role name', 'Назва ролі', 'Nazwa roli')) ?></label>
                            <input type="text" class="form-control" id="roleName" name="name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><?= e($isRu ? 'Текст тега' : 'Tag text') ?></label>
                            <input type="text" class="form-control" id="roleTagText" name="tag_text" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label"><?= e($tr('Ссылка на иконку', 'Icon URL', 'Посилання на іконку', 'Link do ikony')) ?></label>
                            <input type="url" class="form-control" id="roleIconUrl" name="icon_url" placeholder="https://...">
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-end">
                        <button type="submit" class="admin-action-btn"><?= e($isRu ? 'Сохранить роль' : 'Save role') ?></button>
                    </div>
                </form>

                <div class="admin-role-list mt-4">
                    <?php foreach ($roles as $role): ?>
                        <article class="admin-role-card" data-role='<?= htmlspecialchars(json_encode($role, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?>'>
                            <div class="admin-role-card__main">
                                <strong><?= e($role['name']) ?></strong>
                                <span>
                                    <?php if (!empty($role['icon_url'])): ?><img src="<?= e($role['icon_url']) ?>" alt=""><?php endif; ?>
                                    <?= e($role['tag_text']) ?>
                                </span>
                            </div>
                            <div class="admin-role-card__actions">
                                <button type="button" class="admin-soft-btn" onclick="editRole(this)"><i class="fas fa-pen"></i></button>
                                <button type="button" class="admin-action-btn admin-action-btn--danger" onclick="deleteRole(this)"><?= e($isRu ? 'Удалить' : 'Delete') ?></button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
    const userRoles = <?= jsonForHtml($roles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const usersText = {
        banReason: <?= json_encode($tr('Причина бана:', 'Ban reason:', 'Причина бану:', 'Powód bana:')) ?>,
        banned: <?= json_encode($isRu ? 'Пользователь забанен' : 'User banned') ?>,
        unbanned: <?= json_encode($isRu ? 'Пользователь разбанен' : 'User unbanned') ?>,
        error: <?= json_encode($tr('Ошибка действия', 'Action failed', 'Помилка дії', 'Błąd operacji')) ?>,
        noTag: <?= json_encode($isRu ? 'Тег не задан' : 'No tag yet') ?>
    };
    usersText.balanceSaved = <?= json_encode($tr('Баланс сохранён', 'Balance saved', 'Баланс збережено', 'Saldo zapisane')) ?>;
    const balanceSymbol = <?= jsonForHtml($balanceSymbol) ?>;

    document.getElementById('userSearch')?.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.admin-user-row').forEach(row => {
            row.style.display = row.dataset.search.includes(q) ? '' : 'none';
        });
    });

    function copyText(text) {
        navigator.clipboard?.writeText(text || '');
    }

    function copyUserInfo() {
        copyText(document.getElementById('userJsonBox').textContent);
    }

    function openUserModal(btn) {
        const data = JSON.parse(btn.dataset.user || '{}');
        document.getElementById('userModalTitle').textContent = data.displayName || data.steamid || 'User';
        document.getElementById('userJsonBox').textContent = JSON.stringify(data, null, 2);
        document.getElementById('userTagSteamId').value = data.steamid || '';
        document.getElementById('userBalanceSteamId').value = data.steamid || '';
        document.getElementById('userBalanceCurrent').textContent = formatBalance(data.balance || 0);
        document.getElementById('userBalanceAmount').value = '';
        document.getElementById('userBalanceReason').value = '';
        document.getElementById('userBalanceAction').value = 'add';
        document.getElementById('userRoleSelect').value = data.custom_tag?.role_id || '';
        document.getElementById('userCustomText').value = data.custom_tag?.source?.includes('custom') ? (data.custom_tag?.text || '') : '';
        document.getElementById('userCustomIcon').value = data.custom_tag?.source?.includes('custom') ? (data.custom_tag?.icon_url || '') : '';
        updateUserTagPreview();
        new bootstrap.Modal(document.getElementById('userInfoModal')).show();
    }

    function formatBalance(value) {
        const numeric = Number(value || 0);
        return numeric.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ' + balanceSymbol;
    }

    function updateUserTagPreview() {
        const roleId = document.getElementById('userRoleSelect').value;
        const customText = document.getElementById('userCustomText').value.trim();
        const customIcon = document.getElementById('userCustomIcon').value.trim();
        const role = userRoles.find(item => String(item.id) === String(roleId));
        const text = customText || role?.tag_text || '';
        const icon = customIcon || role?.icon_url || '';
        const preview = document.getElementById('userTagPreview');
        if (!preview) return;
        preview.replaceChildren();
        if (!text) {
            preview.textContent = usersText.noTag;
            return;
        }
        if (icon) {
            const image = document.createElement('img');
            image.src = icon;
            image.alt = '';
            preview.appendChild(image);
        }
        const textNode = document.createElement('span');
        textNode.textContent = text;
        preview.appendChild(textNode);
    }

    async function saveUserTag(event) {
        event.preventDefault();
        const payload = {
            steamid: document.getElementById('userTagSteamId').value,
            role_id: document.getElementById('userRoleSelect').value,
            custom_text: document.getElementById('userCustomText').value,
            custom_icon: document.getElementById('userCustomIcon').value
        };
        try {
            const response = await fetch('/api/admin/users/tag', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if (!result.success) throw new Error(result.message || usersText.error);
            location.reload();
        } catch (err) {
            alert(err.message || usersText.error);
        }
    }

    async function saveUserBalance(event) {
        event.preventDefault();
        const payload = {
            steamid: document.getElementById('userBalanceSteamId').value,
            action: document.getElementById('userBalanceAction').value,
            amount: document.getElementById('userBalanceAmount').value,
            reason: document.getElementById('userBalanceReason').value
        };
        try {
            const response = await fetch('/api/admin/users/balance', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if (!result.success) throw new Error(result.message || usersText.error);
            document.getElementById('userBalanceCurrent').textContent = formatBalance(result.balance || 0);
            setTimeout(() => location.reload(), 350);
        } catch (err) {
            alert(err.message || usersText.error);
        }
    }

    function openRoleModal() {
        document.getElementById('roleForm').reset();
        document.getElementById('roleId').value = '';
        new bootstrap.Modal(document.getElementById('roleManagerModal')).show();
    }

    function editRole(button) {
        const card = button.closest('.admin-role-card');
        const role = JSON.parse(card?.dataset.role || '{}');
        document.getElementById('roleId').value = role.id || '';
        document.getElementById('roleName').value = role.name || '';
        document.getElementById('roleTagText').value = role.tag_text || '';
        document.getElementById('roleIconUrl').value = role.icon_url || '';
    }

    async function saveRole(event) {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(event.target).entries());
        const response = await fetch('/api/admin/users/roles', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const result = await response.json();
        if (!result.success) {
            alert(result.message || usersText.error);
            return;
        }
        location.reload();
    }

    async function deleteRole(button) {
        const card = button.closest('.admin-role-card');
        const role = JSON.parse(card?.dataset.role || '{}');
        if (!role.id) return;
        const response = await fetch('/api/admin/users/roles/delete', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: role.id})
        });
        const result = await response.json();
        if (!result.success) {
            alert(result.message || usersText.error);
            return;
        }
        location.reload();
    }

    async function toggleBan(steamid, banned) {
        const reason = banned ? (prompt(usersText.banReason, '') || '') : '';
        try {
            const response = await fetch('/api/admin/users/ban', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({steamid, banned, reason})
            });
            const result = await response.json();
            if (!result.success) throw new Error(result.message || usersText.error);
            location.reload();
        } catch (err) {
            alert(err.message || usersText.error);
        }
    }

    document.getElementById('userRoleSelect')?.addEventListener('change', updateUserTagPreview);
    document.getElementById('userCustomText')?.addEventListener('input', updateUserTagPreview);
    document.getElementById('userCustomIcon')?.addEventListener('input', updateUserTagPreview);
</script>
</body>
</html>

