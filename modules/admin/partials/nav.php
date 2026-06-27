<?php
/**
 * Admin sidebar partial
 * Usage: $adminActivePage = 'about' | 'settings' | 'servers' | 'database' | 'navigation' | 'information' | 'payments' | 'home_module' | 'leaderboard_module' | 'shop' | 'punishment' | 'report' | 'request'
 */
$adminActivePage = $adminActivePage ?? 'settings';
$isRu = ($currentLang ?? 'en') === 'ru';
$homeModuleInstalled = is_file(ROOT_DIR . '/modules/home/view.php');
$leaderboardModuleInstalled = is_file(ROOT_DIR . '/modules/leaderboard/view.php');
$shopModuleInstalled = is_file(ROOT_DIR . '/modules/shop/view.php');
$punishmentModuleInstalled = is_file(ROOT_DIR . '/modules/punishment/view.php');
$reportModuleInstalled = is_file(ROOT_DIR . '/modules/report/view.php');
$requestModuleInstalled = is_file(ROOT_DIR . '/modules/request/view.php');
$paymentsModuleInstalled = is_file(ROOT_DIR . '/modules/payments/providers.php');
$adminCsrfToken = getCsrfToken();

$adminNavGroups = [
    [
        'label' => 'Main',
        'items' => array_filter([
            'about' => [
                'icon' => 'far fa-circle-question',
                'path' => '/admin/about',
                'label' => 'About',
                'desc' => 'System and support',
            ],
            'information' => [
                'icon' => 'fas fa-chart-line',
                'path' => '/admin/information',
                'label' => 'Dashboard',
                'desc' => 'Project metrics',
            ],
            'settings' => [
                'icon' => 'fas fa-sliders-h',
                'path' => '/admin',
                'label' => 'Settings',
                'desc' => 'Title, SEO and options',
            ],
            'users' => [
                'icon' => 'fas fa-users',
                'path' => '/admin/users',
                'label' => 'Users',
                'desc' => 'Logins, IPs and bans',
            ],
        ]),
    ],
    [
        'label' => 'Server and data',
        'items' => [
            'servers' => [
                'icon' => 'fas fa-server',
                'path' => '/admin/servers',
                'label' => 'Servers',
                'desc' => 'IP, RCON and modes',
            ],
            'database' => [
                'icon' => 'fas fa-database',
                'path' => '/admin/database',
                'label' => 'Databases',
                'desc' => 'Main, skins and ranks',
            ],
            'logs' => [
                'icon' => 'fas fa-file-shield',
                'path' => '/admin/logs',
                'label' => 'Logs',
                'desc' => 'Errors and site events',
            ],
        ],
    ],
    [
        'label' => 'Website',
        'items' => array_filter([
            'navigation' => [
                'icon' => 'fas fa-compass',
                'path' => '/admin/navigation',
                'label' => 'Navigation',
                'desc' => 'Navbar, footer, links',
            ],
            'payments' => $paymentsModuleInstalled ? [
                'icon' => 'fas fa-credit-card',
                'path' => '/admin/payments',
                'label' => 'Payments',
                'desc' => 'Donations and providers',
            ] : null,
        ]),
    ],
    [
        'label' => 'Modules',
        'items' => array_filter([
            'home_module' => $homeModuleInstalled ? [
                'icon' => 'fas fa-house',
                'path' => '/admin/home',
                'label' => 'Home',
                'desc' => 'Blocks and info section',
            ] : null,
            'leaderboard_module' => $leaderboardModuleInstalled ? [
                'icon' => 'fas fa-trophy',
                'path' => '/admin/leaderboard',
                'label' => 'Leaderboard',
                'desc' => 'Modes and ranking view',
            ] : null,
            'shop' => $shopModuleInstalled ? [
                'icon' => 'fas fa-store',
                'path' => '/admin/shop',
                'label' => 'Shop',
                'desc' => 'Products, servers and logs',
            ] : null,
            'punishment' => $punishmentModuleInstalled ? [
                'icon' => 'fas fa-gavel',
                'path' => '/admin/punishment',
                'label' => 'Punishment',
                'desc' => 'Bans, mutes and prices',
            ] : null,
            'report' => $reportModuleInstalled ? [
                'icon' => 'fas fa-flag',
                'path' => '/admin/report',
                'label' => 'Reports',
                'desc' => 'Reasons, admins and tickets',
            ] : null,
            'request' => $requestModuleInstalled ? [
                'icon' => 'fas fa-headset',
                'path' => '/admin/request',
                'label' => 'Support',
                'desc' => 'Categories and requests',
            ] : null,
        ]),
    ],
];

$activeLabel = 'Admin';
foreach ($adminNavGroups as $group) {
    foreach ($group['items'] as $key => $item) {
        if ($adminActivePage === $key) {
            $activeLabel = $item['label'];
            break 2;
        }
    }
}
$adminLangLinks = [];
foreach ([
    'ru' => ['badge' => 'RU', 'label' => 'Русский'],
    'en' => ['badge' => 'EN', 'label' => 'English'],
    'uk' => ['badge' => 'UK', 'label' => 'Українська'],
    'pl' => ['badge' => 'PL', 'label' => 'Polski'],
] as $langCode => $langMeta) {
    $targetPath = $path ?? '/admin';
    $adminLangLinks[] = [
        'code' => $langCode,
        'badge' => $langMeta['badge'],
        'label' => $langMeta['label'],
        'href' => '/' . $langCode . $targetPath,
    ];
}
?>
<script>
window.AWESOME_CSRF_TOKEN = <?= jsonForHtml($adminCsrfToken) ?>;
(function () {
    if (!window.fetch || window.__awesomeAdminFetchProtected) return;
    const nativeFetch = window.fetch.bind(window);
    window.fetch = function (resource, init) {
        const options = init ? Object.assign({}, init) : {};
        const method = String(options.method || 'GET').toUpperCase();
        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            const headers = new Headers(options.headers || {});
            if (!headers.has('X-CSRF-Token')) {
                headers.set('X-CSRF-Token', window.AWESOME_CSRF_TOKEN);
            }
            options.headers = headers;
        }
        return nativeFetch(resource, options);
    };
    window.__awesomeAdminFetchProtected = true;
})();
</script>
<aside class="admin-sidebar" aria-label="Admin sidebar">
    <a class="admin-sidebar__brand" href="/<?= e($currentLang) ?>/" title="Back to home">
        <div class="admin-sidebar__mark">
            <img src="/images/awesome/awesome_logo.png" alt="Awesome">
        </div>
        <div>
            <div class="admin-sidebar__title"><?= e($config['name'] ?? 'Awesome') ?></div>
            <div class="admin-sidebar__subtitle">Admin Panel</div>
        </div>
    </a>

    <nav class="admin-sidebar__nav admin-sidebar__nav--grouped">
        <?php foreach ($adminNavGroups as $group): ?>
            <div class="admin-sidebar__section-label"><?= e($group['label']) ?></div>
            <?php foreach ($group['items'] as $key => $item): ?>
                <?php $isActive = ($adminActivePage === $key); ?>
                <a href="/<?= e($currentLang) ?><?= e($item['path']) ?>" class="admin-sidebar__link <?= $isActive ? 'active' : '' ?>">
                    <span class="admin-sidebar__icon"><i class="<?= e($item['icon']) ?>"></i></span>
                    <span class="admin-sidebar__copy">
                        <span class="admin-sidebar__label"><?= e($item['label']) ?></span>
                        <span class="admin-sidebar__desc"><?= e($item['desc']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<header class="admin-topbar">
    <div class="admin-breadcrumb">
        <span>Admin Panel</span>
        <i class="fas fa-chevron-right"></i>
        <strong><?= e($activeLabel) ?></strong>
    </div>
    <div class="admin-topbar__tools">
        <?php
        $activeAdminLang = null;
        foreach ($adminLangLinks as $langLink) {
            if (($currentLang ?? 'en') === $langLink['code']) {
                $activeAdminLang = $langLink;
                break;
            }
        }
        if ($activeAdminLang === null) {
            $activeAdminLang = $adminLangLinks[0] ?? ['badge' => 'EN', 'label' => 'English', 'href' => '/en/admin', 'code' => 'en'];
        }
        ?>
        <div class="dropdown admin-lang-dropdown">
            <button class="admin-lang-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Admin language">
                <i class="fas fa-globe"></i>
                <span class="admin-lang-trigger__badge"><?= e($activeAdminLang['badge']) ?></span>
                <i class="fas fa-chevron-down admin-lang-trigger__arrow"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end admin-lang-menu">
                <?php foreach ($adminLangLinks as $langLink): ?>
                    <li>
                        <a href="<?= e($langLink['href']) ?>" class="dropdown-item admin-lang-menu__item <?= ($currentLang === $langLink['code']) ? 'active' : '' ?>">
                            <span class="admin-lang-menu__badge"><?= e($langLink['badge']) ?></span>
                            <span><?= e($langLink['label']) ?></span>
                            <?php if ($currentLang === $langLink['code']): ?>
                                <i class="fas fa-check ms-auto"></i>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</header>
