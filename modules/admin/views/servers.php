<?php
/** Admin servers settings page */
$isRu = ($currentLang ?? 'en') === 'ru';
$servers = $config['servers'] ?? [];
try {
    if (!empty($config['siteDB'])) {
        $sitePdo = getSiteDb($config);
        $dbServers = getServers($sitePdo);
        if (!empty($dbServers)) {
            $servers = array_map(static function (array $server): array {
                return [
                    'id' => $server['id'] ?? null,
                    'name' => $server['name'] ?? '',
                    'ip' => $server['ip'] ?? '',
                    'port' => $server['port'] ?? 27015,
                    'rcon' => $server['rcon'] ?? '',
                    'vip_sid' => $server['vip_sid'] ?? 1,
                    'punishment_sid' => $server['punishment_sid'] ?? 1,
                    'mode' => $server['mode'] ?? 'PUBLIC',
                    'tag' => $server['tag'] ?? '',
                ];
            }, $dbServers);
        }
    }
} catch (Throwable $e) {
}
$modeOptions = ['PUBLIC', 'AWP', 'MANIAC', 'BHOP', 'SURF', 'ARENA', 'DM', 'RETAKE', 'KZ', 'HNS', 'MIX', 'ZOMBIE', 'OTHER'];
$serversJson = jsonForHtml(array_values($servers), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($isRu ? 'Серверы' : 'Servers') ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .servers-toolbar { display:flex; gap:12px; flex-wrap:wrap; align-items:center; justify-content:space-between; margin-bottom:22px; }
        .server-admin-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(300px,1fr)); gap:18px; }
        .server-admin-card { position:relative; overflow:hidden; min-height:220px; border-radius:26px; padding:20px; background:linear-gradient(145deg, rgba(30,34,42,.92), rgba(13,15,20,.94)); border:1px solid rgba(255,255,255,.08); box-shadow:0 24px 70px rgba(0,0,0,.26); }
        .server-admin-card::before { content:""; position:absolute; inset:-30% auto auto -15%; width:230px; height:230px; border-radius:50%; background:rgba(255,179,71,.12); filter:blur(10px); }
        .server-card-top { position:relative; display:flex; justify-content:space-between; gap:14px; align-items:flex-start; margin-bottom:18px; }
        .server-title { color:var(--text-primary); font-weight:950; font-size:1.18rem; letter-spacing:-.03em; margin:0; }
        .server-address { color:var(--text-secondary); font-size:.86rem; margin-top:4px; }
        .server-badges { display:flex; gap:8px; flex-wrap:wrap; margin:14px 0 18px; }
        .server-badge { border-radius:999px; padding:6px 10px; font-size:.7rem; font-weight:900; letter-spacing:.08em; text-transform:uppercase; border:1px solid rgba(255,255,255,.08); color:var(--text-secondary); background:rgba(255,255,255,.045); }
        .server-badge.mode { color:#ffd166; background:rgba(255,179,71,.12); border-color:rgba(255,179,71,.24); }
        .server-badge.tag { color:#9fd2ff; background:rgba(24,144,255,.12); border-color:rgba(24,144,255,.22); }
        .server-live { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-top:14px; }
        .server-live-item { border-radius:18px; padding:12px; background:rgba(255,255,255,.045); border:1px solid rgba(255,255,255,.065); }
        .server-live-item span { display:block; color:var(--text-secondary); font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em; }
        .server-live-item strong { display:block; color:var(--text-primary); margin-top:4px; font-size:.95rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .server-state { display:inline-flex; align-items:center; gap:8px; border-radius:999px; padding:8px 12px; background:rgba(255,255,255,.055); color:var(--text-secondary); font-weight:900; font-size:.78rem; }
        .server-state .dot { width:8px; height:8px; border-radius:50%; background:#8b93a6; }
        .server-state.online { color:#2ee58f; background:rgba(46,229,143,.1); }
        .server-state.online .dot { background:#2ee58f; box-shadow:0 0 16px rgba(46,229,143,.65); }
        .server-state.offline { color:#ff6b62; background:rgba(255,95,87,.1); }
        .server-state.offline .dot { background:#ff6b62; }
        .server-actions { position:relative; display:flex; gap:10px; margin-top:18px; }
        .mode-picker { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; }
        .mode-chip { cursor:pointer; user-select:none; text-align:center; border-radius:14px; padding:10px 6px; border:1px solid rgba(255,255,255,.08); color:var(--text-secondary); background:rgba(255,255,255,.045); font-weight:900; font-size:.76rem; }
        .mode-chip input { display:none; }
        .mode-chip:has(input:checked) { color:#0b0c0f; background:linear-gradient(135deg,#fffaf1,#f7d58a); }
        .toast-container { position:fixed; top:100px; right:24px; z-index:1060; }
    </style>
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php $adminActivePage = 'servers'; require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <div class="admin-hero">
        <div class="admin-hero__eyebrow"><?= e($isRu ? 'Игровые серверы' : 'Game servers') ?></div>
        <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
            <div>
                <h1><?= e($isRu ? 'Серверы и режимы' : 'Servers and modes') ?></h1>
                <p><?= e($isRu ? 'Здесь хранится только конфигурация сайта: IP, порт, RCON, режим и тэг. Скины и ранги читаются из отдельных баз.' : 'This page stores site-side configuration only: IP, port, RCON, mode and tag. Skins and ranks stay in their own databases.') ?></p>
            </div>
            <button type="button" class="admin-action-btn" data-bs-toggle="modal" data-bs-target="#serverModal">
                <i class="fas fa-plus me-2"></i><?= e($isRu ? 'Добавить сервер' : 'Add server') ?>
            </button>
        </div>
    </div>

    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"><?= e($isRu ? 'Сохранено' : 'Saved') ?></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <div class="servers-toolbar">
        <div class="admin-card__eyebrow mb-0"><?= e($isRu ? 'Список' : 'List') ?> · <?= count($servers) ?></div>
        <button type="button" class="admin-soft-btn" onclick="checkAllServers()"><i class="fas fa-signal me-2"></i><?= e($isRu ? 'Проверить статус' : 'Check status') ?></button>
    </div>

    <?php if (empty($servers)): ?>
        <div class="admin-card text-center py-5">
            <i class="fas fa-server fa-2x mb-3" style="color:#d9a649;"></i>
            <h4><?= e($isRu ? 'Серверов пока нет' : 'No servers yet') ?></h4>
            <p class="text-muted mb-0"><?= e($isRu ? 'Добавь первый сервер через кнопку сверху.' : 'Add the first server using the button above.') ?></p>
        </div>
    <?php else: ?>
        <div class="server-admin-grid" id="serverList">
            <?php foreach ($servers as $i => $server): ?>
                <?php $mode = strtoupper($server['mode'] ?? 'PUBLIC'); $tag = trim((string)($server['tag'] ?? '')); ?>
                <article class="server-admin-card" data-index="<?= $i ?>">
                    <div class="server-card-top">
                        <div>
                            <h3 class="server-title"><?= e($server['name']) ?></h3>
                            <div class="server-address"><i class="fas fa-network-wired me-1"></i><?= e($server['ip']) ?>:<?= e($server['port']) ?></div>
                        </div>
                        <div class="server-state" id="state-<?= $i ?>"><span class="dot"></span><span id="state-text-<?= $i ?>"><?= e($isRu ? 'Проверка' : 'Checking') ?></span></div>
                    </div>
                    <div class="server-badges">
                        <span class="server-badge mode"><?= e($mode) ?></span>
                        <?php if ($tag !== ''): ?><span class="server-badge tag"><?= e($tag) ?></span><?php endif; ?>
                        <?php if (!empty($server['rcon'])): ?><span class="server-badge">RCON</span><?php endif; ?>
                    </div>
                    <div class="server-live">
                        <div class="server-live-item"><span><?= e($isRu ? 'Игроки' : 'Players') ?></span><strong id="players-<?= $i ?>">0/0</strong></div>
                        <div class="server-live-item"><span><?= e($isRu ? 'Карта' : 'Map') ?></span><strong id="map-<?= $i ?>">-</strong></div>
                        <div class="server-live-item"><span><?= e($isRu ? 'Имя сервера' : 'Hostname') ?></span><strong id="host-<?= $i ?>">-</strong></div>
                    </div>
                    <div class="server-actions">
                        <button type="button" class="admin-soft-btn flex-fill" onclick="checkServerStatus(<?= $i ?>)"><i class="fas fa-rotate me-2"></i><?= e($isRu ? 'Обновить' : 'Refresh') ?></button>
                        <button type="button" class="admin-soft-btn" onclick="editServer(<?= $i ?>)"><i class="fas fa-pen"></i></button>
                        <button type="button" class="btn btn-outline-danger" onclick="removeServer(<?= $i ?>)"><i class="fas fa-trash"></i></button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="serverModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="admin-card__eyebrow"><?= e($isRu ? 'Новый сервер' : 'New server') ?></div>
                    <h5 class="modal-title"><?= e($isRu ? 'Подключение сервера' : 'Server connection') ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label"><?= e($isRu ? 'Название' : 'Name') ?></label>
                        <input type="hidden" id="serverIndex">
                        <input type="hidden" id="serverDbId">
                        <input type="text" class="form-control" id="serverName" placeholder="Awesome Public">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">IP:Port</label>
                        <input type="text" class="form-control" id="serverAddress" placeholder="127.0.0.1:27015">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">RCON</label>
                        <input type="password" class="form-control" id="serverRcon" placeholder="rcon_password">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= e($isRu ? 'Кастомный тэг' : 'Custom tag') ?></label>
                        <input type="number" class="form-control mb-3" id="serverVipSid" min="1" value="1" placeholder="VIP server ID">
                        <input type="number" class="form-control mb-3" id="serverPunishmentSid" min="1" value="1" placeholder="Privilege / punishment ID">
                        <input type="text" class="form-control" id="serverTag" maxlength="64" placeholder="24/7 Mirage, VIP, NEW">
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e($isRu ? 'Режим' : 'Mode') ?></label>
                        <div class="mode-picker">
                            <?php foreach ($modeOptions as $mode): ?>
                                <label class="mode-chip"><input type="radio" name="serverMode" value="<?= e($mode) ?>" <?= $mode === 'PUBLIC' ? 'checked' : '' ?>><?= e($mode) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="admin-soft-btn" data-bs-dismiss="modal"><?= e($isRu ? 'Закрыть' : 'Close') ?></button>
                <button type="button" class="admin-action-btn" onclick="submitServer()" id="addBtn"><i class="fas fa-plus me-2"></i><span id="serverSubmitText"><?= e($isRu ? 'Добавить' : 'Add') ?></span></button>
            </div>
        </div>
    </div>
</div>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
    const serversData = <?= $serversJson ?: '[]' ?>;
    const adminText = {
        saved: <?= json_encode($isRu ? 'Сохранено' : 'Saved') ?>,
        fillFields: <?= json_encode($isRu ? 'Заполни название и IP' : 'Fill name and IP') ?>,
        remove: <?= json_encode($isRu ? 'Удалить сервер?' : 'Remove server?') ?>,
        offline: <?= json_encode($isRu ? 'Оффлайн' : 'Offline') ?>,
        online: <?= json_encode($isRu ? 'Онлайн' : 'Online') ?>,
        error: <?= json_encode($isRu ? 'Ошибка' : 'Error') ?>,
        checking: <?= json_encode($isRu ? 'Проверка' : 'Checking') ?>,
        add: <?= json_encode($isRu ? 'Добавить' : 'Add') ?>,
        edit: <?= json_encode($isRu ? 'Сохранить' : 'Save') ?>
    };

    const serverModal = document.getElementById('serverModal');
    const serverModalInstance = serverModal ? new bootstrap.Modal(serverModal) : null;

    function showToast(message, success = true) {
        const toast = document.getElementById('saveToast');
        const msg = document.getElementById('toastMessage');
        toast.classList.toggle('text-bg-success', success);
        toast.classList.toggle('text-bg-danger', !success);
        msg.textContent = message;
        new bootstrap.Toast(toast).show();
    }

    function splitAddress(address) {
        const value = address.trim();
        if (!value.includes(':')) return { ip: value, port: 27015 };
        const parts = value.split(':');
        return { ip: parts[0], port: parseInt(parts[1], 10) || 27015 };
    }

    function resetServerForm() {
        document.getElementById('serverIndex').value = '';
        document.getElementById('serverDbId').value = '';
        document.getElementById('serverName').value = '';
        document.getElementById('serverAddress').value = '';
        document.getElementById('serverRcon').value = '';
        document.getElementById('serverVipSid').value = '1';
        document.getElementById('serverPunishmentSid').value = '1';
        document.getElementById('serverTag').value = '';
        const defaultMode = document.querySelector('input[name="serverMode"][value="PUBLIC"]');
        if (defaultMode) defaultMode.checked = true;
        document.getElementById('serverSubmitText').textContent = adminText.add;
    }

    function editServer(index) {
        const server = serversData[index];
        if (!server) return;
        document.getElementById('serverIndex').value = index;
        document.getElementById('serverDbId').value = server.id || '';
        document.getElementById('serverName').value = server.name || '';
        document.getElementById('serverAddress').value = (server.ip || '') + ':' + (server.port || 27015);
        document.getElementById('serverRcon').value = server.rcon || '';
        document.getElementById('serverVipSid').value = String(server.vip_sid || 1);
        document.getElementById('serverPunishmentSid').value = String(server.punishment_sid || 1);
        document.getElementById('serverTag').value = server.tag || '';
        const selectedMode = document.querySelector('input[name="serverMode"][value="' + (server.mode || 'PUBLIC') + '"]');
        if (selectedMode) selectedMode.checked = true;
        document.getElementById('serverSubmitText').textContent = adminText.edit;
        serverModalInstance?.show();
    }

    async function submitServer() {
        const name = document.getElementById('serverName').value.trim();
        const address = document.getElementById('serverAddress').value.trim();
        const rcon = document.getElementById('serverRcon').value.trim();
        const vipSid = Number(document.getElementById('serverVipSid').value || 1);
        const punishmentSid = Number(document.getElementById('serverPunishmentSid').value || 1);
        const tag = document.getElementById('serverTag').value.trim();
        const index = document.getElementById('serverIndex').value;
        const dbId = document.getElementById('serverDbId').value;
        const mode = document.querySelector('input[name="serverMode"]:checked')?.value || 'PUBLIC';
        if (!name || !address) return showToast(adminText.fillFields, false);
        const { ip, port } = splitAddress(address);
        const btn = document.getElementById('addBtn');
        const old = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>...';
        try {
            const response = await fetch(index !== '' ? '/api/admin/servers/update' : '/api/admin/servers/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ index, db_id: dbId, name, ip, port, rcon, vip_sid: vipSid, punishment_sid: punishmentSid, mode, tag })
            });
            const result = await response.json();
            if (!result.success) return showToast(result.message || adminText.error, false);
            showToast(adminText.saved, true);
            setTimeout(() => location.reload(), 550);
        } catch (e) {
            showToast(adminText.error, false);
        } finally {
            btn.disabled = false;
            btn.innerHTML = old;
        }
    }

    async function removeServer(index) {
        if (!confirm(adminText.remove)) return;
        const response = await fetch('/api/admin/servers/remove', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ index })
        });
        const result = await response.json();
        if (result.success) location.reload();
        else showToast(result.message || adminText.error, false);
    }

    function setState(index, state, text) {
        const shell = document.getElementById('state-' + index);
        const label = document.getElementById('state-text-' + index);
        if (!shell || !label) return;
        shell.classList.remove('online', 'offline');
        if (state) shell.classList.add(state);
        label.textContent = text;
    }

    async function checkServerStatus(index) {
        setState(index, '', adminText.checking);
        try {
            const response = await fetch('/api/server/status?index=' + index);
            const data = await response.json();
            document.getElementById('players-' + index).textContent = (data.players || 0) + '/' + (data.maxplayers || 0);
            document.getElementById('map-' + index).textContent = data.map || '-';
            document.getElementById('host-' + index).textContent = data.hostname || '-';
            setState(index, data.online ? 'online' : 'offline', data.online ? adminText.online : adminText.offline);
        } catch (e) {
            setState(index, 'offline', adminText.error);
        }
    }

    function checkAllServers() {
        document.querySelectorAll('.server-admin-card').forEach(card => checkServerStatus(card.dataset.index));
    }

    serverModal?.addEventListener('hidden.bs.modal', resetServerForm);
    document.addEventListener('DOMContentLoaded', () => {
        resetServerForm();
        checkAllServers();
    });
</script>
</body>
</html>
