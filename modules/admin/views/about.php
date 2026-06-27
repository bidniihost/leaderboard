<?php
/**
 * Admin about and system status page. 
 */
$isRu = ($currentLang ?? 'en') === 'ru';
$adminActivePage = 'about';

if (!function_exists('adminFormatBytes')) {
    function adminFormatBytes(float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return number_format($bytes, $i === 0 ? 0 : 1) . ' ' . $units[$i];
    }
}

$phpVersion = PHP_VERSION;
$phpSapi = php_sapi_name();
$memoryUsage = adminFormatBytes((float)memory_get_usage(true));
$memoryPeak = adminFormatBytes((float)memory_get_peak_usage(true));
$memoryLimit = (string)ini_get('memory_limit');
$diskTotal = @disk_total_space(ROOT_DIR);
$diskFree = @disk_free_space(ROOT_DIR);
$diskUsedPercent = ($diskTotal && $diskFree) ? round((($diskTotal - $diskFree) / $diskTotal) * 100) : 0;
$loadAverage = function_exists('sys_getloadavg') ? @sys_getloadavg() : false;
$serverSoftware = (string)($_SERVER['SERVER_SOFTWARE'] ?? 'PHP built-in / unknown');
$dbStatus = 'Not checked';
$dbStatusClass = 'warn';
$trackedUsers = 0;
$logCount = 0;
$criticalLogs = 0;

try {
    $testPdo = isset($pdo) && $pdo instanceof PDO ? $pdo : getDb($config);
    $testPdo->query('SELECT 1');
    $dbStatus = 'Connected';
    $dbStatusClass = 'ok';
} catch (Throwable $e) {
    $dbStatus = 'Connection error';
    $dbStatusClass = 'bad';
}

try {
    $trackedUsers = count(awesomeGetUsers());
    $logs = awesomeGetLogs(500);
    $logCount = count($logs);
    foreach ($logs as $log) {
        if (in_array($log['level'] ?? '', ['error', 'critical'], true)) {
            $criticalLogs++;
        }
    }
} catch (Throwable $e) {
    // Keep the page usable even if local stats are unavailable.
}

if ($isRu) {
    $dbStatus = $dbStatus === 'Connected' ? t('admin.connected') : ($dbStatus === 'Connection error' ? t('admin.connection_error') : t('admin.not_checked'));
}

$developerDiscordUrl = 'https://discord.com/users/1218298609850646580';

$supportLinks = [
    ['icon' => 'fab fa-github', 'label' => 'GitHub', 'url' => 'https://github.com/untakebtw/awesome-cs2-cms', 'desc' => 'Project repository'],
    ['icon' => 'fab fa-discord', 'label' => 'Discord', 'url' => $developerDiscordUrl, 'desc' => 'Developer profile'],
    ['icon' => 'fab fa-steam', 'label' => 'Author', 'url' => 'https://github.com/untakebtw', 'desc' => 'GitHub profile'],
    ['icon' => 'fas fa-paint-roller', 'label' => 'WeaponPaints', 'url' => 'https://github.com/Nereziel/cs2-WeaponPaints', 'desc' => t('admin.cs2_skins_plugin')],
];

$systemCards = [
    ['label' => 'PHP', 'value' => $phpVersion, 'hint' => strtoupper($phpSapi), 'state' => 'ok'],
    ['label' => $isRu ? 'Память' : 'Memory', 'value' => $memoryUsage, 'hint' => ($isRu ? 'Пик ' : 'Peak ') . $memoryPeak . ' / ' . $memoryLimit, 'state' => 'ok'],
    ['label' => $isRu ? 'Диск' : 'Disk', 'value' => $diskUsedPercent . '%', 'hint' => $diskFree ? adminFormatBytes((float)$diskFree) . ($isRu ? ' свободно' : ' free') : 'n/a', 'state' => $diskUsedPercent > 85 ? 'bad' : 'ok'],
    ['label' => $isRu ? 'Пользователи' : 'Users', 'value' => (string)$trackedUsers, 'hint' => $isRu ? 'Отслеживаются сайтом' : 'Tracked by site', 'state' => 'ok'],
    ['label' => $isRu ? 'Логи' : 'Logs', 'value' => (string)$logCount, 'hint' => $criticalLogs . ($isRu ? ' ошибок' : ' errors'), 'state' => $criticalLogs > 0 ? 'warn' : 'ok'],
];
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($isRu ? 'О системе' : 'About') ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
</head>
<body class="admin-page">
    <div class="container">
        <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

        <main class="admin-main">
            <section class="admin-page-head">
                <div>
                    <h1><?= e($isRu ? 'О системе' : 'About') ?></h1>
                    <p><?= e($isRu ? 'Информация о проекте, поддержке и состоянии сервера.' : 'Project, support and system health information.') ?></p>
                </div>
                <span class="admin-state-pill admin-state-pill--<?= e($dbStatusClass) ?>">
                    <i class="fas fa-circle"></i><?= e($dbStatus) ?>
                </span>
            </section>

            <section class="admin-about-grid">
                <article class="admin-about-card admin-about-card--wide">
                    <div class="admin-about-logo">
                        <img src="/images/awesome/awesome_logo.png" alt="Awesome">
                    </div>
                    <div>
                        <div class="admin-card__eyebrow"><?= e($isRu ? 'Проект' : 'Project') ?></div>
                        <h2><?= e($config['name'] ?? 'Awesome') ?></h2>
                        <p><?= e($isRu ? 'Компактная панель управления CS2 WeaponPaints сайтом: скины, серверы, пользователи, платежи, навигация и системные настройки в одном месте.' : 'A compact control panel for a CS2 WeaponPaints website: skins, servers, users, payments, navigation and system settings in one place.') ?></p>
                        <div class="admin-about-tags">
                            <span>PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?></span>
                            <span>CS2</span>
                            <span>WeaponPaints</span>
                            <span><?= e($currentLang) ?></span>
                        </div>
                    </div>
                </article>

                <article class="admin-about-card">
                    <div class="admin-card__eyebrow"><?= e($isRu ? 'Обо мне' : 'About me') ?></div>
                    <h3>untakebtw</h3>
                    <p><?= e($isRu ? 'Разработка, настройка и поддержка интерфейса. Здесь собраны ссылки, диагностика и состояние системы.' : 'Development, customization and interface support. Keep this page nearby for links, diagnostics and system status.') ?></p>
                </article>
            </section>

            <section class="admin-system-grid">
                <?php foreach ($systemCards as $card): ?>
                    <article class="admin-system-card admin-system-card--<?= e($card['state']) ?>">
                        <span><?= e($card['label']) ?></span>
                        <strong><?= e($card['value']) ?></strong>
                        <small><?= e($card['hint']) ?></small>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="admin-content-grid">
                <article class="admin-panel">
                    <div class="admin-panel__head">
                        <div>
                            <div class="admin-card__eyebrow"><?= e($isRu ? 'Ресурсы' : 'Resources') ?></div>
                            <h3><?= e($isRu ? 'Ссылки и поддержка' : 'Links and support') ?></h3>
                        </div>
                    </div>
                    <div class="admin-link-list">
                        <?php foreach ($supportLinks as $link): ?>
                            <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener" class="admin-resource-link">
                                <i class="<?= e($link['icon']) ?>"></i>
                                <span>
                                    <strong><?= e($link['label']) ?></strong>
                                    <small><?= e($link['desc']) ?></small>
                                </span>
                                <i class="fas fa-arrow-up-right-from-square"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div class="admin-inline-links">
                        <a class="admin-inline-link" href="<?= e($developerDiscordUrl) ?>" target="_blank" rel="noopener"><i class="fab fa-discord"></i><span>Discord developer profile</span></a>
                    </div>
                    <p class="mt-3 mb-0 text-secondary"><?= e($isRu ? 'Человек по имени @6u6f за небольшую плату помогает связать базы данных, установить плагины, подключить модули и настроить всё под ваш сервер. Также занимается настройкой серверов.' : 'A specialist named @6u6f can help for a small fee with database wiring, plugin installation, module setup, and broader server configuration.') ?></p>
                </article>

                <article class="admin-panel">
                    <div class="admin-panel__head">
                        <div>
                            <div class="admin-card__eyebrow"><?= e($isRu ? 'Система' : 'System') ?></div>
                            <h3><?= e($isRu ? 'Текущее окружение' : 'Current environment') ?></h3>
                        </div>
                    </div>
                    <div class="admin-kv-list">
                        <div><span><?= e($isRu ? 'Сервер' : 'Server') ?></span><strong><?= e($serverSoftware) ?></strong></div>
                        <div><span><?= e($isRu ? 'Корень' : 'Root') ?></span><strong><?= e(ROOT_DIR) ?></strong></div>
                        <div><span><?= e($isRu ? 'Нагрузка' : 'Load') ?></span><strong><?= $loadAverage ? e(implode(' / ', array_map(static fn($v) => number_format((float)$v, 2), $loadAverage))) : 'n/a' ?></strong></div>
                        <div><span><?= e($isRu ? 'Время сервера' : 'Server time') ?></span><strong><?= e(date('Y-m-d H:i:s')) ?></strong></div>
                    </div>
                </article>
            </section>
        </main>
    </div>
    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
