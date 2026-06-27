<?php
/**
 * Admin System database helpers.
 * Keeps cs2-admin_system integration isolated so future modules can reuse one connection contract.
 */

function awesomeAdminSystemConfig(array $config): array
{
    $db = $config['adminsystem'] ?? [];
    return [
        'enabled' => !empty($db['enabled']),
        'host' => (string)($db['host'] ?? 'localhost'),
        'port' => (int)($db['port'] ?? 3306),
        'database' => (string)($db['database'] ?? ''),
        'user' => (string)($db['user'] ?? ''),
        'password' => (string)($db['password'] ?? ''),
        'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($db['prefix'] ?? 'as_')) ?: 'as_',
    ];
}

function awesomeAdminSystemEnabled(array $config): bool
{
    $db = awesomeAdminSystemConfig($config);
    return $db['enabled'] && $db['database'] !== '';
}

function awesomeAdminSystemPdo(array $config): ?PDO
{
    $db = awesomeAdminSystemConfig($config);
    if (!$db['enabled'] || $db['database'] === '') {
        return null;
    }

    $key = md5(json_encode([
        'host' => $db['host'],
        'port' => $db['port'],
        'database' => $db['database'],
        'user' => $db['user'],
        'prefix' => $db['prefix'],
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

function awesomeAdminSystemTable(array $config, string $table): string
{
    $db = awesomeAdminSystemConfig($config);
    $tableName = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    return $db['prefix'] . $tableName;
}

function awesomeAdminSystemModuleTable(array $config, string $moduleKey, string $table): string
{
    $moduleKey = preg_replace('/[^a-zA-Z0-9_]/', '', $moduleKey);
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    return awesomeAdminSystemTable($config, $moduleKey . '_' . $table);
}
