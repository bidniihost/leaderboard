<?php
/**
 * Admin runtime helpers: logs, tracked users, bans, and dashboard stats.
 */
require_once ROOT_DIR . '/src/profile_runtime.php';

function awesomeDataDir(): string
{
    $dir = ROOT_DIR . '/data/admin';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function awesomeReadJsonFile(string $file, array $default = []): array
{
    if (!is_file($file)) {
        return $default;
    }
    $raw = file_get_contents($file);
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : $default;
}

function awesomeWriteJsonFile(string $file, array $data): bool
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return writeJsonFileAtomic($file, $data);
}

function awesomeStringLimit(string $value, int $limit): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit);
    }
    return substr($value, 0, $limit);
}

function awesomeClientIp(): string
{
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $trustProxy = filter_var((string)(getenv('AWESOME_TRUST_PROXY') ?: ''), FILTER_VALIDATE_BOOLEAN);
    $candidates = $trustProxy
        ? [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
            explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0] ?? '',
            $remote,
        ]
        : [$remote];

    foreach ($candidates as $ip) {
        $ip = trim((string)$ip);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }

    return 'unknown';
}

function awesomeVisitorCookie(): string
{
    $cookieName = 'awesome_vid';
    $id = (string)($_COOKIE[$cookieName] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) {
        try {
            $id = bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $id = md5(uniqid('awesome', true));
        }
        if (!headers_sent()) {
            setcookie($cookieName, $id, [
                'expires' => time() + 31536000,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE[$cookieName] = $id;
    }
    return $id;
}

function awesomeSanitizeLogContext(array $context): array
{
    $sensitiveKeys = ['password', 'pass', 'secret', 'token', 'api_key', 'apikey', 'rcon', 'authorization', 'cookie'];
    foreach ($context as $key => $value) {
        $normalizedKey = strtolower((string)$key);
        if (in_array($normalizedKey, $sensitiveKeys, true) || preg_match('/(?:password|secret|token|api.?key|rcon|authorization|cookie)/i', $normalizedKey)) {
            $context[$key] = '[redacted]';
        } elseif (is_array($value)) {
            $context[$key] = awesomeSanitizeLogContext($value);
        }
    }

    if (isset($context['file']) && is_string($context['file'])) {
        $file = str_replace('\\', '/', $context['file']);
        $root = str_replace('\\', '/', ROOT_DIR);
        if (strpos($file, $root) === 0) {
            $file = ltrim(substr($file, strlen($root)), '/');
        } else {
            $file = basename($file);
        }
        $context['file'] = $file;
    }
    return $context;
}

function awesomeLog(string $level, string $message, array $context = []): void
{
    $level = strtolower($level);
    $allowed = ['debug', 'info', 'warning', 'error', 'critical'];
    if (!in_array($level, $allowed, true)) {
        $level = 'info';
    }

    $context = awesomeSanitizeLogContext($context);
    $entry = [
        'id' => date('YmdHis') . '-' . substr(md5((string)microtime(true) . $message), 0, 8),
        'time' => date('Y-m-d H:i:s'),
        'level' => $level,
        'channel' => awesomeDetectLogChannel($level, $message, $context),
        'message' => $message,
        'ip' => awesomeClientIp(),
        'path' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
        'context' => $context,
    ];

    $file = awesomeDataDir() . '/logs.json';
    $logs = awesomeReadJsonFile($file, []);
    array_unshift($logs, $entry);
    $logs = array_slice($logs, 0, 500);
    awesomeWriteJsonFile($file, $logs);

    if (in_array($level, ['error', 'critical'], true)) {
        $line = '[' . $entry['time'] . '] ' . strtoupper($level) . ': ' . $message . ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        @file_put_contents(ROOT_DIR . '/runtime-error.log', $line, FILE_APPEND | LOCK_EX);
    }
}

function awesomeLogThrottled(string $level, string $message, array $context = [], int $intervalSeconds = 300): void
{
    $cutoff = time() - max(1, $intervalSeconds);
    foreach (array_slice(awesomeReadJsonFile(awesomeDataDir() . '/logs.json', []), 0, 100) as $entry) {
        if ((string)($entry['message'] ?? '') !== $message) {
            continue;
        }
        $entryTime = strtotime((string)($entry['time'] ?? '')) ?: 0;
        if ($entryTime >= $cutoff) {
            return;
        }
    }
    awesomeLog($level, $message, $context);
}

function awesomeDetectLogChannel(string $level, string $message, array $context = []): string
{
    $messageLc = strtolower($message);
    $path = strtolower((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));

    if (!empty($context['provider']) || strpos($path, '/payments') !== false || strpos($messageLc, 'payment') !== false || strpos($messageLc, 'balance') !== false) {
        return 'payments';
    }
    if (strpos($path, '/api/auth/') === 0 || strpos($messageLc, 'steam user signed in') !== false || strpos($messageLc, 'signed out') !== false || strpos($messageLc, 'login') !== false || strpos($messageLc, 'auth') !== false) {
        return 'auth';
    }
    if (strpos($path, '/admin') === 0 || !empty($context['admin'])) {
        return 'admin';
    }
    if (in_array($level, ['error', 'critical'], true)) {
        return 'errors';
    }
    return 'system';
}

function awesomeRegisterRuntimeLogging(): void
{
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        if (stripos($message, 'Cannot modify header information') !== false) {
            return false;
        }
        $level = in_array($severity, [E_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR], true) ? 'error' : 'warning';
        awesomeLog($level, $message, ['file' => $file, 'line' => $line, 'severity' => $severity]);
        return false;
    });
}

function awesomeGetLogs(int $limit = 250): array
{
    $logs = awesomeReadJsonFile(awesomeDataDir() . '/logs.json', []);
    $runtimePath = ROOT_DIR . '/runtime-error.log';
    if (is_file($runtimePath)) {
        $lines = file($runtimePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $lines = array_slice(array_reverse($lines), 0, 80);
        foreach ($lines as $i => $line) {
            $logs[] = [
                'id' => 'runtime-' . $i,
                'time' => '',
                'level' => stripos($line, 'fatal') !== false || stripos($line, 'critical') !== false ? 'critical' : 'error',
                'channel' => 'errors',
                'message' => $line,
                'ip' => '',
                'path' => 'runtime-error.log',
                'context' => [],
            ];
        }
    }
    return array_slice($logs, 0, $limit);
}

function awesomeClearLogs(): void
{
    awesomeWriteJsonFile(awesomeDataDir() . '/logs.json', []);
    @file_put_contents(ROOT_DIR . '/runtime-error.log', '', LOCK_EX);
}

function awesomeTrackVisitor(?array $user): void
{
    $visitorId = awesomeVisitorCookie();
    if (!$user || empty($user['steamid'])) {
        return;
    }

    $file = awesomeDataDir() . '/users.json';
    $users = awesomeReadJsonFile($file, []);
    $steamId = (string)$user['steamid'];
    $now = date('Y-m-d H:i:s');
    $existing = $users[$steamId] ?? [];
    $config = $GLOBALS['config'] ?? [];
    $refreshInterval = max(0, (int)($config['steam_profile_refresh_seconds'] ?? 259200));
    $syncedAt = isset($existing['steam_synced_at']) ? strtotime((string)$existing['steam_synced_at']) : 0;
    $shouldRefreshSteam = $refreshInterval > 0 && ($syncedAt <= 0 || (time() - $syncedAt) >= $refreshInterval);

    if ($shouldRefreshSteam) {
        $summary = profileFetchSteamSummary($config, $steamId, $user, (string)($GLOBALS['currentLang'] ?? ($config['lang'] ?? 'en')));
        if (!empty($summary['personaname'])) {
            $user['displayName'] = sanitizePlayerDisplayText((string)$summary['personaname'], 128);
            $user['personaname'] = sanitizePlayerDisplayText((string)$summary['personaname'], 128);
        }
        foreach (['avatar', 'avatarmedium', 'avatarfull', 'profileurl'] as $field) {
            if (!empty($summary[$field])) {
                $user[$field] = (string)$summary[$field];
            }
        }
        if (isset($_SESSION['steam_user']) && is_array($_SESSION['steam_user']) && (string)($_SESSION['steam_user']['steamid'] ?? '') === $steamId) {
            $_SESSION['steam_user'] = array_merge($_SESSION['steam_user'], [
                'displayName' => (string)($user['displayName'] ?? $_SESSION['steam_user']['displayName'] ?? ''),
                'personaname' => (string)($user['personaname'] ?? $_SESSION['steam_user']['personaname'] ?? ''),
                'avatar' => (string)($user['avatar'] ?? $_SESSION['steam_user']['avatar'] ?? ''),
                'avatarmedium' => (string)($user['avatarmedium'] ?? $_SESSION['steam_user']['avatarmedium'] ?? ''),
                'avatarfull' => (string)($user['avatarfull'] ?? $_SESSION['steam_user']['avatarfull'] ?? ''),
                'profileurl' => (string)($user['profileurl'] ?? $_SESSION['steam_user']['profileurl'] ?? ''),
            ]);
        }
    }

    $users[$steamId] = array_merge($existing, [
        'steamid' => $steamId,
        'displayName' => sanitizePlayerDisplayText((string)($user['displayName'] ?? $user['personaname'] ?? 'Unknown'), 128),
        'avatar' => sanitizeHttpImageUrl((string)($user['avatarmedium'] ?? $user['avatar'] ?? '')),
        'profileurl' => sanitizeSteamCommunityUrl((string)($user['profileurl'] ?? ('https://steamcommunity.com/profiles/' . $steamId))),
        'ip' => awesomeClientIp(),
        'cookie' => $visitorId,
        'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
        'first_seen' => $existing['first_seen'] ?? $now,
        'last_seen' => $now,
        'visits' => (int)($existing['visits'] ?? 0) + 1,
        'is_banned' => !empty($existing['is_banned']),
        'ban_reason' => (string)($existing['ban_reason'] ?? ''),
        'banned_at' => (string)($existing['banned_at'] ?? ''),
        'steam_synced_at' => $shouldRefreshSteam ? $now : (string)($existing['steam_synced_at'] ?? ''),
    ]);

    awesomeWriteJsonFile($file, $users);
}

function awesomeTrackTraffic(?array $user): void
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (strpos($path, '/api/') === 0) {
        return;
    }

    $trafficFile = awesomeDataDir() . '/traffic.json';
    $traffic = awesomeReadJsonFile($trafficFile, [
        'hourly' => [],
        'daily' => [],
    ]);

    $hourKey = date('Y-m-d H:00');
    $dayKey = date('Y-m-d');
    $visitorId = awesomeVisitorCookie();
    $steamId = (string)($user['steamid'] ?? '');

    foreach (['hourly' => 72, 'daily' => 60] as $bucket => $keep) {
        if (!is_array($traffic[$bucket] ?? null)) {
            $traffic[$bucket] = [];
        }
        if (count($traffic[$bucket]) > $keep) {
            $traffic[$bucket] = array_slice($traffic[$bucket], -$keep, null, true);
        }
    }

    if (!isset($traffic['hourly'][$hourKey])) {
        $traffic['hourly'][$hourKey] = ['hits' => 0, 'visitors' => [], 'users' => []];
    }
    if (!isset($traffic['daily'][$dayKey])) {
        $traffic['daily'][$dayKey] = ['hits' => 0, 'visitors' => [], 'users' => []];
    }

    $traffic['hourly'][$hourKey]['hits']++;
    $traffic['daily'][$dayKey]['hits']++;
    $traffic['hourly'][$hourKey]['visitors'][$visitorId] = true;
    $traffic['daily'][$dayKey]['visitors'][$visitorId] = true;
    if ($steamId !== '') {
        $traffic['hourly'][$hourKey]['users'][$steamId] = true;
        $traffic['daily'][$dayKey]['users'][$steamId] = true;
    }

    awesomeWriteJsonFile($trafficFile, $traffic);
}

function awesomeTrafficSummary(): array
{
    $traffic = awesomeReadJsonFile(awesomeDataDir() . '/traffic.json', ['hourly' => [], 'daily' => []]);
    $hourly = is_array($traffic['hourly'] ?? null) ? $traffic['hourly'] : [];
    $daily = is_array($traffic['daily'] ?? null) ? $traffic['daily'] : [];

    ksort($hourly);
    ksort($daily);

    $normalize = static function (array $bucket): array {
        return [
            'hits' => (int)($bucket['hits'] ?? 0),
            'visitors' => is_array($bucket['visitors'] ?? null) ? count($bucket['visitors']) : (int)($bucket['visitors'] ?? 0),
            'users' => is_array($bucket['users'] ?? null) ? count($bucket['users']) : (int)($bucket['users'] ?? 0),
        ];
    };

    $lastHours = array_slice($hourly, -24, null, true);
    $lastDays = array_slice($daily, -14, null, true);

    $sumHits = static function (array $items): int {
        $sum = 0;
        foreach ($items as $item) {
            $sum += (int)($item['hits'] ?? 0);
        }
        return $sum;
    };

    $recent1 = array_slice($lastHours, -1, null, true);
    $recent3 = array_slice($lastHours, -3, null, true);
    $recent6 = array_slice($lastHours, -6, null, true);
    $recent24 = $lastHours;

    return [
        'hourly_labels' => array_keys($lastHours),
        'hourly_hits' => array_map(static fn($item) => $normalize($item)['hits'], $lastHours),
        'hourly_visitors' => array_map(static fn($item) => $normalize($item)['visitors'], $lastHours),
        'daily_labels' => array_keys($lastDays),
        'daily_hits' => array_map(static fn($item) => $normalize($item)['hits'], $lastDays),
        'daily_visitors' => array_map(static fn($item) => $normalize($item)['visitors'], $lastDays),
        'totals' => [
            '1h' => $sumHits(array_map($normalize, $recent1)),
            '3h' => $sumHits(array_map($normalize, $recent3)),
            '6h' => $sumHits(array_map($normalize, $recent6)),
            '24h' => $sumHits(array_map($normalize, $recent24)),
            'peak_hour' => !empty($lastHours) ? max(array_map(static fn($item) => $normalize($item)['hits'], $lastHours)) : 0,
            'peak_day' => !empty($lastDays) ? max(array_map(static fn($item) => $normalize($item)['hits'], $lastDays)) : 0,
        ],
    ];
}

function awesomeGetUsers(): array
{
    $users = array_values(awesomeReadJsonFile(awesomeDataDir() . '/users.json', []));
    $users = array_map('awesomeDecorateUser', $users);
    usort($users, static function (array $a, array $b): int {
        return strcmp((string)($b['last_seen'] ?? ''), (string)($a['last_seen'] ?? ''));
    });
    return $users;
}

function awesomeRolesFile(): string
{
    return awesomeDataDir() . '/roles.json';
}

function awesomeUserTagsFile(): string
{
    return awesomeDataDir() . '/user-tags.json';
}

function awesomeGetRoles(): array
{
    $roles = awesomeReadJsonFile(awesomeRolesFile(), []);
    if (!is_array($roles)) {
        return [];
    }

    usort($roles, static function (array $a, array $b): int {
        return strcmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    });

    return array_values(array_filter($roles, static fn($role) => is_array($role) && !empty($role['id'])));
}

function awesomeSaveRole(array $payload): array
{
    $roles = awesomeGetRoles();
    $id = preg_replace('/[^a-z0-9_-]/i', '', (string)($payload['id'] ?? ''));
    $name = sanitizeUserText((string)($payload['name'] ?? ''), 64);
    $tagText = sanitizeUserText((string)($payload['tag_text'] ?? ''), 64);
    $iconUrl = sanitizeHttpImageUrl((string)($payload['icon_url'] ?? ''));

    if ($name === '' || $tagText === '') {
        throw new InvalidArgumentException('Role name and tag text are required');
    }

    if ($id === '') {
        $id = 'role_' . substr(md5($name . microtime(true)), 0, 10);
    }

    $role = [
        'id' => $id,
        'name' => $name,
        'tag_text' => $tagText,
        'icon_url' => awesomeStringLimit($iconUrl, 500),
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    $updated = false;
    foreach ($roles as $index => $existingRole) {
        if ((string)($existingRole['id'] ?? '') === $id) {
            $role['created_at'] = (string)($existingRole['created_at'] ?? $role['updated_at']);
            $roles[$index] = $role;
            $updated = true;
            break;
        }
    }

    if (!$updated) {
        $role['created_at'] = $role['updated_at'];
        $roles[] = $role;
    }

    awesomeWriteJsonFile(awesomeRolesFile(), array_values($roles));
    return $role;
}

function awesomeDeleteRole(string $roleId): bool
{
    $roleId = preg_replace('/[^a-z0-9_-]/i', '', $roleId);
    if ($roleId === '') {
        return false;
    }

    $roles = array_values(array_filter(awesomeGetRoles(), static fn($role) => (string)($role['id'] ?? '') !== $roleId));
    awesomeWriteJsonFile(awesomeRolesFile(), $roles);

    $tags = awesomeReadJsonFile(awesomeUserTagsFile(), []);
    foreach ($tags as $steamId => $tag) {
        if ((string)($tag['role_id'] ?? '') === $roleId) {
            $tags[$steamId]['role_id'] = '';
            $tags[$steamId]['updated_at'] = date('Y-m-d H:i:s');
        }
    }
    awesomeWriteJsonFile(awesomeUserTagsFile(), $tags);
    return true;
}

function awesomeGetUserTagAssignment(string $steamId): array
{
    $steamId = preg_replace('/[^0-9]/', '', $steamId);
    if ($steamId === '') {
        return [];
    }

    $tags = awesomeReadJsonFile(awesomeUserTagsFile(), []);
    return is_array($tags[$steamId] ?? null) ? $tags[$steamId] : [];
}

function awesomeSetUserTagAssignment(string $steamId, array $payload): array
{
    $steamId = preg_replace('/[^0-9]/', '', $steamId);
    if ($steamId === '') {
        throw new InvalidArgumentException('SteamID is required');
    }

    $roleId = preg_replace('/[^a-z0-9_-]/i', '', (string)($payload['role_id'] ?? ''));
    $customText = sanitizeUserText((string)($payload['custom_text'] ?? ''), 64);
    $customIcon = sanitizeHttpImageUrl((string)($payload['custom_icon'] ?? ''));

    if ($roleId === '' && $customText === '') {
        $tags = awesomeReadJsonFile(awesomeUserTagsFile(), []);
        unset($tags[$steamId]);
        awesomeWriteJsonFile(awesomeUserTagsFile(), $tags);
        return [];
    }

    $assignment = [
        'steamid' => $steamId,
        'role_id' => $roleId,
        'custom_text' => awesomeStringLimit($customText, 64),
        'custom_icon' => awesomeStringLimit($customIcon, 500),
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    $tags = awesomeReadJsonFile(awesomeUserTagsFile(), []);
    $tags[$steamId] = $assignment;
    awesomeWriteJsonFile(awesomeUserTagsFile(), $tags);
    return $assignment;
}

function awesomeResolveUserTag(?array $user): ?array
{
    $steamId = preg_replace('/[^0-9]/', '', (string)($user['steamid'] ?? ''));
    if ($steamId === '') {
        return null;
    }

    $assignment = awesomeGetUserTagAssignment($steamId);
    if (!$assignment) {
        return null;
    }

    $roleMap = [];
    foreach (awesomeGetRoles() as $role) {
        $roleMap[(string)$role['id']] = $role;
    }

    $resolved = [
        'role_id' => (string)($assignment['role_id'] ?? ''),
        'text' => '',
        'icon_url' => '',
        'source' => 'custom',
    ];

    $roleId = (string)($assignment['role_id'] ?? '');
    if ($roleId !== '' && !empty($roleMap[$roleId])) {
        $role = $roleMap[$roleId];
        $resolved['text'] = (string)($role['tag_text'] ?? '');
        $resolved['icon_url'] = (string)($role['icon_url'] ?? '');
        $resolved['source'] = 'role';
        $resolved['role_name'] = (string)($role['name'] ?? '');
    }

    if (!empty($assignment['custom_text'])) {
        $resolved['text'] = (string)$assignment['custom_text'];
        $resolved['source'] = $roleId !== '' ? 'role+custom' : 'custom';
    }

    if (!empty($assignment['custom_icon'])) {
        $resolved['icon_url'] = (string)$assignment['custom_icon'];
    }

    if ($resolved['text'] === '' && $resolved['icon_url'] === '') {
        return null;
    }

    return $resolved;
}

function awesomeDecorateUser(array $user): array
{
    $user['custom_tag'] = awesomeResolveUserTag($user);
    return $user;
}

function awesomeDecorateSessionUser(): ?array
{
    if (!isset($_SESSION['steam_user']) || !is_array($_SESSION['steam_user'])) {
        return null;
    }

    $_SESSION['steam_user'] = awesomeDecorateUser($_SESSION['steam_user']);
    return $_SESSION['steam_user'];
}

function awesomeSetUserBan(string $steamId, bool $banned, string $reason = '', string $admin = ''): bool
{
    $file = awesomeDataDir() . '/users.json';
    $users = awesomeReadJsonFile($file, []);
    if (empty($users[$steamId])) {
        return false;
    }

    $users[$steamId]['is_banned'] = $banned;
    $users[$steamId]['ban_reason'] = $banned ? $reason : '';
    $users[$steamId]['banned_at'] = $banned ? date('Y-m-d H:i:s') : '';
    $users[$steamId]['banned_by'] = $banned ? $admin : '';
    awesomeWriteJsonFile($file, $users);

    $banFile = awesomeDataDir() . '/bans.json';
    $bans = awesomeReadJsonFile($banFile, []);
    $user = $users[$steamId];
    if ($banned) {
        $bans[$steamId] = [
            'steamid' => $steamId,
            'ip' => (string)($user['ip'] ?? ''),
            'cookie' => (string)($user['cookie'] ?? ''),
            'reason' => $reason,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by' => $admin,
        ];
        awesomeLog('warning', 'User banned from website', ['steamid' => $steamId, 'reason' => $reason]);
    } else {
        unset($bans[$steamId]);
        awesomeLog('info', 'User unbanned from website', ['steamid' => $steamId]);
    }
    awesomeWriteJsonFile($banFile, $bans);
    return true;
}

function awesomeFindActiveBan(?array $user = null): ?array
{
    global $config;
    if (is_array($user) && !empty($config['steamId']) && (string)($user['steamid'] ?? '') === (string)$config['steamId']) {
        return null;
    }

    $ip = awesomeClientIp();
    $cookie = (string)($_COOKIE['awesome_vid'] ?? '');
    $steamId = (string)($user['steamid'] ?? '');
    $bans = awesomeReadJsonFile(awesomeDataDir() . '/bans.json', []);

    foreach ($bans as $ban) {
        if ($steamId !== '' && !empty($ban['steamid']) && hash_equals((string)$ban['steamid'], $steamId)) {
            return $ban;
        }
        if ($ip !== 'unknown' && !empty($ban['ip']) && (string)$ban['ip'] === $ip) {
            return $ban;
        }
        if ($cookie !== '' && !empty($ban['cookie']) && hash_equals((string)$ban['cookie'], $cookie)) {
            return $ban;
        }
    }
    return null;
}

function awesomeBlockBannedVisitor(?array $user, string $currentLang): void
{
    $ban = awesomeFindActiveBan($user);
    if (!$ban) {
        return;
    }

    awesomeLog('warning', 'Blocked banned visitor', ['steamid' => $user['steamid'] ?? '', 'reason' => $ban['reason'] ?? '']);
    $isApi = strpos(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/api/') === 0;
    if ($isApi) {
        jsonResponse(['success' => false, 'message' => $currentLang === 'ru' ? 'Доступ заблокирован.' : 'Access blocked.'], 403);
    }

    http_response_code(403);
    $title = $currentLang === 'ru' ? 'Доступ заблокирован' : 'Access blocked';
    $reason = trim((string)($ban['reason'] ?? ''));
    echo '<!doctype html><html><head><meta charset="utf-8"><title>' . e($title) . '</title><style>body{margin:0;display:grid;place-items:center;min-height:100vh;background:#080a0f;color:#fff;font-family:Arial,sans-serif}.box{max-width:560px;padding:32px;border:1px solid rgba(255,255,255,.12);border-radius:24px;background:#141820}p{color:#aab}</style></head><body><div class="box"><h1>' . e($title) . '</h1><p>' . e($reason !== '' ? $reason : ($currentLang === 'ru' ? 'Администратор ограничил доступ к сайту.' : 'An administrator restricted access to this website.')) . '</p></div></body></html>';
    exit;
}

function awesomeAdminAllowed(array $config): bool
{
    $user = $_SESSION['steam_user'] ?? null;
    return is_array($user) && !empty($config['steamId']) && (string)$user['steamid'] === (string)$config['steamId'];
}

function awesomeAdminRequire(array $config): void
{
    if (!awesomeAdminAllowed($config)) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
}

function awesomeLevelRanksPdo(array $config): ?PDO
{
    $lr = $config['levelranks'] ?? [];
    if (empty($lr['enabled']) || empty($lr['database'])) {
        return null;
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $lr['host'] ?? '127.0.0.1', $lr['port'] ?? 3306, $lr['database']);
    return new PDO($dsn, $lr['user'] ?? $lr['username'] ?? '', $lr['password'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 3,
    ]);
}

function awesomePlayerStats(array $config): array
{
    $labels = [];
    $daily = [];
    for ($i = 13; $i >= 0; $i--) {
        $ts = strtotime('-' . $i . ' days');
        $labels[] = date('d.m', $ts);
        $daily[date('Y-m-d', $ts)] = 0;
    }

    $source = 'site_users';
    $total = 0;
    $month = 0;
    $week = 0;
    $today = 0;
    $active = 0;

    try {
        $lrPdo = awesomeLevelRanksPdo($config);
        if ($lrPdo) {
            $table = preg_replace('/[^a-zA-Z0-9_]/', '', $config['levelranks']['table'] ?? 'lvl_base');
            $columns = $lrPdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
            $columnNames = array_map(static fn($row) => (string)$row['Field'], $columns);
            $lastColumn = in_array('lastconnect', $columnNames, true) ? 'lastconnect' : (in_array('last_connection', $columnNames, true) ? 'last_connection' : '');
            $total = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            if ($lastColumn !== '') {
                $todayStart = strtotime('today');
                $weekStart = strtotime('monday this week');
                $monthStart = strtotime(date('Y-m-01 00:00:00'));
                $month = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$lastColumn}` >= {$monthStart}")->fetchColumn();
                $week = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$lastColumn}` >= {$weekStart}")->fetchColumn();
                $today = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$lastColumn}` >= {$todayStart}")->fetchColumn();
                $active = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$lastColumn}` >= " . (time() - 86400))->fetchColumn();
                foreach ($daily as $day => $_) {
                    $from = strtotime($day . ' 00:00:00');
                    $to = $from + 86400;
                    $daily[$day] = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `{$lastColumn}` >= {$from} AND `{$lastColumn}` < {$to}")->fetchColumn();
                }
            }
            $source = 'levelranks';
        }
    } catch (Throwable $e) {
        if ($e->getMessage() !== 'could not find driver') {
            awesomeLogThrottled('warning', 'LevelRanks dashboard stats failed', ['error' => $e->getMessage()], 1800);
        }
    }

    if ($source !== 'levelranks') {
        $users = awesomeGetUsers();
        $total = count($users);
        $todayStart = strtotime('today');
        $weekStart = strtotime('monday this week');
        $monthStart = strtotime(date('Y-m-01 00:00:00'));
        foreach ($users as $user) {
            $last = strtotime((string)($user['last_seen'] ?? '')) ?: 0;
            if ($last >= $monthStart) $month++;
            if ($last >= $weekStart) $week++;
            if ($last >= $todayStart) $today++;
            if ($last >= time() - 86400) $active++;
            $key = date('Y-m-d', $last ?: time());
            if (isset($daily[$key])) {
                $daily[$key]++;
            }
        }
    }

    return [
        'source' => $source,
        'total' => $total,
        'month' => $month,
        'week' => $week,
        'today' => $today,
        'active' => $active,
        'labels' => $labels,
        'daily' => array_values($daily),
        'max' => max(1, max($daily)),
    ];
}
