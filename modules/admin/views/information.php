<?php
/**
 * Admin dashboard page with separated website and CS2 server analytics.
 */
$langCode = $currentLang ?? 'en';
$adminActivePage = 'information';

$tr = static function (array $map) use ($langCode): string {
    return (string)($map[$langCode] ?? $map['en']);
};

$playerStats = awesomePlayerStats($config);
$trafficStats = awesomeTrafficSummary();
$serverCount = 0;
$servers = [];

try {
    if (isset($sitePdo) && $sitePdo instanceof PDO) {
        $servers = getServers($sitePdo);
    } elseif (!empty($config['siteDB'])) {
        $sitePdo = getSiteDb($config);
        $servers = getServers($sitePdo);
    }
    if (empty($servers) && !empty($config['servers']) && is_array($config['servers'])) {
        $servers = $config['servers'];
    }
    $servers = array_values($servers);
    $serverCount = count($servers);
} catch (Throwable $e) {
    $servers = !empty($config['servers']) && is_array($config['servers']) ? array_values($config['servers']) : [];
    $serverCount = count($servers);
}

$memoryUsageBytes = (float)memory_get_usage(true);
$memoryPeakBytes = (float)memory_get_peak_usage(true);
$diskTotalBytes = (float)(@disk_total_space(ROOT_DIR) ?: 0);
$diskFreeBytes = (float)(@disk_free_space(ROOT_DIR) ?: 0);
$diskUsedBytes = max(0, $diskTotalBytes - $diskFreeBytes);
$diskUsedPercent = $diskTotalBytes > 0 ? round(($diskUsedBytes / $diskTotalBytes) * 100, 1) : 0;
$loadAverage = function_exists('sys_getloadavg') ? @sys_getloadavg() : [0, 0, 0];

$formatBytes = static function (float $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return number_format($bytes, $i === 0 ? 0 : 1) . ' ' . $units[$i];
};

$siteMetricCards = [
    [
        'icon' => 'fas fa-users',
        'label' => $tr(['ru' => 'Игроки всего', 'uk' => 'Усього гравців', 'pl' => 'Łącznie graczy', 'en' => 'Total users']),
        'value' => (string)(int)$playerStats['total'],
        'hint' => $tr(['ru' => 'По базе сайта и рангов', 'uk' => 'За базою сайту і рангів', 'pl' => 'Na podstawie strony i rang', 'en' => 'Site and ranks data']),
    ],
    [
        'icon' => 'fas fa-bolt',
        'label' => $tr(['ru' => 'Активные 24ч', 'uk' => 'Активні 24г', 'pl' => 'Aktywni 24h', 'en' => 'Active 24h']),
        'value' => (string)(int)$playerStats['active'],
        'hint' => $tr(['ru' => 'Последние 24 часа', 'uk' => 'Останні 24 години', 'pl' => 'Ostatnie 24 godziny', 'en' => 'Last 24 hours']),
    ],
    [
        'icon' => 'fas fa-eye',
        'label' => $tr(['ru' => 'Хиты за 24ч', 'uk' => 'Хіти за 24г', 'pl' => 'Wejścia 24h', 'en' => 'Hits 24h']),
        'value' => (string)(int)($trafficStats['totals']['24h'] ?? 0),
        'hint' => $tr(['ru' => 'Только сайт', 'uk' => 'Лише сайт', 'pl' => 'Tylko strona', 'en' => 'Website only']),
    ],
    [
        'icon' => 'fas fa-clock',
        'label' => $tr(['ru' => 'Пик за час', 'uk' => 'Пік за годину', 'pl' => 'Szczyt godzinowy', 'en' => 'Peak hour']),
        'value' => (string)(int)($trafficStats['totals']['peak_hour'] ?? 0),
        'hint' => $tr(['ru' => 'Лучший час по трафику', 'uk' => 'Найкраща година за трафіком', 'pl' => 'Najlepsza godzina ruchu', 'en' => 'Best traffic hour']),
    ],
];

$serverMetricCards = [
    [
        'icon' => 'fas fa-server',
        'label' => $tr(['ru' => 'Серверов в CS2', 'uk' => 'Серверів у CS2', 'pl' => 'Serwerów CS2', 'en' => 'CS2 servers']),
        'value' => (string)$serverCount,
        'hint' => $tr(['ru' => 'Добавлено в панели', 'uk' => 'Додано в панелі', 'pl' => 'Dodane w panelu', 'en' => 'Configured in panel']),
    ],
    [
        'icon' => 'fas fa-signal',
        'label' => $tr(['ru' => 'Серверов онлайн', 'uk' => 'Серверів онлайн', 'pl' => 'Serwerów online', 'en' => 'Servers online']),
        'value' => '0',
        'hint' => $tr(['ru' => 'Сколько CS2 серверов сейчас отвечают', 'uk' => 'Скільки CS2 серверів зараз відповідають', 'pl' => 'Ile serwerów CS2 teraz odpowiada', 'en' => 'How many CS2 servers are responding right now']),
        'id' => 'dash-summary-online',
    ],
    [
        'icon' => 'fas fa-people-group',
        'label' => $tr(['ru' => 'Игроков на серверах', 'uk' => 'Гравців на серверах', 'pl' => 'Graczy na serwerach', 'en' => 'Players on servers']),
        'value' => '0',
        'hint' => $tr(['ru' => 'Сумма по всем online CS2 серверам', 'uk' => 'Сума по всіх online CS2 серверах', 'pl' => 'Suma dla wszystkich serwerów CS2 online', 'en' => 'Total across all online CS2 servers']),
        'id' => 'dash-summary-players',
    ],
    [
        'icon' => 'fas fa-microchip',
        'label' => $tr(['ru' => 'Нагрузка хоста', 'uk' => 'Навантаження хоста', 'pl' => 'Obciazenie hosta', 'en' => 'Host load']),
        'value' => number_format((float)($loadAverage[0] ?? 0), 2),
        'hint' => $tr(['ru' => 'Нагрузка хоста за 1 минуту', 'uk' => 'Навантаження хоста за 1 хвилину', 'pl' => 'Obciążenie hosta z 1 minuty', 'en' => 'Host load for 1 minute']),
    ],
];

$hourlyLabels = array_values(array_map(static fn($label) => substr((string)$label, 11, 5), $trafficStats['hourly_labels'] ?? []));
$hourlyHits = array_values($trafficStats['hourly_hits'] ?? []);
$dailyLabels = array_values(array_map(static fn($label) => substr((string)$label, 5), $trafficStats['daily_labels'] ?? []));
$dailyHits = array_values($trafficStats['daily_hits'] ?? []);
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($tr(['ru' => 'Дашборд', 'uk' => 'Дашборд', 'pl' => 'Dashboard', 'en' => 'Dashboard'])) ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
</head>
<body class="admin-page admin-dashboard-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <section class="admin-dashboard-shell">
        <div class="admin-dashboard-topbar">
            <div>
                <div class="admin-hero__eyebrow"><?= e($tr(['ru' => 'Аналитика проекта', 'uk' => 'Аналітика проєкту', 'pl' => 'Analityka projektu', 'en' => 'Project analytics'])) ?></div>
                <h1>Dashboard</h1>
                <p><?= e($tr([
                    'ru' => 'Разделили статистику сайта и CS2 серверов, чтобы не смешивать веб-трафик с игровым онлайном.',
                    'uk' => 'Розділили статистику сайту та CS2 серверів, щоб не змішувати веб-трафік з ігровим онлайном.',
                    'pl' => 'Rozdzieliliśmy statystyki strony i serwerów CS2, aby nie mieszać ruchu WWW z online w grze.',
                    'en' => 'Website analytics and CS2 server stats are separated, so web traffic no longer mixes with in-game online.'
                ])) ?></p>
            </div>
            <a class="admin-soft-btn" href="/<?= e($currentLang) ?>/admin/payments"><i class="fas fa-credit-card me-2"></i><?= e($tr(['ru' => 'Платежи', 'uk' => 'Платежі', 'pl' => 'Płatności', 'en' => 'Payments'])) ?></a>
        </div>

        <section class="admin-dashboard-block">
            <div class="admin-dashboard-block__head">
                <div>
                    <h2><?= e($tr(['ru' => 'Сайт', 'uk' => 'Сайт', 'pl' => 'Strona', 'en' => 'Website'])) ?></h2>
                    <p><?= e($tr(['ru' => 'Пользователи, трафик и пики посещаемости.', 'uk' => 'Користувачі, трафік і піки відвідуваності.', 'pl' => 'Użytkownicy, ruch i szczyty odwiedzin.', 'en' => 'Users, traffic, and visit peaks.'])) ?></p>
                </div>
            </div>

            <div class="admin-dashboard-metrics">
                <?php foreach ($siteMetricCards as $card): ?>
                    <article class="admin-dashboard-metric">
                        <div class="admin-dashboard-metric__label"><i class="<?= e($card['icon']) ?>"></i><?= e($card['label']) ?></div>
                        <div class="admin-dashboard-metric__value"><?= e($card['value']) ?></div>
                        <div class="admin-dashboard-metric__hint"><?= e($card['hint']) ?></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="admin-dashboard-grid">
                <article class="admin-dashboard-chart-card">
                    <div class="admin-dashboard-card-head">
                        <div>
                            <h3><?= e($tr(['ru' => 'Трафик по часам', 'uk' => 'Трафік по годинах', 'pl' => 'Ruch godzinowy', 'en' => 'Traffic by hour'])) ?></h3>
                            <span><?= e($tr(['ru' => 'Переключение 1ч / 3ч / 6ч / 24ч', 'uk' => 'Перемикання 1г / 3г / 6г / 24г', 'pl' => 'Przełączanie 1h / 3h / 6h / 24h', 'en' => 'Switch 1h / 3h / 6h / 24h'])) ?></span>
                        </div>
                        <div class="admin-dashboard-tabs admin-range-tabs">
                            <button type="button" class="admin-dashboard-tab active" data-range="1">1h</button>
                            <button type="button" class="admin-dashboard-tab" data-range="3">3h</button>
                            <button type="button" class="admin-dashboard-tab" data-range="6">6h</button>
                            <button type="button" class="admin-dashboard-tab" data-range="24">24h</button>
                        </div>
                    </div>
                    <canvas id="hourlyTrafficChart" height="220"></canvas>
                </article>

                <article class="admin-dashboard-chart-card">
                    <div class="admin-dashboard-card-head">
                        <div>
                            <h3><?= e($tr(['ru' => 'Пик по дням', 'uk' => 'Пік по днях', 'pl' => 'Szczyty dzienne', 'en' => 'Daily peaks'])) ?></h3>
                            <span><?= e($tr(['ru' => 'Последние 14 дней по заходам', 'uk' => 'Останні 14 днів за відвідуваннями', 'pl' => 'Ostatnie 14 dni według odwiedzin', 'en' => 'Last 14 days by visits'])) ?></span>
                        </div>
                    </div>
                    <canvas id="dailyTrafficChart" height="220"></canvas>
                </article>
            </div>
        </section>

        <section class="admin-dashboard-block">
            <div class="admin-dashboard-block__head">
                <div>
                    <h2><?= e($tr(['ru' => 'CS2 серверы', 'uk' => 'CS2 сервери', 'pl' => 'Serwery CS2', 'en' => 'CS2 servers'])) ?></h2>
                    <p><?= e($tr(['ru' => 'Игровой онлайн, карты и состояние хоста отдельно от сайта.', 'uk' => 'Ігровий онлайн, карти та стан хоста окремо від сайту.', 'pl' => 'Online w grze, mapy i stan hosta oddzielnie od strony.', 'en' => 'In-game online, maps, and host health separated from website stats.'])) ?></p>
                </div>
            </div>

            <div class="admin-dashboard-metrics">
                <?php foreach ($serverMetricCards as $card): ?>
                    <article class="admin-dashboard-metric">
                        <div class="admin-dashboard-metric__label"><i class="<?= e($card['icon']) ?>"></i><?= e($card['label']) ?></div>
                        <div class="admin-dashboard-metric__value"<?= !empty($card['id']) ? ' id="' . e($card['id']) . '"' : '' ?>><?= e($card['value']) ?></div>
                        <div class="admin-dashboard-metric__hint"><?= e($card['hint']) ?></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="admin-dashboard-grid">
                <article class="admin-dashboard-chart-card admin-dashboard-server-card">
                    <div class="admin-dashboard-card-head">
                        <div>
                            <h3><?= e($tr(['ru' => 'Состояние хоста', 'uk' => 'Стан хоста', 'pl' => 'Stan hosta', 'en' => 'Host health'])) ?></h3>
                            <span><?= e($tr(['ru' => 'Память, диск и средняя нагрузка', 'uk' => "Пам'ять, диск і середнє навантаження", 'pl' => 'Pamięć, dysk i średnie obciążenie', 'en' => 'Memory, disk, and average load'])) ?></span>
                        </div>
                    </div>
                    <div class="admin-kv-list">
                        <div><span><?= e($tr(['ru' => 'Память PHP', 'uk' => "Пам'ять PHP", 'pl' => 'Pamięć PHP', 'en' => 'PHP memory'])) ?></span><strong><?= e($formatBytes($memoryUsageBytes)) ?></strong></div>
                        <div><span><?= e($tr(['ru' => 'Пик памяти', 'uk' => "Пік пам'яті", 'pl' => 'Szczyt pamięci', 'en' => 'Peak memory'])) ?></span><strong><?= e($formatBytes($memoryPeakBytes)) ?></strong></div>
                        <div><span><?= e($tr(['ru' => 'Диск занят', 'uk' => 'Диск зайнято', 'pl' => 'Dysk zajęty', 'en' => 'Disk used'])) ?></span><strong><?= e($formatBytes($diskUsedBytes)) ?> / <?= e($formatBytes($diskTotalBytes)) ?></strong></div>
                        <div><span><?= e($tr(['ru' => 'Диск %', 'uk' => 'Диск %', 'pl' => 'Dysk %', 'en' => 'Disk %'])) ?></span><strong><?= e((string)$diskUsedPercent) ?>%</strong></div>
                        <div><span>Load 1 / 5 / 15</span><strong><?= e(implode(' / ', array_map(static fn($v) => number_format((float)$v, 2), $loadAverage ?: [0, 0, 0]))) ?></strong></div>
                    </div>
                </article>

                <article class="admin-dashboard-chart-card admin-dashboard-server-card">
                    <div class="admin-dashboard-card-head">
                        <div>
                            <h3><?= e($tr(['ru' => 'Онлайн серверов', 'uk' => 'Онлайн серверів', 'pl' => 'Online serwerów', 'en' => 'Server online'])) ?></h3>
                            <span><?= e($tr(['ru' => 'Живой статус, карта и игроки по каждому серверу', 'uk' => 'Живий статус, карта та гравці по кожному серверу', 'pl' => 'Status na żywo, mapa i gracze dla każdego serwera', 'en' => 'Live status, map, and players for each server'])) ?></span>
                        </div>
                    </div>
                    <?php if (empty($servers)): ?>
                        <div class="admin-empty-state admin-empty-state--compact">
                            <i class="fas fa-server"></i>
                            <strong><?= e($tr(['ru' => 'Серверы не добавлены', 'uk' => 'Сервери не додані', 'pl' => 'Brak dodanych serwerów', 'en' => 'No servers added'])) ?></strong>
                            <span><?= e($tr(['ru' => 'Добавь их в разделе Servers.', 'uk' => 'Додайте їх у розділі Servers.', 'pl' => 'Dodaj je w sekcji Servers.', 'en' => 'Add them in the Servers section.'])) ?></span>
                        </div>
                    <?php else: ?>
                        <div class="admin-dashboard-server-grid">
                            <?php foreach ($servers as $i => $server): ?>
                                <article class="admin-dashboard-server" data-index="<?= (int)$i ?>">
                                    <div>
                                        <strong><?= e($server['name'] ?? ('Server #' . ($i + 1))) ?></strong>
                                        <span><?= e(($server['ip'] ?? '-') . ':' . ($server['port'] ?? '27015')) ?></span>
                                    </div>
                                    <div class="admin-dashboard-server__status" id="dash-server-state-<?= (int)$i ?>"><?= e($tr(['ru' => 'Проверка', 'uk' => 'Перевірка', 'pl' => 'Sprawdzanie', 'en' => 'Checking'])) ?></div>
                                    <div class="admin-dashboard-server__meta">
                                        <span><i class="fas fa-users"></i><b id="dash-server-players-<?= (int)$i ?>">0/0</b></span>
                                        <span><i class="fas fa-map"></i><b id="dash-server-map-<?= (int)$i ?>">-</b></span>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            </div>
        </section>
    </section>
</div>
<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
    const dashboardServerText = {
        online: <?= json_encode($tr(['ru' => 'Онлайн', 'uk' => 'Онлайн', 'pl' => 'Online', 'en' => 'Online'])) ?>,
        offline: <?= json_encode($tr(['ru' => 'Оффлайн', 'uk' => 'Офлайн', 'pl' => 'Offline', 'en' => 'Offline'])) ?>,
        error: <?= json_encode($tr(['ru' => 'Ошибка', 'uk' => 'Помилка', 'pl' => 'Błąd', 'en' => 'Error'])) ?>
    };

    const hourlyLabels = <?= jsonForHtml($hourlyLabels, JSON_UNESCAPED_UNICODE) ?>;
    const hourlyHits = <?= jsonForHtml($hourlyHits, JSON_UNESCAPED_UNICODE) ?>;
    const dailyLabels = <?= jsonForHtml($dailyLabels, JSON_UNESCAPED_UNICODE) ?>;
    const dailyHits = <?= jsonForHtml($dailyHits, JSON_UNESCAPED_UNICODE) ?>;

    function drawLineChart(canvasId, labels, values, sliceTo) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.getContext) return;
        const ctx = canvas.getContext('2d');
        const usedLabels = sliceTo ? labels.slice(-sliceTo) : labels.slice();
        const usedValues = sliceTo ? values.slice(-sliceTo) : values.slice();
        const width = canvas.width = canvas.clientWidth * window.devicePixelRatio;
        const height = canvas.height = 220 * window.devicePixelRatio;
        ctx.scale(window.devicePixelRatio, window.devicePixelRatio);
        ctx.clearRect(0, 0, canvas.clientWidth, 220);

        const max = Math.max(1, ...usedValues);
        const paddingX = 16;
        const paddingY = 18;
        const innerW = canvas.clientWidth - paddingX * 2;
        const innerH = 220 - paddingY * 2 - 20;

        ctx.strokeStyle = 'rgba(255,255,255,0.08)';
        ctx.lineWidth = 1;
        for (let i = 0; i < 4; i++) {
            const y = paddingY + (innerH / 3) * i;
            ctx.beginPath();
            ctx.moveTo(paddingX, y);
            ctx.lineTo(paddingX + innerW, y);
            ctx.stroke();
        }

        if (!usedValues.length) return;

        const points = usedValues.map((value, index) => {
            const x = paddingX + (usedValues.length === 1 ? innerW / 2 : (innerW / (usedValues.length - 1)) * index);
            const y = paddingY + innerH - (value / max) * innerH;
            return {x, y};
        });

        const gradient = ctx.createLinearGradient(0, paddingY, 0, paddingY + innerH);
        gradient.addColorStop(0, 'rgba(255, 196, 92, 0.34)');
        gradient.addColorStop(1, 'rgba(255, 196, 92, 0.02)');

        ctx.beginPath();
        ctx.moveTo(points[0].x, paddingY + innerH);
        points.forEach((point, index) => {
            if (index === 0) ctx.lineTo(point.x, point.y);
            else ctx.lineTo(point.x, point.y);
        });
        ctx.lineTo(points[points.length - 1].x, paddingY + innerH);
        ctx.closePath();
        ctx.fillStyle = gradient;
        ctx.fill();

        ctx.beginPath();
        points.forEach((point, index) => {
            if (index === 0) ctx.moveTo(point.x, point.y);
            else ctx.lineTo(point.x, point.y);
        });
        ctx.strokeStyle = '#ffc45c';
        ctx.lineWidth = 3;
        ctx.stroke();

        points.forEach(point => {
            ctx.beginPath();
            ctx.arc(point.x, point.y, 3.5, 0, Math.PI * 2);
            ctx.fillStyle = '#fff7dc';
            ctx.fill();
        });

        ctx.fillStyle = 'rgba(255,255,255,0.65)';
        ctx.font = '12px sans-serif';
        const step = Math.max(1, Math.ceil(usedLabels.length / 6));
        usedLabels.forEach((label, index) => {
            if (index % step !== 0 && index !== usedLabels.length - 1) return;
            const x = paddingX + (usedLabels.length === 1 ? innerW / 2 : (innerW / Math.max(1, usedLabels.length - 1)) * index);
            ctx.fillText(label, x - 10, 214);
        });
    }

    function renderHourlyChart(range) {
        drawLineChart('hourlyTrafficChart', hourlyLabels, hourlyHits, range);
    }

    function updateServerSummary() {
        const states = [...document.querySelectorAll('.admin-dashboard-server__status')];
        const players = [...document.querySelectorAll('[id^=\"dash-server-players-\"]')];
        const onlineCount = states.filter(item => item.classList.contains('is-online')).length;
        let playerCount = 0;
        players.forEach(item => {
            const raw = String(item.textContent || '').trim();
            const currentPlayers = Number((raw.split('/')[0] || '0').replace(/[^\d]/g, '')) || 0;
            playerCount += currentPlayers;
        });
        const onlineNode = document.getElementById('dash-summary-online');
        const playersNode = document.getElementById('dash-summary-players');
        if (onlineNode) onlineNode.textContent = String(onlineCount);
        if (playersNode) playersNode.textContent = String(playerCount);
    }

    async function updateDashboardServer(index) {
        const state = document.getElementById('dash-server-state-' + index);
        const players = document.getElementById('dash-server-players-' + index);
        const map = document.getElementById('dash-server-map-' + index);
        if (!state || !players || !map) return;
        try {
            const response = await fetch('/api/server/status?index=' + index);
            const data = await response.json();
            state.textContent = data.online ? dashboardServerText.online : dashboardServerText.offline;
            state.classList.toggle('is-online', !!data.online);
            state.classList.toggle('is-offline', !data.online);
            players.textContent = Number(data.players || 0) + '/' + Number(data.maxplayers || 0);
            map.textContent = data.map || '-';
        } catch (e) {
            state.textContent = dashboardServerText.error;
            state.classList.remove('is-online');
            state.classList.add('is-offline');
            players.textContent = '0/0';
            map.textContent = '-';
        }
        updateServerSummary();
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderHourlyChart(1);
        drawLineChart('dailyTrafficChart', dailyLabels, dailyHits);

        document.querySelectorAll('.admin-range-tabs .admin-dashboard-tab').forEach(button => {
            button.addEventListener('click', () => {
                document.querySelectorAll('.admin-range-tabs .admin-dashboard-tab').forEach(tab => tab.classList.remove('active'));
                button.classList.add('active');
                renderHourlyChart(Number(button.dataset.range || 1));
            });
        });

        document.querySelectorAll('.admin-dashboard-server').forEach(card => {
            const index = Number(card.dataset.index || 0);
            updateDashboardServer(index);
        });

        window.addEventListener('resize', () => {
            renderHourlyChart(Number(document.querySelector('.admin-range-tabs .admin-dashboard-tab.active')?.dataset.range || 1));
            drawLineChart('dailyTrafficChart', dailyLabels, dailyHits);
        });
    });
</script>
</body>
</html>
