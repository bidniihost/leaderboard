<?php
$adminActivePage = 'report';
require_once ROOT_DIR . '/modules/report/runtime.php';

$reportSettings = awesomeReportDefaultConfig($config);
$siteBaseUrl = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . safeRequestAuthority('127.0.0.1');
$reasonsText = implode("\n", $reportSettings['reasons']);
$adminsText = implode("\n", $reportSettings['admins']);
$isRu = ($currentLang ?? 'en') === 'ru';

$copy = [
    'title' => $isRu ? 'Репорты' : 'Reports',
    'subtitle' => $isRu ? 'Причины, доступы админов и связка с CS2 плагином.' : 'Reasons, admin access and CS2 plugin bridge.',
    'open' => $isRu ? 'Открыть репорты' : 'Open reports',
    'save' => $isRu ? 'Сохранить' : 'Save',
    'saved' => $isRu ? 'Настройки репортов сохранены' : 'Report settings saved',
    'error' => $isRu ? 'Не удалось сохранить настройки' : 'Failed to save report settings',
    'behavior' => $isRu ? 'Поведение модуля' : 'Module behavior',
    'enabled' => $isRu ? 'Модуль включён' : 'Module enabled',
    'custom' => $isRu ? 'Разрешить свою причину в !report' : 'Allow custom reason in !report',
    'cooldown' => $isRu ? 'Кулдаун репорта, сек.' : 'Report cooldown, sec.',
    'context' => $isRu ? 'Сколько минут чата показывать рядом с репортом' : 'Chat context window, minutes',
    'api' => $isRu ? 'API для CS2' : 'CS2 API',
    'secret' => $isRu ? 'Секрет API' : 'API secret',
    'secret_help' => $isRu ? 'Этот ключ должен стоять в reports.ini. Без него сервер не сможет отправлять репорты и чат.' : 'Put this key into reports.ini. Without it the server cannot submit reports and chat.',
    'reasons' => $isRu ? 'Готовые причины' : 'Preset reasons',
    'reasons_help' => $isRu ? 'Одна причина на строку. Плагин подтягивает список через сайт.' : 'One reason per line. The plugin pulls this list from the website.',
    'admins' => $isRu ? 'SteamID админов репортов' : 'Report admin SteamIDs',
    'admins_help' => $isRu ? 'Один SteamID64 на строку. Эти люди смогут читать, отвечать и закрывать тикеты.' : 'One SteamID64 per line. These users can read, reply and close tickets.',
    'config' => $isRu ? 'Фрагмент reports.ini' : 'reports.ini snippet',
    'copy' => $isRu ? 'Скопировать' : 'Copy',
    'copied' => $isRu ? 'Скопировано' : 'Copied',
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
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-report-admin-20260606a">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .report-admin-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 420px;
            gap: 24px;
            align-items: start;
        }

        .report-admin-stack {
            display: grid;
            gap: 18px;
        }

        .report-admin-code {
            min-height: 220px;
            padding: 18px;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(0,0,0,.28);
            color: rgba(255,255,255,.86);
            white-space: pre-wrap;
            word-break: break-word;
            font: 600 12px/1.6 ui-monospace, SFMono-Regular, Consolas, monospace;
        }

        .report-admin-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        @media (max-width: 1100px) {
            .report-admin-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <section class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow"><?= e($copy['title']) ?></div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div>
                <h1><?= e($copy['title']) ?></h1>
                <p><?= e($copy['subtitle']) ?></p>
            </div>
            <div class="report-admin-actions">
                <a class="admin-soft-btn" href="/<?= e($currentLang) ?>/report" target="_blank">
                    <i class="fas fa-flag me-2"></i><?= e($copy['open']) ?>
                </a>
                <button type="button" class="admin-action-btn" onclick="saveReportSettings()" id="reportSaveBtn">
                    <i class="fas fa-save me-2"></i><?= e($copy['save']) ?>
                </button>
            </div>
        </div>
    </section>

    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"><?= e($copy['saved']) ?></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <div class="report-admin-layout">
        <div class="report-admin-stack">
            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-sliders-h me-2"></i><?= e($copy['behavior']) ?></h5>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" id="reportEnabled" <?= $reportSettings['enabled'] ? 'checked' : '' ?>>
                            <span class="form-check-label"><?= e($copy['enabled']) ?></span>
                        </label>
                    </div>
                    <div class="col-12">
                        <label class="form-check d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" id="allowCustomReason" <?= $reportSettings['allow_custom_reason'] ? 'checked' : '' ?>>
                            <span class="form-check-label"><?= e($copy['custom']) ?></span>
                        </label>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= e($copy['cooldown']) ?></label>
                        <input class="form-control" type="number" min="0" id="reportCooldown" value="<?= e((string)$reportSettings['cooldown_seconds']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= e($copy['context']) ?></label>
                        <input class="form-control" type="number" min="1" max="180" id="chatContext" value="<?= e((string)$reportSettings['chat_context_minutes']) ?>">
                    </div>
                </div>
            </div>

            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-list-check me-2"></i><?= e($copy['reasons']) ?></h5>
                <textarea class="form-control" rows="8" id="reportReasons"><?= e($reasonsText) ?></textarea>
                <div class="form-text mt-2"><?= e($copy['reasons_help']) ?></div>
            </div>

            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-user-shield me-2"></i><?= e($copy['admins']) ?></h5>
                <textarea class="form-control" rows="6" id="reportAdmins" placeholder="7656119..."><?= e($adminsText) ?></textarea>
                <div class="form-text mt-2"><?= e($copy['admins_help']) ?></div>
            </div>
        </div>

        <aside class="report-admin-stack">
            <div class="admin-card">
                <h5 class="admin-card-header"><i class="fas fa-key me-2"></i><?= e($copy['api']) ?></h5>
                <label class="form-label"><?= e($copy['secret']) ?></label>
                <div class="input-group mb-2">
                    <input class="form-control" id="reportApiSecret" value="<?= e($reportSettings['api_secret']) ?>">
                    <button class="btn btn-outline-light" type="button" onclick="generateReportSecret()"><i class="fas fa-shuffle"></i></button>
                </div>
                <div class="form-text"><?= e($copy['secret_help']) ?></div>
            </div>

            <div class="admin-card">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h5 class="admin-card-header m-0"><i class="fas fa-file-code me-2"></i><?= e($copy['config']) ?></h5>
                    <button type="button" class="admin-soft-btn py-2" onclick="copyReportConfig()"><?= e($copy['copy']) ?></button>
                </div>
                <pre class="report-admin-code" id="reportConfigSnippet"></pre>
            </div>
        </aside>
    </div>
</div>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
const reportText = <?= jsonForHtml($copy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const siteBaseUrl = <?= jsonForHtml($siteBaseUrl, JSON_UNESCAPED_SLASHES) ?>;
const serverId = <?= jsonForHtml((string)($config['servers'][0]['name'] ?? 'server1'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
const serverAddress = <?= jsonForHtml(trim((string)(($config['servers'][0]['ip'] ?? '') . (!empty($config['servers'][0]['port']) ? ':' . (int)$config['servers'][0]['port'] : ''))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function reportLines(id) {
    return document.getElementById(id).value
        .split(/\r?\n/)
        .map((item) => item.trim())
        .filter(Boolean);
}

function buildReportConfig() {
    const apiUrl = siteBaseUrl.replace(/\/$/, '');
    const secret = document.getElementById('reportApiSecret').value.trim();
    const cooldown = Math.max(0, Number(document.getElementById('reportCooldown').value || 0));
    const custom = document.getElementById('allowCustomReason').checked ? '1' : '0';
    return `"Config"\n{\n    "api_url"              "${apiUrl}"\n    "api_secret"           "${secret}"\n    "server_id"            "${serverId}"\n    "server_address"       "${serverAddress}"\n    "server_map"           ""\n    "cooldown"             "${cooldown}"\n    "enableCustomReason"   "${custom}"\n    "debug_mode"           "0"\n\n    "admin"\n    {\n        "immunity_flag"    "@admin/ban"\n    }\n}`;
}

function refreshReportConfig() {
    document.getElementById('reportConfigSnippet').textContent = buildReportConfig();
}

function showReportToast(success, message) {
    const toast = document.getElementById('saveToast');
    toast.classList.toggle('text-bg-success', success);
    toast.classList.toggle('text-bg-danger', !success);
    toast.querySelector('.toast-body > i').className = success ? 'fas fa-check me-2' : 'fas fa-exclamation-triangle me-2';
    toast.querySelector('#toastMessage').textContent = message;
    bootstrap.Toast.getOrCreateInstance(toast).show();
}

async function readReportJson(response) {
    const text = await response.text();
    try {
        return text ? JSON.parse(text) : {};
    } catch (error) {
        throw new Error(text.slice(0, 220) || error.message);
    }
}

async function saveReportSettings() {
    const btn = document.getElementById('reportSaveBtn');
    const oldHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>' + reportText.save;

    const payload = {
        enabled: document.getElementById('reportEnabled').checked,
        api_secret: document.getElementById('reportApiSecret').value.trim(),
        cooldown_seconds: Number(document.getElementById('reportCooldown').value || 0),
        allow_custom_reason: document.getElementById('allowCustomReason').checked,
        chat_context_minutes: Number(document.getElementById('chatContext').value || 60),
        reasons: reportLines('reportReasons'),
        admins: reportLines('reportAdmins')
    };

    try {
        const response = await fetch('/api/admin/report/save', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(payload)
        });
        const result = await readReportJson(response);
        if (!response.ok || !result.success) {
            throw new Error(result.error || result.message || reportText.error);
        }
        refreshReportConfig();
        showReportToast(true, reportText.saved);
    } catch (error) {
        showReportToast(false, error.message || reportText.error);
    } finally {
        btn.disabled = false;
        btn.innerHTML = oldHtml;
    }
}

function generateReportSecret() {
    const bytes = new Uint8Array(24);
    crypto.getRandomValues(bytes);
    document.getElementById('reportApiSecret').value = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    refreshReportConfig();
}

async function copyReportConfig() {
    refreshReportConfig();
    await navigator.clipboard.writeText(document.getElementById('reportConfigSnippet').textContent);
    showReportToast(true, reportText.copied);
}

['reportApiSecret', 'reportCooldown', 'allowCustomReason'].forEach((id) => {
    document.getElementById(id)?.addEventListener('input', refreshReportConfig);
    document.getElementById(id)?.addEventListener('change', refreshReportConfig);
});
refreshReportConfig();
</script>
</body>
</html>
