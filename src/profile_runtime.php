<?php
/**
 * Profile module data helpers.
 */

function profileHttpJson(string $url, int $timeout = 4): ?array
{
    $context = stream_context_create([
        'http' => [
            'timeout' => $timeout,
            'ignore_errors' => true,
            'header' => "Accept: application/json\r\nUser-Agent: AwesomeProfile/1.0\r\n",
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    if (!is_string($raw) || trim($raw) === '') {
        return null;
    }

    $json = json_decode($raw, true);
    return is_array($json) ? $json : null;
}

function profileSteamApiKey(array $config): string
{
    return trim((string)(getenv('AWESOME_STEAM_API_KEY') ?: ($config['STEAMAPIKEY'] ?? '')));
}

function profileNormalizeSteamId64(string $steamId): string
{
    $steamId = trim($steamId);
    if ($steamId === '') {
        return '';
    }

    if (preg_match('/^7656119\d{10}$/', $steamId)) {
        return $steamId;
    }

    if (preg_match('/^STEAM_[0-5]:([01]):(\d+)$/i', $steamId, $matches)) {
        $accountId = ((int)$matches[2] * 2) + (int)$matches[1];
        return (string)(76561197960265728 + $accountId);
    }

    if (preg_match('/^\[U:1:(\d+)\]$/i', $steamId, $matches)) {
        return (string)(76561197960265728 + (int)$matches[1]);
    }

    if (preg_match('/^\d+$/', $steamId)) {
        $number = (int)$steamId;
        if ($number > 0 && strlen($steamId) < 16) {
            return (string)(76561197960265728 + $number);
        }
    }

    return preg_replace('/[^0-9]/', '', $steamId);
}

function profileSteamStateLabel($state, string $lang): string
{
    $state = (int)$state;
    $ru = ['Не в сети', 'В сети', 'Занят', 'Отошел', 'Спит', 'Обмен', 'Играет'];
    $en = ['Offline', 'Online', 'Busy', 'Away', 'Snooze', 'Trade', 'Playing'];
    $labels = $lang === 'ru' ? $ru : $en;

    return $labels[$state] ?? ($lang === 'ru' ? 'Неизвестно' : 'Unknown');
}

function profileFetchSteamSummary(array $config, string $steamId, array $fallback, string $lang): array
{
    $fallbackName = sanitizePlayerDisplayText((string)($fallback['displayName'] ?? $fallback['personaname'] ?? 'Player'), 128);
    $steamId = profileNormalizeSteamId64($steamId);
    $summary = [
        'steamid' => $steamId,
        'personaname' => $fallbackName !== '' ? $fallbackName : 'Player',
        'avatar' => sanitizeHttpImageUrl((string)($fallback['avatar'] ?? '')),
        'avatarmedium' => sanitizeHttpImageUrl((string)($fallback['avatarmedium'] ?? ($fallback['avatar'] ?? ''))),
        'avatarfull' => sanitizeHttpImageUrl((string)($fallback['avatarfull'] ?? ($fallback['avatarmedium'] ?? ''))),
        'profileurl' => sanitizeSteamCommunityUrl((string)($fallback['profileurl'] ?? '')),
        'personastate' => 0,
        'state_label' => profileSteamStateLabel(0, $lang),
    ];

    $key = profileSteamApiKey($config);
    if ($key === '' || $steamId === '') {
        return $summary;
    }

    $url = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?' . http_build_query([
        'key' => $key,
        'steamids' => $steamId,
    ]);
    $data = profileHttpJson($url);
    $player = $data['response']['players'][0] ?? null;
    if (is_array($player)) {
        $summary = array_merge($summary, [
            'steamid' => $steamId,
            'personaname' => sanitizePlayerDisplayText((string)($player['personaname'] ?? $summary['personaname']), 128),
            'avatar' => sanitizeHttpImageUrl((string)($player['avatar'] ?? $summary['avatar'])),
            'avatarmedium' => sanitizeHttpImageUrl((string)($player['avatarmedium'] ?? $summary['avatarmedium'])),
            'avatarfull' => sanitizeHttpImageUrl((string)($player['avatarfull'] ?? $summary['avatarfull'])),
            'profileurl' => sanitizeSteamCommunityUrl((string)($player['profileurl'] ?? $summary['profileurl'])),
            'personastate' => (int)($player['personastate'] ?? 0),
        ]);
        $summary['state_label'] = profileSteamStateLabel($summary['personastate'] ?? 0, $lang);
    }

    return $summary;
}

function profileFetchSteamFriends(array $config, string $steamId, string $lang, int $limit = 8): array
{
    $steamId = profileNormalizeSteamId64($steamId);
    $result = [
        'available' => false,
        'message' => $lang === 'ru' ? 'Друзья Steam недоступны: профиль приватный или Steam API не ответил.' : 'Steam friends are unavailable: private profile or Steam API did not respond.',
        'items' => [],
        'total' => 0,
    ];

    $key = profileSteamApiKey($config);
    if ($key === '' || $steamId === '') {
        $result['message'] = $lang === 'ru' ? 'Steam API ключ не настроен.' : 'Steam API key is not configured.';
        return $result;
    }

    $listUrl = 'https://api.steampowered.com/ISteamUser/GetFriendList/v0001/?' . http_build_query([
        'key' => $key,
        'steamid' => $steamId,
        'relationship' => 'friend',
    ]);
    $listData = profileHttpJson($listUrl);
    $friends = $listData['friendslist']['friends'] ?? [];
    if (!is_array($friends) || empty($friends)) {
        return $result;
    }

    $result['total'] = count($friends);
    $friendIds = array_slice(array_values(array_filter(array_map(static function ($friend) {
        return is_array($friend) ? (string)($friend['steamid'] ?? '') : '';
    }, $friends))), 0, $limit);

    if (empty($friendIds)) {
        return $result;
    }

    $summaryUrl = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?' . http_build_query([
        'key' => $key,
        'steamids' => implode(',', $friendIds),
    ]);
    $summaryData = profileHttpJson($summaryUrl);
    $players = $summaryData['response']['players'] ?? [];
    if (!is_array($players)) {
        return $result;
    }

    $result['available'] = true;
    $result['message'] = '';
    foreach ($players as $player) {
        if (!is_array($player)) {
            continue;
        }
        $player['personaname'] = sanitizePlayerDisplayText((string)($player['personaname'] ?? 'Friend'), 128);
        $player['avatar'] = sanitizeHttpImageUrl((string)($player['avatar'] ?? ''));
        $player['avatarmedium'] = sanitizeHttpImageUrl((string)($player['avatarmedium'] ?? $player['avatar']));
        $player['avatarfull'] = sanitizeHttpImageUrl((string)($player['avatarfull'] ?? $player['avatarmedium']));
        $player['profileurl'] = sanitizeSteamCommunityUrl((string)($player['profileurl'] ?? ''));
        $player['state_label'] = profileSteamStateLabel($player['personastate'] ?? 0, $lang);
        $result['items'][] = $player;
    }

    return $result;
}

function profileFetchCs2Playtime(array $config, string $steamId): ?int
{
    $steamId = profileNormalizeSteamId64($steamId);
    $key = profileSteamApiKey($config);
    if ($key === '' || $steamId === '') {
        return null;
    }

    $url = 'https://api.steampowered.com/IPlayerService/GetOwnedGames/v0001/?' . http_build_query([
        'key' => $key,
        'steamid' => $steamId,
        'include_appinfo' => 0,
        'include_played_free_games' => 1,
        'appids_filter[0]' => 730,
        'format' => 'json',
    ]);
    $data = profileHttpJson($url);
    $games = $data['response']['games'] ?? [];
    if (!is_array($games) || empty($games)) {
        return null;
    }

    foreach ($games as $game) {
        if (is_array($game) && (int)($game['appid'] ?? 0) === 730) {
            return isset($game['playtime_forever']) ? (int)$game['playtime_forever'] : null;
        }
    }

    return null;
}

function profileSteamIdCandidates(string $steamId64): array
{
    $steamId64 = profileNormalizeSteamId64($steamId64);
    $candidates = [$steamId64];
    if (ctype_digit($steamId64) && strlen($steamId64) >= 16) {
        $base = 76561197960265728;
        $accountId = (int)$steamId64 - $base;
        if ($accountId > 0) {
            $candidates[] = (string)$accountId;
            $candidates[] = '[U:1:' . $accountId . ']';
            $candidates[] = 'STEAM_1:' . ($accountId % 2) . ':' . (int)floor($accountId / 2);
            $candidates[] = 'STEAM_0:' . ($accountId % 2) . ':' . (int)floor($accountId / 2);
        }
    }
    return array_values(array_unique($candidates));
}

function profilePickColumn(array $columns, array $aliases): string
{
    $map = [];
    foreach ($columns as $column) {
        $map[strtolower((string)$column)] = (string)$column;
    }
    foreach ($aliases as $alias) {
        $key = strtolower($alias);
        if (isset($map[$key])) {
            return $map[$key];
        }
    }
    return '';
}

function profileValue(array $row, array $columns, array $aliases, $default = null)
{
    $column = profilePickColumn($columns, $aliases);
    return $column !== '' && array_key_exists($column, $row) ? $row[$column] : $default;
}

function profileFormatNumber($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    return number_format((float)$value, 0, '.', ' ');
}

function profileFormatFloat($value, int $precision = 2): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    return number_format((float)$value, $precision, '.', ' ');
}

function profileFormatMinutes(?int $minutes, string $lang): string
{
    if ($minutes === null || $minutes <= 0) {
        return '-';
    }
    $hours = (int)floor($minutes / 60);
    $mins = $minutes % 60;
    if ($hours <= 0) {
        return $mins . ' ' . ($lang === 'ru' ? 'мин' : 'min');
    }
    if ($hours >= 24) {
        $days = (int)floor($hours / 24);
        $leftHours = $hours % 24;
        return $days . ' ' . ($lang === 'ru' ? 'д' : 'd') . ' ' . $leftHours . ' ' . ($lang === 'ru' ? 'ч' : 'h');
    }
    return $hours . ' ' . ($lang === 'ru' ? 'ч' : 'h') . ' ' . $mins . ' ' . ($lang === 'ru' ? 'мин' : 'min');
}

function profileFormatDateValue($value, string $lang): string
{
    if ($value === null || $value === '' || $value === 0 || $value === '0') {
        return '-';
    }
    if (is_numeric($value)) {
        $timestamp = (int)$value;
    } else {
        $timestamp = strtotime((string)$value) ?: 0;
    }
    if ($timestamp <= 0) {
        return '-';
    }
    return date($lang === 'ru' ? 'd.m.Y H:i' : 'M j, Y H:i', $timestamp);
}

function profilePercent($value, $max): int
{
    $value = (float)$value;
    $max = max(1.0, (float)$max);
    return max(0, min(100, (int)round(($value / $max) * 100)));
}

function profileFetchLevelRanksProfile(array $config, string $steamId, string $lang): array
{
    $result = [
        'enabled' => false,
        'found' => false,
        'message' => $lang === 'ru' ? 'LevelRanks не подключен.' : 'LevelRanks is not connected.',
        'stats' => [],
        'rank' => null,
        'total' => null,
        'source' => 'none',
    ];

    $lr = $config['levelranks'] ?? [];
    if (empty($lr['enabled']) || empty($lr['database'])) {
        return $result;
    }

    $result['enabled'] = true;
    try {
        $pdo = function_exists('awesomeLevelRanksPdo') ? awesomeLevelRanksPdo($config) : null;
        if (!$pdo) {
            $result['message'] = $lang === 'ru' ? 'Нет подключения к базе LevelRanks.' : 'No LevelRanks database connection.';
            return $result;
        }

        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($lr['table'] ?? 'lvl_base'));
        if ($table === '') {
            $table = 'lvl_base';
        }

        $columnsRows = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
        $columns = array_map(static function ($row) {
            return (string)($row['Field'] ?? '');
        }, $columnsRows);
        $columns = array_values(array_filter($columns));
        $steamColumn = profilePickColumn($columns, ['steam', 'steamid', 'steam_id', 'steamid64', 'auth', 'account_id']);
        if ($steamColumn === '') {
            $result['message'] = $lang === 'ru' ? 'В таблице LevelRanks не найдено поле SteamID.' : 'SteamID column was not found in LevelRanks table.';
            return $result;
        }

        $row = null;
        $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE `{$steamColumn}` = :steam LIMIT 1");
        foreach (profileSteamIdCandidates($steamId) as $candidate) {
            $stmt->execute(['steam' => $candidate]);
            $row = $stmt->fetch();
            if (is_array($row)) {
                break;
            }
        }

        $result['total'] = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        if (!is_array($row)) {
            $result['message'] = $lang === 'ru' ? 'Игрок пока не найден в LevelRanks.' : 'Player is not in LevelRanks yet.';
            return $result;
        }

        $scoreColumn = profilePickColumn($columns, ['value', 'points', 'score', 'rankpoints', 'exp', 'experience']);
        $score = $scoreColumn !== '' ? (float)$row[$scoreColumn] : 0.0;
        if ($scoreColumn !== '') {
            $stmtRank = $pdo->prepare("SELECT COUNT(*) + 1 FROM `{$table}` WHERE `{$scoreColumn}` > :score");
            $stmtRank->execute(['score' => $score]);
            $result['rank'] = (int)$stmtRank->fetchColumn();
        }

        $kills = (int)profileValue($row, $columns, ['kills', 'kill'], 0);
        $deaths = (int)profileValue($row, $columns, ['deaths', 'death'], 0);
        $assists = (int)profileValue($row, $columns, ['assists', 'assist'], 0);
        $headshots = (int)profileValue($row, $columns, ['headshots', 'headshot', 'hs'], 0);
        $shots = (int)profileValue($row, $columns, ['shots', 'shot'], 0);
        $hits = (int)profileValue($row, $columns, ['hits', 'hit'], 0);
        $playtimeColumn = profilePickColumn($columns, ['playtime_minutes', 'minutes', 'playtime', 'connection_time', 'connected', 'time', 'played_time']);
        $playtimeRaw = $playtimeColumn !== '' ? ($row[$playtimeColumn] ?? null) : null;
        $playtimeMinutes = null;
        if ($playtimeRaw !== null && $playtimeRaw !== '') {
            $isMinuteColumn = stripos($playtimeColumn, 'minute') !== false;
            $playtimeMinutes = $isMinuteColumn ? (int)$playtimeRaw : (int)round(((int)$playtimeRaw) / 60);
        }

        $result['found'] = true;
        $result['message'] = '';
        $result['source'] = 'levelranks';
        $result['stats'] = [
            'name' => (string)profileValue($row, $columns, ['name', 'nickname', 'player_name'], ''),
            'score' => $score,
            'kills' => $kills,
            'deaths' => $deaths,
            'assists' => $assists,
            'headshots' => $headshots,
            'shots' => $shots,
            'hits' => $hits,
            'kd' => $deaths > 0 ? $kills / $deaths : $kills,
            'hs_percent' => $kills > 0 ? ($headshots / $kills) * 100 : 0,
            'accuracy' => $shots > 0 ? ($hits / $shots) * 100 : 0,
            'playtime_minutes' => $playtimeMinutes,
            'last_seen' => profileFormatDateValue(profileValue($row, $columns, ['lastconnect', 'last_connection', 'last_seen'], null), $lang),
        ];
    } catch (Throwable $e) {
        $result['message'] = $lang === 'ru' ? 'LevelRanks временно недоступен.' : 'LevelRanks is temporarily unavailable.';
        if (function_exists('awesomeLog')) {
            awesomeLog('warning', 'Profile LevelRanks lookup failed', ['error' => $e->getMessage()]);
        }
    }

    return $result;
}
