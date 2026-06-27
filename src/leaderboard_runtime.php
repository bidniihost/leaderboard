<?php
/**
 * Leaderboard module runtime helpers.
 */

require_once ROOT_DIR . '/src/profile_runtime.php';

function awesomeLeaderboardInstalled(): bool
{
    return is_file(ROOT_DIR . '/modules/leaderboard/view.php');
}

function awesomeLeaderboardConfig(array $config): array
{
    $stored = $config['leaderboard'] ?? [];
    $defaults = [
        'enabled' => true,
        'title' => 'CS2 Leaderboard',
        'subtitle' => 'Compare your stats and rank among the strongest players on the server.',
        'hide_modes' => false,
        'default_period' => 'month',
        'rank_icon_pack' => 'classic',
        'custom_rank_folder' => '',
        'rows_limit' => 25,
    ];

    $merged = array_merge($defaults, is_array($stored) ? $stored : []);
    $merged['enabled'] = !empty($merged['enabled']);
    $merged['hide_modes'] = !empty($merged['hide_modes']);
    $merged['default_period'] = in_array((string)$merged['default_period'], ['month', 'global'], true) ? (string)$merged['default_period'] : 'month';
    $merged['rank_icon_pack'] = in_array((string)$merged['rank_icon_pack'], ['classic', 'premier', 'custom'], true) ? (string)$merged['rank_icon_pack'] : 'classic';
    $merged['custom_rank_folder'] = trim((string)$merged['custom_rank_folder']);
    $merged['rows_limit'] = max(10, min(100, (int)$merged['rows_limit']));

    return $merged;
}

function awesomeLevelRanksProfilesForLeaderboard(array $config): array
{
    $levelranks = $config['levelranks'] ?? [];
    $profiles = [];

    if (!empty($levelranks['profiles']) && is_array($levelranks['profiles'])) {
        foreach ($levelranks['profiles'] as $profile) {
            if (!is_array($profile)) {
                continue;
            }
            $tag = trim((string)($profile['tag'] ?? ''));
            $database = trim((string)($profile['database'] ?? ''));
            $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($profile['table'] ?? 'lvl_base')) ?: 'lvl_base';
            if ($tag === '' || $database === '') {
                continue;
            }
            $profiles[] = [
                'id' => (string)($profile['id'] ?? $tag),
                'label' => trim((string)($profile['label'] ?? $tag)),
                'tag' => $tag,
                'enabled' => array_key_exists('enabled', $profile) ? !empty($profile['enabled']) : !empty($levelranks['enabled']),
                'host' => trim((string)($profile['host'] ?? $levelranks['host'] ?? '127.0.0.1')),
                'port' => (int)($profile['port'] ?? $levelranks['port'] ?? 3306),
                'database' => $database,
                'table' => $table,
                'user' => (string)($profile['user'] ?? $levelranks['user'] ?? ''),
                'password' => (string)($profile['password'] ?? $levelranks['password'] ?? ''),
            ];
        }
    }

    if (!$profiles && !empty($levelranks['database'])) {
        $tag = trim((string)($levelranks['tag'] ?? 'main'));
        $profiles[] = [
            'id' => 'primary',
            'label' => trim((string)($levelranks['label'] ?? 'LevelRanks Main')),
            'tag' => $tag !== '' ? $tag : 'main',
            'enabled' => !empty($levelranks['enabled']),
            'host' => trim((string)($levelranks['host'] ?? '127.0.0.1')),
            'port' => (int)($levelranks['port'] ?? 3306),
            'database' => trim((string)($levelranks['database'] ?? '')),
            'table' => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($levelranks['table'] ?? 'lvl_base')) ?: 'lvl_base',
            'user' => (string)($levelranks['user'] ?? ''),
            'password' => (string)($levelranks['password'] ?? ''),
        ];
    }

    return array_values(array_filter($profiles, static fn(array $profile) => !empty($profile['enabled'])));
}

function awesomeLeaderboardModes(array $config): array
{
    $modes = [];
    foreach (awesomeLevelRanksProfilesForLeaderboard($config) as $profile) {
        $id = preg_replace('/[^a-z0-9_-]/i', '-', strtolower((string)$profile['id'])) ?: preg_replace('/[^a-z0-9_-]/i', '-', strtolower((string)$profile['tag']));
        $modes[] = [
            'id' => $id,
            'tag' => (string)$profile['tag'],
            'label' => (string)$profile['label'],
            'profile' => $profile,
        ];
    }
    return $modes;
}

function awesomeLeaderboardModeById(array $config, string $modeId): ?array
{
    foreach (awesomeLeaderboardModes($config) as $mode) {
        if ((string)$mode['id'] === $modeId) {
            return $mode;
        }
    }
    return null;
}

function awesomeLeaderboardPdo(array $profile): ?PDO
{
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $profile['host'] ?: '127.0.0.1',
            $profile['port'] ?: 3306,
            $profile['database']
        );
        return new PDO($dsn, $profile['user'] ?? '', $profile['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    } catch (Throwable $e) {
        if (function_exists('awesomeLog')) {
            awesomeLog('warning', 'Leaderboard DB connection failed', ['error' => $e->getMessage(), 'database' => $profile['database'] ?? '']);
        }
        return null;
    }
}

function awesomeLeaderboardFormatPlaytime(?int $minutes, string $lang): string
{
    if ($minutes === null || $minutes <= 0) {
        return '0';
    }

    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;

    if ($hours > 0) {
        return $lang === 'ru' || $lang === 'uk'
            ? sprintf('%d ч. %02d мин.', $hours, $mins)
            : sprintf('%dh %02dm', $hours, $mins);
    }

    return $lang === 'ru' || $lang === 'uk'
        ? sprintf('%d мин.', $mins)
        : sprintf('%dm', $mins);
}

function awesomeLeaderboardCurrentLang(array $config): string
{
    global $currentLang;
    $lang = is_string($currentLang ?? null) ? $currentLang : (string)($config['lang'] ?? 'en');
    return $lang !== '' ? $lang : 'en';
}

function awesomeLeaderboardPremierTier(float $score): int
{
    if ($score >= 30000) return 6;
    if ($score >= 25000) return 5;
    if ($score >= 20000) return 4;
    if ($score >= 15000) return 3;
    if ($score >= 10000) return 2;
    if ($score >= 5000) return 1;
    return 0;
}

function awesomeLeaderboardRankImagePath(string $pack, string $customFolder, int $rank, float $score = 0): string
{
    $rank = max(0, $rank);
    $imageRank = $pack === 'premier' ? awesomeLeaderboardPremierTier($score) : $rank;
    if ($pack === 'custom' && $customFolder !== '') {
        $folder = preg_replace('/[^a-zA-Z0-9_\\/-]/', '', trim($customFolder, '/'));
        if ($folder !== '') {
            foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
                $candidate = ROOT_DIR . '/modules/leaderboard/assets/img/ranks/' . $folder . '/' . $imageRank . '.' . $ext;
                if (is_file($candidate)) {
                    return '/modules/leaderboard/assets/img/ranks/' . $folder . '/' . $imageRank . '.' . $ext;
                }
            }
        }
    }

    $folder = $pack === 'premier' ? 'premier' : 'classic';
    foreach (['svg', 'png', 'webp', 'jpg'] as $ext) {
        $candidate = ROOT_DIR . '/modules/leaderboard/assets/img/ranks/' . $folder . '/' . $imageRank . '.' . $ext;
        if (is_file($candidate)) {
            return '/modules/leaderboard/assets/img/ranks/' . $folder . '/' . $imageRank . '.' . $ext;
        }
    }

    return '';
}

function awesomeLeaderboardSteamSummaries(array $config, array $steamIds): array
{
    $steamIds = array_values(array_filter(array_unique(array_map(static function ($id) {
        return function_exists('profileNormalizeSteamId64')
            ? profileNormalizeSteamId64((string)$id)
            : preg_replace('/[^0-9]/', '', (string)$id);
    }, $steamIds))));
    if (!$steamIds) {
        return [];
    }

    $apiKey = trim((string)(getenv('AWESOME_STEAM_API_KEY') ?: ($config['STEAMAPIKEY'] ?? '')));
    if ($apiKey === '') {
        return [];
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);
    $url = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?key='
        . rawurlencode($apiKey)
        . '&steamids='
        . rawurlencode(implode(',', $steamIds));
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false || $raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    $players = $decoded['response']['players'] ?? [];
    if (!is_array($players)) {
        return [];
    }

    $result = [];
    foreach ($players as $player) {
        $steamId = (string)($player['steamid'] ?? '');
        if ($steamId === '') {
            continue;
        }
        $result[$steamId] = [
            'avatar' => sanitizeHttpImageUrl((string)($player['avatarfull'] ?? $player['avatarmedium'] ?? $player['avatar'] ?? '')),
            'name' => sanitizePlayerDisplayText((string)($player['personaname'] ?? ''), 128),
        ];
    }

    return $result;
}

function awesomeLeaderboardFetch(array $config, string $modeId, string $period, int $limit = 25, int $page = 1): array
{
    $empty = [
        'ok' => false,
        'message' => 'Leaderboard is unavailable.',
        'mode' => null,
        'rows' => [],
        'period' => $period,
        'total_players' => 0,
        'current_page' => 1,
        'total_pages' => 1,
        'per_page' => $limit,
    ];

    $mode = awesomeLeaderboardModeById($config, $modeId);
    if (!$mode) {
        $modes = awesomeLeaderboardModes($config);
        if (!$modes) {
            $empty['message'] = 'No LevelRanks modes with tags were found.';
            return $empty;
        }
        $mode = $modes[0];
    }

    $pdo = awesomeLeaderboardPdo($mode['profile']);
    if (!$pdo) {
        $empty['message'] = 'LevelRanks database connection failed.';
        $empty['mode'] = $mode;
        return $empty;
    }

    try {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($mode['profile']['table'] ?? 'lvl_base')) ?: 'lvl_base';
        $columnsRows = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
        $columns = array_values(array_filter(array_map(static fn($row) => (string)($row['Field'] ?? ''), $columnsRows)));
        if (!$columns) {
            $empty['message'] = 'Leaderboard table has no readable columns.';
            $empty['mode'] = $mode;
            return $empty;
        }

        $steamColumn = profilePickColumn($columns, ['steam', 'steamid', 'steam_id', 'steamid64', 'auth', 'account_id']);
        $nameColumn = profilePickColumn($columns, ['name', 'nickname', 'player_name']);
        $scoreColumn = profilePickColumn($columns, ['value', 'points', 'score', 'rankpoints', 'exp', 'experience']);
        $rankColumn = profilePickColumn($columns, ['rank', 'lvl', 'level']);
        $killsColumn = profilePickColumn($columns, ['kills', 'kill']);
        $deathsColumn = profilePickColumn($columns, ['deaths', 'death']);
        $headshotsColumn = profilePickColumn($columns, ['headshots', 'headshot', 'hs']);
        $shotsColumn = profilePickColumn($columns, ['shots', 'shot']);
        $hitsColumn = profilePickColumn($columns, ['hits', 'hit']);
        $lastColumn = profilePickColumn($columns, ['lastconnect', 'last_connection', 'last_seen']);
        $playtimeColumn = profilePickColumn($columns, ['playtime_minutes', 'minutes', 'playtime', 'connection_time', 'connected', 'time', 'played_time']);

        if ($steamColumn === '' || $nameColumn === '' || $scoreColumn === '') {
            $empty['message'] = 'Required LevelRanks columns were not found.';
            $empty['mode'] = $mode;
            return $empty;
        }

        $where = '';
        if ($period === 'month' && $lastColumn !== '') {
            $monthStart = strtotime(date('Y-m-01 00:00:00'));
            $where = " WHERE `{$lastColumn}` >= " . (int)$monthStart;
        }

        $totalPlayers = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`{$where}")->fetchColumn();
        $limit = max(10, min(100, $limit));
        $page = max(1, $page);
        $totalPages = max(1, (int)ceil($totalPlayers / max(1, $limit)));
        $page = min($page, $totalPages);
        $offset = max(0, ($page - 1) * $limit);
        $stmt = $pdo->query("SELECT * FROM `{$table}`{$where} ORDER BY `{$scoreColumn}` DESC LIMIT {$offset}, {$limit}");
        $rows = $stmt ? $stmt->fetchAll() : [];

        $lbConfig = awesomeLeaderboardConfig($config);
        $steamIds = [];
        foreach ($rows as $row) {
        $steamIds[] = (string)($row[$steamColumn] ?? '');
        }
        $summaries = awesomeLeaderboardSteamSummaries($config, $steamIds);
        $resultRows = [];
        foreach ($rows as $index => $row) {
            $kills = (int)($killsColumn !== '' ? ($row[$killsColumn] ?? 0) : 0);
            $deaths = (int)($deathsColumn !== '' ? ($row[$deathsColumn] ?? 0) : 0);
            $headshots = (int)($headshotsColumn !== '' ? ($row[$headshotsColumn] ?? 0) : 0);
            $shots = (int)($shotsColumn !== '' ? ($row[$shotsColumn] ?? 0) : 0);
            $hits = (int)($hitsColumn !== '' ? ($row[$hitsColumn] ?? 0) : 0);
            $playtimeRaw = $playtimeColumn !== '' ? ($row[$playtimeColumn] ?? null) : null;
            $isMinuteColumn = $playtimeColumn !== '' && stripos($playtimeColumn, 'minute') !== false;
            $playtimeMinutes = ($playtimeRaw !== null && $playtimeRaw !== '') ? ($isMinuteColumn ? (int)$playtimeRaw : (int)round(((int)$playtimeRaw) / 60)) : null;
            $rankValue = (int)($rankColumn !== '' ? ($row[$rankColumn] ?? 0) : 0);
            $scoreValue = (float)($row[$scoreColumn] ?? 0);
            $rawSteamId = (string)($row[$steamColumn] ?? '');
            $steamId = function_exists('profileNormalizeSteamId64') ? profileNormalizeSteamId64($rawSteamId) : preg_replace('/[^0-9]/', '', $rawSteamId);
            $rankImage = awesomeLeaderboardRankImagePath((string)$lbConfig['rank_icon_pack'], (string)$lbConfig['custom_rank_folder'], $rankValue, $scoreValue);
            $summary = $summaries[$steamId] ?? [];
            $playerName = trim((string)($summary['name'] ?? '')) !== '' ? (string)$summary['name'] : (string)($row[$nameColumn] ?? 'Player');

            $resultRows[] = [
                'place' => $offset + $index + 1,
                'name' => $playerName,
                'steamid' => $steamId,
                'profile_url' => '/' . awesomeLeaderboardCurrentLang($config) . '/profile?steamid=' . urlencode($steamId),
                'avatar' => (string)($summary['avatar'] ?? ''),
                'kills' => $kills,
                'hs_percent' => $kills > 0 ? round(($headshots / $kills) * 100, 1) : 0,
                'kd' => $deaths > 0 ? round($kills / $deaths, 2) : (float)$kills,
                'playtime_minutes' => $playtimeMinutes,
                'playtime_label' => awesomeLeaderboardFormatPlaytime($playtimeMinutes, awesomeLeaderboardCurrentLang($config)),
                'rank' => $rankValue,
                'rank_image' => $rankImage,
                'score' => round($scoreValue, 2),
                'accuracy' => $shots > 0 ? round(($hits / $shots) * 100, 1) : 0,
            ];
        }

        return [
            'ok' => true,
            'message' => '',
            'mode' => $mode,
            'rows' => $resultRows,
            'period' => $period,
            'total_players' => $totalPlayers,
            'current_page' => $page,
            'total_pages' => $totalPages,
            'per_page' => $limit,
        ];
    } catch (Throwable $e) {
        if (function_exists('awesomeLog')) {
            awesomeLog('warning', 'Leaderboard fetch failed', ['error' => $e->getMessage(), 'mode' => $modeId]);
        }
        $empty['message'] = 'Leaderboard data is temporarily unavailable.';
        $empty['mode'] = $mode;
        return $empty;
    }
}
