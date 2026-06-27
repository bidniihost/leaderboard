<?php
/**
 * Database connection using PDO (PHP 8.1+)
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */

function getDb(array $config): PDO
{
    $db = $config['DB'];
    $key = md5(json_encode([
        'host' => $db['host'] ?? '',
        'port' => $db['port'] ?? 3306,
        'database' => $db['database'] ?? '',
        'user' => $db['user'] ?? '',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    static $pool = [];

    if (isset($pool[$key]) && $pool[$key] instanceof PDO) {
        return $pool[$key];
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $db['host'],
        $db['port'] ?? 3306,
        $db['database']
    );

    $pool[$key] = new PDO($dsn, $db['user'], $db['password'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pool[$key];
}
