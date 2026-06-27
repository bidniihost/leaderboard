<?php
/**
 * Home page view
 * PHP 8.1+
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <?php
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = safeRequestAuthority('localhost');
    $requestPath = $_SERVER['REQUEST_URI'] ?? ('/' . $currentLang . '/');
    $canonicalUrl = $scheme . '://' . $host . strtok($requestPath, '?');
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- AnyPay verification: replace content with your own code from the AnyPay project settings. -->
    <meta name="anypay-verification" content="78ce8cb937a99f4c8e12d32dfb82">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($config['pageTitle'] ?? $config['name']) ?></title>
    <meta name="description" content="<?= e($config['metaDescription'] ?? '') ?>">
    <meta name="robots" content="index,follow,max-image-preview:large">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($config['name'] ?? 'Awesome') ?>">
    <meta property="og:title" content="<?= e($config['pageTitle'] ?? $config['name']) ?>">
    <meta property="og:description" content="<?= e($config['metaDescription'] ?? '') ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($scheme . '://' . $host) ?>/images/awesome/awesome_logo.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#000000">
    <link rel="manifest" href="/site.webmanifest">
    <?php foreach (($supportedLangs ?? []) as $alternateLang): ?>
        <link rel="alternate" hreflang="<?= e($alternateLang) ?>" href="<?= e($scheme . '://' . $host . '/' . $alternateLang . '/') ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($scheme . '://' . $host . '/' . ($config['lang'] ?? 'en') . '/') ?>">
    <script type="application/ld+json"><?= jsonForHtml([
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => (string)($config['name'] ?? 'Awesome'),
        'url' => rtrim((string)($config['base_url'] ?? ($scheme . '://' . $host)), '/') . '/',
        'inLanguage' => array_values($supportedLangs ?? [$currentLang]),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260606c">
    <link rel="stylesheet" href="/css/styles/navbar.css?v=awesome-shell-20260617b">
    <link rel="stylesheet" href="/css/styles/footer.css?v=awesome-legal-20260617b">
    <link rel="stylesheet" href="/modules/home/assets/css/home.css?v=awesome-home-20260606a">
</head>
<body class="bg-color d-flex flex-column min-vh-100" style="padding-bottom: 0;">
    <div class="flex-grow-1">
    <?php require ROOT_DIR . '/views/partials/navbar.php'; ?>
<div class="container mt-5 mb-5">
    <div class="hero-banner">
        <div class="hero-content">
            <span class="hero-badge">BIDNIIH NETWORK</span>
            <h1>Counter-Strike 2 Community</h1>
            <p>Low ping, stable servers and active admins.</p>
            <div class="hero-buttons">
                <a href="#serversGrid" class="btn btn-danger">Play Now</a>
            </div>
        </div>
    </div>
</div>

    <?php
    $templateBlocks = $config['template']['blocks'] ?? [
        ['id' => 'servers', 'order' => 0, 'visible' => true],
        ['id' => 'stats', 'order' => 1, 'visible' => true],
        ['id' => 'info', 'order' => 2, 'visible' => true],
    ];
    usort($templateBlocks, function($a, $b) { return ($a['order'] ?? 0) - ($b['order'] ?? 0); });
    
    $servers = $config['servers'] ?? [];
    $lrConfig = $config['levelranks'] ?? [];
    $infoBlocks = $config['information']['blocks'] ?? [];
    
    foreach ($templateBlocks as $tBlock):
        if (empty($tBlock['visible'])) continue;
        $blockId = $tBlock['id'] ?? '';
    ?>

    <?php if ($blockId === 'servers' && !empty($servers)): ?>
    <div class="home-section servers-section">
        <div class="container">
            <div class="section-header">
                <h3><i class="fas fa-server me-3"></i><?= e(t('home.ourServers')) ?></h3>
                <div class="header-line"></div>
            </div>
            <div class="bento-grid" id="serversGrid">
                <?php foreach ($servers as $i => $srv): ?>
                <div class="server-card" id="server-card-<?= $i ?>" data-ip="<?= e($srv['ip']) ?>" data-port="<?= e($srv['port']) ?>">
                    <div class="server-card-map" id="server-map-<?= $i ?>">
                        <div class="map-overlay"></div>
                        <div class="server-status-pill"><span id="server-status-pill-<?= $i ?>">Online</span></div>
                        <div class="server-mode-pill"><?= e($srv['tag'] ?: ($srv['mode'] ?? 'PUBLIC')) ?></div>
                    </div>
                    <div class="server-card-body">
                        <div class="server-icon-wrap">
                            <i class="fas fa-server"></i>
                        </div>
                        <div class="server-card-info">
                            <div class="server-name-big"><?= e($srv['name']) ?></div>
                            <div class="server-ip-sub"><?= e($srv['ip']) ?>:<?= e($srv['port']) ?></div>
                        </div>
                        <button class="server-connect-btn" onclick='showConnect(<?= (int)$i ?>, <?= jsonForHtml((string)$srv['ip']) ?>, <?= (int)$srv['port'] ?>, <?= jsonForHtml((string)$srv['name']) ?>)' style="width: 44px; height: 44px; border-radius: 12px; border: none; background: var(--accent-primary); color: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 5px 15px var(--accent-glow); transition: var(--transition-spring);">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    <div class="px-4 pb-4">
                        <div class="server-stats-row">
                            <div class="stat-mini">
                                <span class="stat-mini-val" id="server-players-<?= $i ?>">0/0</span>
                                <span class="stat-mini-label"><?= e(t('home.players')) ?></span>
                            </div>
                            <div class="stat-mini">
                                <span class="stat-mini-val" id="server-map-name-<?= $i ?>">Unknown</span>
                                <span class="stat-mini-label">Map</span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($blockId === 'stats' && !empty($lrConfig['enabled'])): ?>
    <div class="home-section stats-section">
        <div class="container">
            <div class="section-header">
                <h3><i class="fas fa-trophy me-3"></i><?= e(t('home.playerStats')) ?></h3>
                <div class="header-line"></div>
            </div>
            <div class="stats-grid" id="statsGrid">
                <div class="stat-widget">
                    <div class="stat-widget-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-widget-val" id="statTotal">-</div>
                    <div class="stat-widget-label"><?= e(t('home.totalPlayers')) ?></div>
                </div>
                <div class="stat-widget">
                    <div class="stat-widget-icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-widget-val" id="statMonth">-</div>
                    <div class="stat-widget-label"><?= e(t('home.thisMonth')) ?></div>
                </div>
                <div class="stat-widget">
                    <div class="stat-widget-icon"><i class="fas fa-calendar-week"></i></div>
                    <div class="stat-widget-val" id="statWeek">-</div>
                    <div class="stat-widget-label"><?= e(t('home.thisWeek')) ?></div>
                </div>
                <div class="stat-widget">
                    <div class="stat-widget-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-widget-val" id="statToday">-</div>
                    <div class="stat-widget-label"><?= e(t('home.today')) ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($blockId === 'info' && !empty($infoBlocks)): ?>
    <div class="home-section info-section">
        <div class="container">
            <div class="admin-card home-info-card">
                <?php foreach ($infoBlocks as $infoBlock): ?>
                    <?php
                    $type = (string)($infoBlock['type'] ?? 'text');
                    $content = (string)($infoBlock['content'] ?? '');
                    $url = (string)($infoBlock['url'] ?? '');
                    $style = (string)($infoBlock['style'] ?? 'primary');
                    $level = in_array((string)($infoBlock['level'] ?? 'h2'), ['h1', 'h2', 'h3'], true)
                        ? (string)($infoBlock['level'] ?? 'h2')
                        : 'h2';
                    ?>
                    <?php if ($type === 'heading' && $content !== ''): ?>
                        <<?= $level ?> class="home-info-heading"><?= e($content) ?></<?= $level ?>>
                    <?php elseif ($type === 'text' && $content !== ''): ?>
                        <p class="home-info-text"><?= nl2br(e($content)) ?></p>
                    <?php elseif ($type === 'button' && $content !== '' && $url !== ''): ?>
                        <a class="btn btn-<?= e($style) ?> home-info-button" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($content) ?></a>
                    <?php elseif ($type === 'link' && $content !== '' && $url !== ''): ?>
                        <a class="home-info-link" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($content) ?></a>
                    <?php elseif ($type === 'divider'): ?>
                        <hr class="home-info-divider">
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>

    <div class="connect-popup" id="connectPopup" onclick="if(event.target===this)hideConnect()">
        <div class="connect-sheet">
            <h4 id="popupServerName"></h4>
            <div class="server-tag">CS2 Community Server</div>
            <div class="ip-box" id="popupServerIp"></div>
            <div class="d-grid gap-3">
                <button class="btn btn-primary w-100 py-3" style="border-radius:18px; font-weight:700; font-size:1.1rem;" onclick="connectToServer()">
                    <i class="fas fa-play me-2"></i> <?= e(t('home.connectBtn')) ?>
                </button>
                <button class="btn btn-outline-light w-100 py-3" style="border-radius:18px; font-weight:700; border-color:var(--border-main); color:var(--text-primary);" onclick="copyIp(event)">
                    <i class="fas fa-copy me-2"></i> <?= e(t('home.copyIp')) ?>
                </button>
            </div>
            <button class="btn btn-link mt-4" style="text-decoration:none; font-weight:700; color:var(--text-muted);" onclick="hideConnect()">
                <?= e(t('home.close')) ?>
            </button>
        </div>
    </div>
    
    <!-- Copy Toast Notification -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 10000;">
        <div id="copyToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas fa-check-circle me-2"></i>
                    <span id="copyToastMessage"></span>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    </div>
    <?php require ROOT_DIR . '/views/partials/footer.php'; ?>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function getMapUrl(mapName) {
            return '/images/maps/' + mapName + '.webp';
        }

        let currentConnectIp = '';
        let currentConnectPort = '';

        document.addEventListener('DOMContentLoaded', function() {
            fetch('/api/servers')
                .then(r => {
                    return r.json();
                })
                .then(servers => {
                    if (!Array.isArray(servers) || servers.length === 0) {
                        const serversSection = document.querySelector('.servers-section');
                        if (serversSection) {
                            serversSection.style.display = 'none';
                        }
                        return;
                    }
                    servers.forEach(function(srv) {
                        const i = srv.index;
                        const card = document.getElementById('server-card-' + i);
                        const mapDiv = document.getElementById('server-map-' + i);
                        const playersDiv = document.getElementById('server-players-' + i);

                        if (!card) {
                            return;
                        }

                        if (srv.online) {
                            const mapName = (srv.map || '').toLowerCase();
                            mapDiv.style.backgroundImage = 'url(' + getMapUrl(mapName) + ')';

                            const statusPill = document.getElementById('server-status-pill-' + i);
                            if (statusPill) {
                                statusPill.textContent = 'Online';
                                statusPill.style.color = '#34c759';
                                statusPill.style.borderColor = '#34c759';
                                statusPill.parentElement.style.background = 'rgba(52, 199, 89, 0.15)';
                            }

                            const players = srv.players || 0;
                            const maxPlayers = srv.maxplayers || 1;
                            playersDiv.textContent = players + '/' + maxPlayers;
                            
                            const mapLabel = document.getElementById('server-map-name-' + i);
                            if (mapLabel) mapLabel.textContent = srv.map || 'Unknown';
                        } else {
                            const statusPill = document.getElementById('server-status-pill-' + i);
                            if (statusPill) {
                                statusPill.textContent = 'Offline';
                                statusPill.style.color = '#ff3b30';
                                statusPill.style.borderColor = '#ff3b30';
                                statusPill.parentElement.style.background = 'rgba(255, 59, 48, 0.15)';
                            }
                            playersDiv.textContent = '0/0';
                            const mapLabel = document.getElementById('server-map-name-' + i);
                            if (mapLabel) mapLabel.textContent = '-';
                        }
                    });
                })
                .catch(function(err) {
                    console.error('Failed to load servers:', err);
                    document.querySelectorAll('[id^="server-status-pill-"]').forEach(function(statusPill) {
                        statusPill.textContent = 'Offline';
                        statusPill.style.color = '#ff3b30';
                        statusPill.parentElement.style.background = 'rgba(255, 59, 48, 0.15)';
                    });
                });
        });

        function showConnect(index, ip, port, name) {
            currentConnectIp = ip;
            currentConnectPort = port;
            const popup = document.getElementById('connectPopup');
            const sheet = popup.querySelector('.connect-sheet');
            document.getElementById('popupServerName').textContent = name;
            document.getElementById('popupServerIp').textContent = ip + ':' + port;
            popup.classList.add('show');
            sheet.classList.remove('is-visible');
            requestAnimationFrame(() => {
                sheet.classList.add('is-visible');
            });
        }

        function hideConnect() {
            const popup = document.getElementById('connectPopup');
            const sheet = popup.querySelector('.connect-sheet');
            sheet.classList.remove('is-visible');
            setTimeout(() => {
                popup.classList.remove('show');
            }, 180);
        }

        function copyIp(event) {
            // Format: connect IP:port
            const text = 'connect ' + currentConnectIp + ':' + currentConnectPort;
            
            // Try clipboard API first
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    showCopyFeedback(event);
                }).catch(function(err) {
                    console.error('Clipboard API failed, trying fallback:', err);
                    fallbackCopy(text, event);
                });
            } else {
                fallbackCopy(text, event);
            }
        }
        
        function fallbackCopy(text, event) {
            // Fallback for older browsers
            const textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";
            textArea.style.left = "-9999px";
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand("copy");
                showCopyFeedback(event);
            } catch (err) {
                console.error("Fallback copy failed:", err);
                alert("<?= e(t('home.copyFailed')) ?>: " + text);
            }
            document.body.removeChild(textArea);
        }
        
        function showCopyFeedback(event) {
            const btn = event.target.closest('button');
            if (!btn) return;
            
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check-circle me-2"></i> <?= e(t('home.copied')) ?>';
            btn.classList.remove('btn-outline-light');
            btn.classList.add('btn-success');
            
            // Show toast notification
            showToast('<?= e(t('home.ipCopied')) ?>: connect ' + currentConnectIp + ':' + currentConnectPort);
            
            setTimeout(function() { 
                btn.innerHTML = orig;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-light');
            }, 2000);
        }
        
        function showToast(message) {
            const toast = document.getElementById('copyToast');
            if (toast) {
                document.getElementById('copyToastMessage').textContent = message;
                const bsToast = new bootstrap.Toast(toast);
                bsToast.show();
            }
        }

        function connectToServer() {
            window.location.href = 'steam://connect/' + currentConnectIp + ':' + currentConnectPort;
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') hideConnect();
        });

        <?php if (!empty($config['levelranks']['enabled'])): ?>
        fetch('/api/levelranks/stats')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.enabled && !data.error) {
                    document.getElementById('statTotal').textContent = formatNumber(data.total || 0);
                    document.getElementById('statMonth').textContent = formatNumber(data.month || 0);
                    document.getElementById('statWeek').textContent = formatNumber(data.week || 0);
                    document.getElementById('statToday').textContent = formatNumber(data.today || 0);
                }
            })
            .catch(function(err) {
                console.error('Failed to load LevelRanks stats:', err);
            });

        function formatNumber(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }
        <?php endif; ?>
    </script>
</body>
</html>
