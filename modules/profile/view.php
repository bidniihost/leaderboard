<?php
/**
 * Player profile module.
 */
require_once ROOT_DIR . '/src/profile_runtime.php';
require_once ROOT_DIR . '/src/payments_runtime.php';

$profileUser = $_SESSION['steam_user'] ?? null;
$isRu = ($currentLang ?? 'en') === 'ru';
$isLoggedIn = is_array($profileUser) && !empty($profileUser['steamid']);
$requestedSteamId = trim((string)($_GET['steamid'] ?? ''));
$targetSteamId = $requestedSteamId !== ''
    ? profileNormalizeSteamId64($requestedSteamId)
    : ($isLoggedIn ? profileNormalizeSteamId64((string)$profileUser['steamid']) : '');
$currentUserSteamId = $isLoggedIn ? profileNormalizeSteamId64((string)$profileUser['steamid']) : '';
$isSelfProfile = $isLoggedIn && $targetSteamId !== '' && $currentUserSteamId === $targetSteamId;
$showProfile = $targetSteamId !== '';
$tr = static function (string $ru, string $en, ?string $uk = null, ?string $pl = null) use ($currentLang): string {
    return match ($currentLang ?? 'en') {
        'ru' => $ru,
        'uk' => $uk ?? $en,
        'pl' => $pl ?? $en,
        default => $en,
    };
};
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = safeRequestAuthority('localhost');
$requestPath = $_SERVER['REQUEST_URI'] ?? ('/' . $currentLang . '/profile');
$canonicalUrl = $scheme . '://' . $host . strtok($requestPath, '?');

$steam = [];
$friends = ['available' => false, 'items' => [], 'total' => 0, 'message' => ''];
$levelranks = ['enabled' => false, 'found' => false, 'message' => '', 'stats' => [], 'rank' => null, 'total' => null];
$cs2Minutes = null;
$profileTag = null;
$donatedTotal = 0.0;
$donatedSymbol = 'Yu';

if ($showProfile) {
    $steam = profileFetchSteamSummary($config, $targetSteamId, $isSelfProfile ? $profileUser : [], $currentLang);

    if ($isSelfProfile) {
        $friends = profileFetchSteamFriends($config, $targetSteamId, $currentLang, 8);
    } else {
        $friends['message'] = $tr(
            'Список друзей доступен только для вашего профиля.',
            'Friends are shown only for your own profile.',
            'Список друзів доступний лише для вашого профілю.',
            'Lista znajomych jest dostępna tylko dla Twojego profilu.'
        );
    }

    $levelranks = profileFetchLevelRanksProfile($config, $targetSteamId, $currentLang);
    $cs2Minutes = profileFetchCs2Playtime($config, $targetSteamId);

    if (function_exists('awesomeResolveUserTag')) {
        $profileTag = awesomeResolveUserTag(['steamid' => $targetSteamId]);
    }

    try {
        $paymentsPdo = getPaymentsPdo($config);
        $donatedSymbol = getPaymentSetting($paymentsPdo, 'base_currency_symbol', 'Yu');
        $candidates = profileSteamIdCandidates($targetSteamId);
        $placeholders = implode(',', array_fill(0, count($candidates), '?'));
        $stmtDonated = $paymentsPdo->prepare(
            "SELECT COALESCE(SUM(final_yu), 0) FROM transactions WHERE status = 'success' AND user_id IN ({$placeholders})"
        );
        $stmtDonated->execute($candidates);
        $donatedTotal = (float)$stmtDonated->fetchColumn();
    } catch (Throwable $e) {
        $donatedTotal = 0.0;
    }
}

$stats = $levelranks['stats'] ?? [];
$lastSeen = trim((string)($stats['last_seen'] ?? ''));
if ($lastSeen === '') {
    $lastSeen = $tr('Нет данных', 'No data', 'Немає даних', 'Brak danych');
}
$avatar = $steam['avatarfull'] ?? $steam['avatarmedium'] ?? $profileUser['avatarmedium'] ?? '/images/awesome/awesome_logo.png';
$avatar = sanitizePublicMediaUrl((string)$avatar) ?: '/images/awesome/awesome_logo.png';
$name = $steam['personaname'] ?? $profileUser['displayName'] ?? $profileUser['personaname'] ?? 'Player';
$steamUrl = sanitizeSteamCommunityUrl((string)($steam['profileurl'] ?? ''));
$rank = $levelranks['rank'] ?? null;
$totalPlayers = $levelranks['total'] ?? null;
$score = $stats['score'] ?? 0;
$kills = $stats['kills'] ?? 0;
$deaths = $stats['deaths'] ?? 0;
$assists = $stats['assists'] ?? 0;
$headshots = $stats['headshots'] ?? 0;
$kd = $stats['kd'] ?? 0;
$hsPercent = $stats['hs_percent'] ?? 0;
$accuracy = $stats['accuracy'] ?? 0;
$playtimeMinutes = $cs2Minutes ?? ($stats['playtime_minutes'] ?? null);
$profileTitle = $tr('Профиль игрока', 'Player profile', 'Профіль гравця', 'Profil gracza');
$profileSubtitle = $tr(
    'Steam, друзья и статистика LevelRanks в одном месте.',
    'Steam, friends and LevelRanks stats in one place.',
    'Steam, друзі та статистика LevelRanks в одному місці.',
    'Steam, znajomi i statystyki LevelRanks w jednym miejscu.'
);
$steamId = $targetSteamId;
$rankLabel = $tr('Место', 'Place', 'Місце', 'Miejsce');
$rankSuffix = $totalPlayers ? (($isRu ? 'из ' : 'of ') . profileFormatNumber($totalPlayers)) : 'LevelRanks';
$friendsLabel = $tr('Друзья', 'Friends', 'Друзі', 'Znajomi');
$roleText = trim((string)($profileTag['text'] ?? ''));
$roleIcon = sanitizePublicMediaUrl((string)($profileTag['icon_url'] ?? ''));
if ($roleText === '') {
    $roleText = $tr('Игрок', 'Player', 'Гравець', 'Gracz');
}
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($profileTitle) ?> - <?= e($config['name'] ?? 'Awesome') ?></title>
    <meta name="description" content="<?= e($profileSubtitle) ?>">
    <meta name="robots" content="noindex,nofollow">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="profile">
    <meta property="og:site_name" content="<?= e($config['name'] ?? 'Awesome') ?>">
    <meta property="og:title" content="<?= e($profileTitle) ?>">
    <meta property="og:description" content="<?= e($profileSubtitle) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($avatar) ?>">
    <meta name="theme-color" content="#000000">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260604a">
    <link rel="stylesheet" href="/css/styles/navbar.css?v=awesome-shell-20260617b">
    <link rel="stylesheet" href="/css/styles/footer.css?v=awesome-legal-20260617b">
    <link rel="stylesheet" href="/modules/profile/assets/css/profile.css?v=profile-20260617g">
</head>
<body class="bg-color d-flex flex-column min-vh-100 profile-screen">
    <?php require ROOT_DIR . '/views/partials/navbar.php'; ?>

    <main class="profile-page flex-grow-1">
        <div class="profile-shell">
            <?php if (!$showProfile): ?>
                <section class="profile-login">
                    <div class="profile-login__icon"><i class="fab fa-steam"></i></div>
                    <h1><?= $isRu ? 'Войдите через Steam' : 'Sign in with Steam' ?></h1>
                    <p><?= $isRu ? 'После входа здесь появятся аватар, друзья Steam, место в LevelRanks и игровая статистика.' : 'After signing in, this page will show your avatar, Steam friends, LevelRanks place and game stats.' ?></p>
                    <a class="profile-primary-link" href="/api/auth/steam">
                        <i class="fab fa-steam"></i>
                        <span><?= e(t('signIn')) ?></span>
                    </a>
                </section>
            <?php else: ?>
                <section class="profile-top-grid">
                    <section class="profile-hero">
                        <div class="profile-hero__layout">
                            <div class="profile-hero__identity">
                                <img src="<?= e($avatar) ?>" class="profile-avatar" alt="<?= e($name) ?>">
                                <div class="profile-hero__copy">
                                    <div class="profile-hero__meta">
                                        <div class="profile-eyebrow">
                                            <span class="profile-status-dot <?= ((int)($steam['personastate'] ?? 0) > 0) ? 'is-online' : '' ?>"></span>
                                            <?= e($steam['state_label'] ?? 'Offline') ?>
                                        </div>
                                        <div class="profile-user-tag">
                                            <?php if ($roleIcon !== ''): ?>
                                                <img src="<?= e($roleIcon) ?>" alt="">
                                            <?php else: ?>
                                                <i class="fa-solid fa-shield-halved"></i>
                                            <?php endif; ?>
                                            <span><?= e($roleText) ?></span>
                                        </div>
                                    </div>

                                    <h1><?= e($name) ?></h1>
                                    <p><?= e($profileSubtitle) ?></p>

                                    <div class="profile-hero__chips">
                                        <span class="profile-hero__chip">
                                            <i class="fa-solid fa-ranking-star"></i>
                                            <?= $rank ? '#' . (int)$rank : '-' ?>
                                        </span>
                                        <span class="profile-hero__chip">
                                            <i class="fa-solid fa-user-group"></i>
                                            <?= (int)($friends['total'] ?? 0) ?> <?= e($friendsLabel) ?>
                                        </span>
                                        <span class="profile-hero__chip">
                                            <i class="fa-solid fa-clock"></i>
                                            <?= e(profileFormatMinutes($playtimeMinutes, $currentLang)) ?>
                                        </span>
                                    </div>

                                    <?php if ($steamUrl !== ''): ?>
                                        <div class="profile-actions">
                                            <a href="<?= e($steamUrl) ?>" target="_blank" rel="noopener" class="profile-secondary-link">
                                                <i class="fab fa-steam"></i>
                                                <span><?= e($tr('Открыть Steam', 'Open Steam', 'Відкрити Steam', 'Otwórz Steam')) ?></span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="profile-hero__spotlight">
                                <article class="profile-hero-card">
                                    <span><?= e($rankLabel) ?></span>
                                    <strong><?= $rank ? '#' . (int)$rank : '-' ?></strong>
                                    <small><?= e($rankSuffix) ?></small>
                                </article>
                                <article class="profile-hero-card">
                                    <span><?= e($tr('Очки', 'Points', 'Очки', 'Punkty')) ?></span>
                                    <strong><?= e(profileFormatNumber($score)) ?></strong>
                                    <small>LevelRanks</small>
                                </article>
                                <article class="profile-hero-card">
                                    <span><?= $isRu ? 'Пополнено' : 'Donated' ?></span>
                                    <strong><?= e(number_format($donatedTotal, 0, '.', ' ')) ?> <?= e($donatedSymbol) ?></strong>
                                    <small><?= $isRu ? 'За всё время' : 'All time' ?></small>
                                </article>
                                <article class="profile-hero-card">
                                    <span>K/D</span>
                                    <strong><?= e(profileFormatFloat($kd, 2)) ?></strong>
                                    <small><?= e(profileFormatNumber($kills)) ?> / <?= e(profileFormatNumber($deaths)) ?></small>
                                </article>
                            </div>
                        </div>
                    </section>

                    <aside class="profile-side-stack">
                        <div class="profile-rank-card">
                            <span><?= e($rankLabel) ?></span>
                            <strong><?= $rank ? '#' . (int)$rank : '-' ?></strong>
                            <small><?= e($rankSuffix) ?></small>
                        </div>
                        <div class="profile-account-card">
                            <div class="profile-account-item">
                                <span>SteamID</span>
                                <strong><?= e($steamId) ?></strong>
                            </div>
                            <div class="profile-account-item">
                                <span><?= e($friendsLabel) ?></span>
                                <strong><?= (int)($friends['total'] ?? 0) ?></strong>
                            </div>
                        </div>
                    </aside>
                </section>

                <?php if (!$levelranks['found']): ?>
                    <div class="profile-notice">
                        <i class="fa-solid fa-circle-info"></i>
                        <span><?= e($levelranks['message'] ?: $tr('Статистика LevelRanks пока недоступна.', 'LevelRanks stats are unavailable.', 'Статистика LevelRanks поки недоступна.', 'Statystyki LevelRanks są chwilowo niedostępne.')) ?></span>
                    </div>
                <?php endif; ?>

                <section class="profile-categories" aria-label="Player stats">
                    <article class="profile-category profile-category--accent">
                        <div class="profile-category__head">
                            <div>
                                <span><?= e($tr('Прогресс', 'Progress', 'Прогрес', 'Postęp')) ?></span>
                                <h2><?= $isRu ? 'Ранг и баланс' : 'Rank and balance' ?></h2>
                            </div>
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                        <div class="profile-category__grid">
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-star"></i>
                                <span><?= e($tr('Очки', 'Points', 'Очки', 'Punkty')) ?></span>
                                <strong><?= e(profileFormatNumber($score)) ?></strong>
                            </article>
                            <article class="profile-stat-card profile-stat-card--donated">
                                <i class="fa-solid fa-wallet"></i>
                                <span><?= $isRu ? 'Пополнено' : 'Donated' ?></span>
                                <strong><?= e(number_format($donatedTotal, 2, '.', ' ')) ?> <?= e($donatedSymbol) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-ranking-star"></i>
                                <span><?= e($tr('Место', 'Place', 'Місце', 'Miejsce')) ?></span>
                                <strong><?= $rank ? '#' . (int)$rank : '-' ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-clock"></i>
                                <span><?= $isRu ? 'Время в игре' : 'Playtime' ?></span>
                                <strong><?= e(profileFormatMinutes($playtimeMinutes, $currentLang)) ?></strong>
                            </article>
                        </div>
                    </article>

                    <article class="profile-category">
                        <div class="profile-category__head">
                            <div>
                                <span><?= e($tr('Бой', 'Combat', 'Бій', 'Walka')) ?></span>
                                <h2><?= $isRu ? 'Игровые показатели' : 'Combat stats' ?></h2>
                            </div>
                            <i class="fa-solid fa-crosshairs"></i>
                        </div>
                        <div class="profile-category__grid">
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-skull"></i>
                                <span><?= $isRu ? 'Убийства' : 'Kills' ?></span>
                                <strong><?= e(profileFormatNumber($kills)) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-heart-crack"></i>
                                <span><?= $isRu ? 'Смерти' : 'Deaths' ?></span>
                                <strong><?= e(profileFormatNumber($deaths)) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-scale-balanced"></i>
                                <span>K/D</span>
                                <strong><?= e(profileFormatFloat($kd, 2)) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-handshake-angle"></i>
                                <span><?= $isRu ? 'Помощь' : 'Assists' ?></span>
                                <strong><?= e(profileFormatNumber($assists)) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-crosshairs"></i>
                                <span><?= $isRu ? 'Хедшоты' : 'Headshots' ?></span>
                                <strong><?= e(profileFormatNumber($headshots)) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-bullseye"></i>
                                <span><?= $isRu ? 'Точность' : 'Accuracy' ?></span>
                                <strong><?= e(profileFormatFloat($accuracy, 1)) ?>%</strong>
                            </article>
                        </div>
                    </article>

                    <article class="profile-category">
                        <div class="profile-category__head">
                            <div>
                                <span><?= $isRu ? 'Аккаунт' : 'Account' ?></span>
                                <h2><?= e($tr('Профиль и активность', 'Profile activity', 'Профіль та активність', 'Profil i aktywność')) ?></h2>
                            </div>
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div class="profile-category__grid">
                            <article class="profile-stat-card profile-stat-card--wide">
                                <i class="fa-solid fa-calendar-check"></i>
                                <span><?= $isRu ? 'Последний вход' : 'Last seen' ?></span>
                                <strong><?= e($lastSeen) ?></strong>
                            </article>
                            <article class="profile-stat-card profile-stat-card--wide">
                                <i class="fa-solid fa-fingerprint"></i>
                                <span>SteamID</span>
                                <strong><?= e($steamId) ?></strong>
                            </article>
                            <article class="profile-stat-card">
                                <i class="fa-solid fa-user-group"></i>
                                <span><?= e($friendsLabel) ?></span>
                                <strong><?= (int)($friends['total'] ?? 0) ?></strong>
                            </article>
                        </div>
                    </article>
                </section>

                <section class="profile-grid">
                    <article class="profile-panel profile-performance">
                        <div class="profile-panel__head">
                            <div>
                                <span><?= $isRu ? 'Форма' : 'Performance' ?></span>
                                <h2><?= $isRu ? 'Игровая статистика' : 'Game stats' ?></h2>
                            </div>
                            <i class="fa-solid fa-chart-line"></i>
                        </div>

                        <div class="profile-meter">
                            <div class="profile-meter__label"><span>K/D</span><strong><?= e(profileFormatFloat($kd, 2)) ?></strong></div>
                            <div class="profile-meter__track"><span style="width: <?= profilePercent($kd, 3) ?>%"></span></div>
                        </div>
                        <div class="profile-meter">
                            <div class="profile-meter__label"><span><?= $isRu ? 'Хедшоты' : 'Headshots' ?></span><strong><?= e(profileFormatFloat($hsPercent, 1)) ?>%</strong></div>
                            <div class="profile-meter__track"><span style="width: <?= profilePercent($hsPercent, 100) ?>%"></span></div>
                        </div>
                        <div class="profile-meter">
                            <div class="profile-meter__label"><span><?= $isRu ? 'Точность' : 'Accuracy' ?></span><strong><?= e(profileFormatFloat($accuracy, 1)) ?>%</strong></div>
                            <div class="profile-meter__track"><span style="width: <?= profilePercent($accuracy, 100) ?>%"></span></div>
                        </div>
                    </article>

                    <article class="profile-panel">
                        <div class="profile-panel__head">
                            <div>
                                <span>Steam</span>
                                <h2><?= e($friendsLabel) ?></h2>
                            </div>
                            <strong><?= (int)($friends['total'] ?? 0) ?></strong>
                        </div>

                        <?php if (!empty($friends['items'])): ?>
                            <div class="profile-friends">
                                <?php foreach ($friends['items'] as $friend): ?>
                                    <a class="profile-friend" href="<?= e(sanitizeSteamCommunityUrl((string)($friend['profileurl'] ?? '')) ?: '#') ?>" target="_blank" rel="noopener">
                                        <img src="<?= e(sanitizePublicMediaUrl((string)($friend['avatarmedium'] ?? $friend['avatar'] ?? '')) ?: '/images/awesome/awesome_logo.png') ?>" alt="<?= e($friend['personaname'] ?? 'Friend') ?>">
                                        <span>
                                            <strong><?= e($friend['personaname'] ?? 'Friend') ?></strong>
                                            <small><?= e($friend['state_label'] ?? 'Offline') ?></small>
                                        </span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="profile-empty">
                                <i class="fa-solid fa-user-lock"></i>
                                <p><?= e($friends['message'] ?: ($isRu ? 'Список друзей недоступен.' : 'Friends list is unavailable.')) ?></p>
                            </div>
                        <?php endif; ?>
                    </article>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <?php require ROOT_DIR . '/views/partials/footer.php'; ?>
    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>


