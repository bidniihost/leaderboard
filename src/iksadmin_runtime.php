<?php
/**
 * IksAdmin database helpers.
 */

function awesomeIksAdminConfig(array $config, string $type = 'iksadmin'): array
{
    $db = $config[$type] ?? [];
    return [
        'enabled' => !empty($db['enabled']),
        'host' => (string)($db['host'] ?? 'localhost'),
        'port' => (int)($db['port'] ?? 3306),
        'database' => (string)($db['database'] ?? ''),
        'user' => (string)($db['user'] ?? ''),
        'password' => (string)($db['password'] ?? ''),
        'label' => (string)($db['label'] ?? ''),
        'tag' => (string)($db['tag'] ?? ''),
    ];
}

function awesomeIksAdminEnabled(array $config, string $type = 'iksadmin'): bool
{
    $db = awesomeIksAdminConfig($config, $type);
    return $db['enabled'] && $db['database'] !== '';
}

function awesomeIksAdminPdo(array $config, string $type = 'iksadmin'): ?PDO
{
    $db = awesomeIksAdminConfig($config, $type);
    if (!$db['enabled'] || $db['database'] === '') {
        return null;
    }

    $key = md5(json_encode([
        'type' => $type,
        'host' => $db['host'],
        'port' => $db['port'],
        'database' => $db['database'],
        'user' => $db['user'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    static $pool = [];

    if (isset($pool[$key]) && $pool[$key] instanceof PDO) {
        return $pool[$key];
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $db['host'],
        $db['port'],
        $db['database']
    );

    $pool[$key] = new PDO($dsn, $db['user'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 4,
    ]);

    return $pool[$key];
}
