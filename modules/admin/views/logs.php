<?php
$isRu = ($currentLang ?? 'en') === 'ru';
$adminActivePage = 'logs';
$logs = array_values(array_filter(awesomeGetLogs(260), static function (array $log): bool {
    $message = (string)($log['message'] ?? '');
    return stripos($message, 'Cannot modify header information') === false;
}));
$errorCount = count(array_filter($logs, static fn($l) => in_array($l['level'] ?? '', ['error', 'critical'], true)));
$warningCount = count(array_filter($logs, static fn($l) => ($l['level'] ?? '') === 'warning'));
$channelCounts = ['all' => count($logs), 'auth' => 0, 'admin' => 0, 'payments' => 0, 'errors' => 0, 'system' => 0];
foreach ($logs as $log) {
    $channel = strtolower((string)($log['channel'] ?? 'system'));
    if (!isset($channelCounts[$channel])) {
        $channel = 'system';
    }
    $channelCounts[$channel]++;
}
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($isRu ? 'Логи' : 'Logs') ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
        <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

        <section class="admin-hero admin-compact-hero admin-logs-hero">
            <div class="admin-hero__eyebrow"><?= e($isRu ? 'Диагностика' : 'Diagnostics') ?></div>
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                <div>
                    <h1><?= e($isRu ? 'Логи сайта' : 'Site logs') ?></h1>
                    <p><?= e($isRu ? 'Разделы по авторизациям, админке, платежам, ошибкам и системным событиям.' : 'Separated by auth, admin, payments, errors and system events.') ?></p>
                </div>
                <div class="admin-log-actions">
                    <button class="admin-soft-btn" type="button" onclick="copyLogs()"><i class="fas fa-copy me-2"></i><?= e($isRu ? 'Скопировать' : 'Copy') ?></button>
                    <button class="admin-action-btn admin-action-btn--danger" type="button" onclick="clearLogs()"><i class="fas fa-trash me-2"></i><?= e($isRu ? 'Очистить' : 'Clear') ?></button>
                </div>
            </div>
        </section>

        <div class="admin-user-metrics">
            <article><span><?= e($isRu ? 'Всего записей' : 'Entries') ?></span><strong><?= count($logs) ?></strong></article>
            <article><span><?= e($isRu ? 'Ошибки' : 'Errors') ?></span><strong><?= $errorCount ?></strong></article>
            <article><span><?= e($isRu ? 'Предупреждения' : 'Warnings') ?></span><strong><?= $warningCount ?></strong></article>
        </div>

        <div class="admin-dashboard-tabs admin-log-tabs">
            <button type="button" class="admin-dashboard-tab active" data-channel="all"><?= e($isRu ? 'Все' : 'All') ?> <strong><?= $channelCounts['all'] ?></strong></button>
            <button type="button" class="admin-dashboard-tab" data-channel="auth"><?= e($isRu ? 'Авторизации' : 'Auth') ?> <strong><?= $channelCounts['auth'] ?></strong></button>
            <button type="button" class="admin-dashboard-tab" data-channel="admin"><?= e($isRu ? 'Админка' : 'Admin') ?> <strong><?= $channelCounts['admin'] ?></strong></button>
            <button type="button" class="admin-dashboard-tab" data-channel="payments"><?= e($isRu ? 'Платежи' : 'Payments') ?> <strong><?= $channelCounts['payments'] ?></strong></button>
            <button type="button" class="admin-dashboard-tab" data-channel="errors"><?= e($isRu ? 'Ошибки' : 'Errors') ?> <strong><?= $channelCounts['errors'] ?></strong></button>
            <button type="button" class="admin-dashboard-tab" data-channel="system"><?= e($isRu ? 'Система' : 'System') ?> <strong><?= $channelCounts['system'] ?></strong></button>
        </div>

        <section class="admin-card admin-logs-card">
            <div class="admin-table-toolbar">
                <div>
                    <div class="admin-card__eyebrow"><?= e($isRu ? 'Журнал' : 'Journal') ?></div>
                    <h5><?= e($isRu ? 'Последние события' : 'Recent events') ?></h5>
                </div>
                <select class="form-select admin-log-filter" id="logFilter">
                    <option value="all"><?= e($isRu ? 'Все уровни' : 'All levels') ?></option>
                    <option value="critical">Critical</option>
                    <option value="error">Error</option>
                    <option value="warning">Warning</option>
                    <option value="info">Info</option>
                </select>
            </div>

            <?php if (empty($logs)): ?>
                <div class="admin-empty-state">
                    <i class="fas fa-circle-check"></i>
                    <strong><?= e($isRu ? 'Логи чистые' : 'Logs are clean') ?></strong>
                    <span><?= e($isRu ? 'Новых ошибок пока нет.' : 'No new errors yet.') ?></span>
                </div>
            <?php else: ?>
                <div class="admin-log-list" id="logList">
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $level = strtolower((string)($log['level'] ?? 'info'));
                        $channel = strtolower((string)($log['channel'] ?? 'system'));
                        if (!isset($channelCounts[$channel])) {
                            $channel = 'system';
                        }
                        ?>
                        <article class="admin-log-row" data-level="<?= e($level) ?>" data-channel="<?= e($channel) ?>">
                            <div class="admin-log-level <?= e($level) ?>"><?= e($level) ?></div>
                            <div class="admin-log-body">
                                <strong><?= e($log['message'] ?? '') ?></strong>
                                <span><?= e(trim(($log['time'] ?? '') . '  ' . strtoupper($channel))) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        const clearText = <?= json_encode($isRu ? 'Точно очистить логи?' : 'Clear logs?') ?>;
        const logLines = <?= jsonForHtml($logs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

        document.getElementById('logFilter')?.addEventListener('change', applyLogFilters);
        document.querySelectorAll('.admin-log-tabs [data-channel]').forEach(button => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.admin-log-tabs [data-channel]').forEach(item => item.classList.remove('active'));
                button.classList.add('active');
                applyLogFilters();
            });
        });

        function applyLogFilters() {
            const level = document.getElementById('logFilter')?.value || 'all';
            const channel = document.querySelector('.admin-log-tabs [data-channel].active')?.dataset.channel || 'all';
            document.querySelectorAll('.admin-log-row').forEach(row => {
                const levelMatch = level === 'all' || row.dataset.level === level;
                const channelMatch = channel === 'all' || row.dataset.channel === channel;
                row.style.display = levelMatch && channelMatch ? '' : 'none';
            });
        }

        async function copyLogs() {
            const text = logLines.map(log => {
                const channel = String(log.channel || 'system').toUpperCase();
                return `[${log.time || ''}] ${channel} ${String(log.level || '').toUpperCase()} :: ${log.message || ''}`;
            }).join('\n');
            const btn = document.querySelector('.admin-log-actions .admin-soft-btn');
            const original = btn ? btn.innerHTML : '';
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const area = document.createElement('textarea');
                    area.value = text;
                    area.setAttribute('readonly', 'readonly');
                    area.style.position = 'fixed';
                    area.style.left = '-9999px';
                    document.body.appendChild(area);
                    area.select();
                    document.execCommand('copy');
                    area.remove();
                }
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-check me-2"></i>' + <?= json_encode($isRu ? 'Скопировано' : 'Copied') ?>;
                    setTimeout(() => { btn.innerHTML = original; }, 1600);
                }
            } catch (e) {
                alert(<?= json_encode($isRu ? 'Не удалось скопировать логи.' : 'Copy failed.') ?>);
            }
        }

        async function clearLogs() {
            if (!confirm(clearText)) return;
            const response = await fetch('/api/admin/logs/clear', {method: 'POST'});
            const result = await response.json();
            if (result.success) location.reload();
            else alert(result.message || 'Error');
        }
    </script>
</body>
</html>
