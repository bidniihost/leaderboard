<?php
/**
 * Shared navbar partial.
 */
$navbarName = $config['name'] ?? 'Skin Changer';
$interfaceLanguages = ['ru', 'en', 'uk', 'pl'];
$enabledLanguages = array_values(array_filter(
    (array)($config['enabled_languages'] ?? $interfaceLanguages),
    static fn($lang): bool => is_string($lang) && in_array($lang, $interfaceLanguages, true)
));
if (!$enabledLanguages) {
    $enabledLanguages = $interfaceLanguages;
}
$languageLabels = [
    'ru' => ['badge' => 'RU', 'label' => 'Русский'],
    'en' => ['badge' => 'EN', 'label' => 'English'],
    'uk' => ['badge' => 'UK', 'label' => 'Українська'],
    'pl' => ['badge' => 'PL', 'label' => 'Polski'],
];
$isAdmin = false;
if ($user && !empty($config['steamId'])) {
    $isAdmin = ($user['steamid'] === $config['steamId']);
}

$navNotifications = [];
$navUnreadNotifications = 0;
$navBalance = 0.0;
$navSymbol = 'Yu';
$paymentsUiInstalled = awesomeModuleFile('payments', 'providers.php') !== null;
$logoutTarget = '/' . ltrim((string)$currentLang, '/');
$navAvatar = $user
    ? (sanitizeHttpImageUrl((string)($user['avatarmedium'] ?? $user['avatarfull'] ?? $user['avatar'] ?? '')) ?: '/images/awesome/awesome_logo.png')
    : '/images/awesome/awesome_logo.png';
if ($user && $paymentsUiInstalled) {
    try {
        $navNotifyPdo = getPaymentsPdo($config);
        $navNotifications = getUserNotifications($navNotifyPdo, (string)$user['steamid'], 8);
        $navUnreadNotifications = getUnreadNotificationsCount($navNotifyPdo, (string)$user['steamid']);
    } catch (Throwable $e) {
        $navNotifications = [];
        $navUnreadNotifications = 0;
    }
    try {
        $navPdo = getPaymentsPdo($config);
        $navBalance = getUserBalance($navPdo, $user['steamid']);
        $navSymbol = getPaymentSetting($navPdo, 'base_currency_symbol', 'Yu');
    } catch (Throwable $e) {
        $navBalance = 0.0;
        $navSymbol = 'Yu';
    }
}
?>

<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container">
        <a class="navbar-brand navbar-brand-custom" href="/<?= e($currentLang) ?>/">
            <?= e($navbarName) ?>
        </a>

        <button class="navbar-mobile-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNavbarPanel" aria-controls="mobileNavbarPanel">
            <i class="fas fa-bars"></i>
        </button>

        <div class="collapse navbar-collapse d-none d-lg-block" id="mainNavbar">
            <ul class="navbar-nav me-auto ms-lg-4">
                <?php
                $navbarLinks = $config['navigation']['navbar'] ?? [
                    ['name' => t('home.title'), 'path' => '/', 'sort' => 0, 'icon' => ''],
                    ['name' => t('home.skins'), 'path' => '/skins', 'sort' => 1, 'icon' => ''],
                    ['name' => 'Request', 'path' => '/request', 'sort' => 2, 'icon' => ''],
                    ['name' => ($currentLang === 'ru' ? 'Мои репорты' : ($currentLang === 'uk' ? 'Мої репорти' : ($currentLang === 'pl' ? 'Moje zgłoszenia' : 'My Reports'))), 'path' => '/report', 'sort' => 3, 'icon' => ''],
                ];
                $seenPaths = [];
                $navbarLinks = array_filter($navbarLinks, function($link) use (&$seenPaths) {
                    $itemPath = $link['path'] ?? '';
                    if ($itemPath === '/profile') return false;
                    if (isset($seenPaths[$itemPath])) return false;
                    $seenPaths[$itemPath] = true;
                    return true;
                });
                $navbarLinks = array_values(array_filter($navbarLinks, static function ($link): bool {
                    return in_array((string)($link['path'] ?? ''), ['/', '/skins', '/legal'], true);
                }));
                usort($navbarLinks, function($a, $b) { return ($a['sort'] ?? 0) - ($b['sort'] ?? 0); });
                foreach ($navbarLinks as $navItem):
                    $isActive = ($navItem['path'] === ($path ?? ''));
                ?>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom <?= $isActive ? 'active' : '' ?>" href="/<?= e($currentLang) ?><?= e($navItem['path']) ?>">
                        <?= e($navItem['name']) ?>
                        <?php if ($isActive): ?><span class="nav-link-indicator"></span><?php endif; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 ms-auto">
                <div class="theme-cluster">
                    <div class="dropdown">
                        <button class="lang-switcher" type="button" data-bs-toggle="dropdown" aria-label="Language">
                            <i class="fas fa-globe"></i>
                        </button>
                        <?php if (true): ?>
                        <ul class="dropdown-menu dropdown-menu-end mt-2">
                            <?php foreach ($enabledLanguages as $langCode): ?>
                                <?php if (!isset($languageLabels[$langCode])) continue; ?>
                                <li>
                                    <a class="dropdown-item <?= ($currentLang === $langCode) ? 'active' : '' ?>" href="/<?= e($langCode) ?><?= e($path ?? '/') ?>">
                                        <span class="lang-badge"><?= e($languageLabels[$langCode]['badge']) ?></span>
                                        <span><?= e($languageLabels[$langCode]['label']) ?></span>
                                        <?php if ($currentLang === $langCode): ?><i class="fas fa-check ms-auto check-icon"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php else: ?>
                        <ul class="dropdown-menu dropdown-menu-end mt-2">
                            <li>
                                <a class="dropdown-item <?= ($currentLang === 'ru') ? 'active' : '' ?>" href="/ru<?= e($path ?? '/') ?>">
                                    <span class="lang-badge">RU</span>
                                    <span>Русский</span>
                                    <?php if ($currentLang === 'ru'): ?><i class="fas fa-check ms-auto check-icon"></i><?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= ($currentLang === 'en') ? 'active' : '' ?>" href="/en<?= e($path ?? '/') ?>">
                                    <span class="lang-badge">EN</span>
                                    <span>English</span>
                                    <?php if ($currentLang === 'en'): ?><i class="fas fa-check ms-auto check-icon"></i><?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= ($currentLang === 'uk') ? 'active' : '' ?>" href="/uk<?= e($path ?? '/') ?>">
                                    <span class="lang-badge">UK</span>
                                    <span>Українська</span>
                                    <?php if ($currentLang === 'uk'): ?><i class="fas fa-check ms-auto check-icon"></i><?php endif; ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= ($currentLang === 'pl') ? 'active' : '' ?>" href="/pl<?= e($path ?? '/') ?>">
                                    <span class="lang-badge">PL</span>
                                    <span>Polski</span>
                                    <?php if ($currentLang === 'pl'): ?><i class="fas fa-check ms-auto check-icon"></i><?php endif; ?>
                                </a>
                            </li>
                        </ul>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($user): ?>
                    <div class="dropdown notifications-dropdown">
                        <button class="notification-btn" type="button" data-bs-toggle="dropdown" onclick="loadNotifications()" title="<?= ($currentLang === 'ru') ? 'Уведомления' : 'Notifications' ?>">
                            <i class="fa-regular fa-bell"></i>
                            <span class="notification-badge" id="notificationBadge" <?= $navUnreadNotifications > 0 ? '' : 'hidden' ?>><?= (int)$navUnreadNotifications ?></span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notification-menu">
                            <div class="notification-menu__head">
                                <strong><?= ($currentLang === 'ru') ? 'Уведомления' : 'Notifications' ?></strong>
                                <button type="button" onclick="markAllNotificationsRead()"><?= ($currentLang === 'ru') ? 'Прочитано' : 'Read all' ?></button>
                            </div>
                            <div class="notification-list" id="notificationList">
                                <?php if (empty($navNotifications)): ?>
                                    <div class="notification-empty"><?= ($currentLang === 'ru') ? 'Пока пусто' : 'Nothing here yet' ?></div>
                                <?php else: ?>
                                    <?php foreach ($navNotifications as $notification): ?>
                                        <button type="button" class="notification-item <?= empty($notification['is_read']) ? 'is-unread' : '' ?>" onclick="openNotification(<?= (int)$notification['id'] ?>)">
                                            <span class="notification-item__icon"><i class="fa-solid fa-circle-info"></i></span>
                                            <span>
                                                <strong><?= e($notification['title']) ?></strong>
                                                <small><?= e($notification['message']) ?></small>
                                            </span>
                                        </button>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($paymentsUiInstalled): ?>
                    <button class="balance-btn" type="button" onclick="openDepositModal()" title="<?= ($currentLang === 'ru') ? 'Пополнить баланс' : 'Top up balance' ?>">
                        <span class="balance-icon"><i class="fa-solid fa-wallet"></i></span>
                        <span class="balance-copy">
                            <span class="balance-label"><?= ($currentLang === 'ru') ? 'Баланс' : 'Balance' ?></span>
                            <span class="balance-amount"><?= number_format($navBalance, 2) ?> <?= e($navSymbol) ?></span>
                        </span>
                        <span class="deposit-plus-icon"><i class="fa-solid fa-plus"></i></span>
                    </button>
                    <?php endif; ?>

                    <div class="dropdown">
                        <button class="btn d-flex align-items-center gap-2 user-menu-btn" type="button" data-bs-toggle="dropdown">
                            <img src="<?= e($navAvatar) ?>" width="32" height="32" class="user-avatar" alt="User Avatar">
                            <span class="user-name"><?= e($user['displayName'] ?? $user['personaname'] ?? '') ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end p-2 dropdown-menu-custom user-dropdown-menu">
                            <?php if ($isAdmin): ?>
                                <li>
                                    <a class="dropdown-item dropdown-item-custom user-dropdown-item" href="/<?= e($currentLang) ?>/admin">
                                        <div class="dropdown-icon-box admin"><i class="fas fa-shield-halved"></i></div>
                                        <div>
                                            <div class="dropdown-label-admin"><?= e(t('adminPanel')) ?></div>
                                            <div class="dropdown-sublabel-admin"><?= ($currentLang === 'ru') ? 'Управление сайтом' : 'Manage website' ?></div>
                                        </div>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider mx-2"></li>
                            <?php endif; ?>
                            <li>
                                <a class="dropdown-item dropdown-item-custom user-dropdown-item" href="/<?= e($currentLang) ?>/profile">
                                    <div class="dropdown-icon-box"><i class="fas fa-user"></i></div>
                                    <div>
                                        <div class="dropdown-label-admin"><?= ($currentLang === 'ru') ? 'Профиль' : 'Profile' ?></div>
                                        <div class="dropdown-sublabel-admin">Steam & LevelRanks</div>
                                    </div>
                                </a>
                            </li>
                            <li>
                                <form method="post" action="/api/logout" class="m-0">
                                    <?= csrfInputTag() ?>
                                    <?= csrfInputTag() ?>
                                    <input type="hidden" name="redirect" value="<?= e($logoutTarget) ?>">
                                    <button type="submit" class="dropdown-item dropdown-item-custom user-dropdown-item user-dropdown-item--logout w-100 border-0 bg-transparent text-start">
                                        <div class="dropdown-label-logout"><?= e(t('navLogout')) ?></div>
                                        <div class="dropdown-icon-box logout"><i class="fas fa-arrow-right-from-bracket"></i></div>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="guest-auth-cluster">
                        <a href="/api/auth/steam" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 login-btn">
                            <span class="login-btn__icon"><i class="fab fa-steam"></i></span>
                            <span class="login-btn__text"><?= e(t('signIn')) ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="offcanvas offcanvas-end mobile-navbar-panel" tabindex="-1" id="mobileNavbarPanel" aria-labelledby="mobileNavbarPanelLabel">
    <div class="offcanvas-header mobile-navbar-panel__header">
        <div>
            <div class="mobile-navbar-panel__eyebrow">Navigation</div>
            <h5 class="offcanvas-title" id="mobileNavbarPanelLabel"><?= e($navbarName) ?></h5>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body mobile-navbar-panel__body">
        <div class="mobile-navbar-section">
            <?php foreach ($navbarLinks as $navItem): ?>
                <?php $isActive = ($navItem['path'] === ($path ?? '')); ?>
                <a class="mobile-navbar-link <?= $isActive ? 'is-active' : '' ?>" href="/<?= e($currentLang) ?><?= e($navItem['path']) ?>">
                    <span><?= e($navItem['name']) ?></span>
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="mobile-navbar-section">
            <div class="mobile-navbar-section__title"><?= ($currentLang === 'ru') ? 'Язык' : 'Language' ?></div>
            <div class="mobile-language-grid">
                <?php foreach ($enabledLanguages as $langCode): ?>
                    <?php if (!isset($languageLabels[$langCode])) continue; ?>
                    <a class="mobile-language-chip <?= ($currentLang === $langCode) ? 'is-active' : '' ?>" href="/<?= e($langCode) ?><?= e($path ?? '/') ?>">
                        <?= e($languageLabels[$langCode]['badge']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($user): ?>
            <div class="mobile-navbar-section">
                <div class="mobile-user-card">
                    <img src="<?= e($navAvatar) ?>" width="44" height="44" class="user-avatar" alt="User Avatar">
                    <div>
                        <strong><?= e($user['displayName'] ?? $user['personaname'] ?? '') ?></strong>
                        <span><?= number_format($navBalance, 2) ?> <?= e($navSymbol) ?></span>
                    </div>
                </div>
                <div class="mobile-navbar-actions">
                    <?php if ($paymentsUiInstalled): ?>
                    <button class="mobile-navbar-action" type="button" onclick="openDepositModal()" data-bs-dismiss="offcanvas">
                        <i class="fa-solid fa-wallet"></i>
                        <span><?= ($currentLang === 'ru') ? 'Пополнить баланс' : 'Top up balance' ?></span>
                    </button>
                    <?php endif; ?>
                    <a class="mobile-navbar-action" href="/<?= e($currentLang) ?>/profile">
                        <i class="fas fa-user"></i>
                        <span><?= ($currentLang === 'ru') ? 'Профиль' : 'Profile' ?></span>
                    </a>
                    <?php if ($isAdmin): ?>
                        <a class="mobile-navbar-action" href="/<?= e($currentLang) ?>/admin">
                            <i class="fas fa-shield-halved"></i>
                            <span><?= e(t('adminPanel')) ?></span>
                        </a>
                    <?php endif; ?>
                    <form method="post" action="/api/logout" class="w-100 m-0">
                        <?= csrfInputTag() ?>
                        <?= csrfInputTag() ?>
                        <input type="hidden" name="redirect" value="<?= e($logoutTarget) ?>">
                        <button type="submit" class="mobile-navbar-action mobile-navbar-action--danger w-100 border-0">
                            <i class="fas fa-arrow-right-from-bracket"></i>
                            <span><?= e(t('navLogout')) ?></span>
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="mobile-navbar-section">
                <a href="/api/auth/steam" class="mobile-navbar-action mobile-navbar-action--primary">
                    <i class="fab fa-steam"></i>
                    <span><?= e(t('signIn')) ?></span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
