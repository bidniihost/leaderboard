<?php
/**
 * Site Settings Database Management
 * Stores navbar, footer, site settings in database
 */

function getSiteDb(array $config): PDO
{
    $db = $config['siteDB'] ?? $config['DB'] ?? [];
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
        $db['host'] ?? 'localhost',
        $db['port'] ?? 3306,
        $db['database'] ?? ''
    );

    $pool[$key] = new PDO($dsn, $db['user'] ?? '', $db['password'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pool[$key];
}

function initSiteDatabase(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `site_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(255) NOT NULL UNIQUE,
            `setting_value` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `navbar_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `path` VARCHAR(255) NOT NULL,
            `sort` INT DEFAULT 0,
            `icon` VARCHAR(255) DEFAULT '',
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `footer_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `path` VARCHAR(255) NOT NULL,
            `sort` INT DEFAULT 0,
            `icon` VARCHAR(255) DEFAULT '',
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `footer_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(255) NOT NULL UNIQUE,
            `setting_value` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `template_blocks` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `block_id` VARCHAR(255) NOT NULL UNIQUE,
            `block_order` INT DEFAULT 0,
            `is_visible` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `information_blocks` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `block_type` VARCHAR(50) NOT NULL,
            `content` TEXT,
            `level` VARCHAR(10) DEFAULT 'h2',
            `url` VARCHAR(500) DEFAULT '',
            `style` VARCHAR(255) DEFAULT '',
            `sort` INT DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `servers` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `ip` VARCHAR(255) NOT NULL,
            `port` INT DEFAULT 27015,
            `rcon` VARCHAR(255) DEFAULT '',
            `vip_sid` INT DEFAULT 1,
            `punishment_sid` INT DEFAULT 1,
            `mode` VARCHAR(64) DEFAULT 'PUBLIC',
            `tag` VARCHAR(64) DEFAULT '',
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    ensureSiteColumn($pdo, 'servers', 'mode', "VARCHAR(64) DEFAULT 'PUBLIC'");
    ensureSiteColumn($pdo, 'servers', 'tag', "VARCHAR(64) DEFAULT ''");
    ensureSiteColumn($pdo, 'servers', 'vip_sid', "INT DEFAULT 1");
    ensureSiteColumn($pdo, 'servers', 'punishment_sid', "INT DEFAULT 1");
}

function ensureSiteColumn(PDO $pdo, string $table, string $column, string $definition): void
{
    try {
        $tableSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $columnSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
        if ($tableSafe === '' || $columnSafe === '') {
            return;
        }
        $stmt = $pdo->query("SHOW COLUMNS FROM `$tableSafe` LIKE " . $pdo->quote($columnSafe));
        if (!$stmt || !$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$tableSafe` ADD COLUMN `$columnSafe` $definition");
        }
    } catch (Throwable $e) {
        error_log('Failed to ensure site DB column ' . $table . '.' . $column . ': ' . $e->getMessage());
    }
}

function getSiteSetting(PDO $pdo, string $key, $default = null)
{
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = :key");
    $stmt->execute(['key' => $key]);
    $result = $stmt->fetchColumn();
    return $result !== false ? $result : $default;
}

function setSiteSetting(PDO $pdo, string $key, $value): void
{
    $stmt = $pdo->prepare("
        INSERT INTO site_settings (setting_key, setting_value) 
        VALUES (:key, :value)
        ON DUPLICATE KEY UPDATE setting_value = :value
    ");
    $stmt->execute(['key' => $key, 'value' => $value]);
}

function getNavbarItems(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM navbar_items WHERE is_active = 1 ORDER BY sort ASC");
    return $stmt->fetchAll();
}

function saveNavbarItems(PDO $pdo, array $items): void
{
    $pdo->exec("DELETE FROM navbar_items");
    
    $stmt = $pdo->prepare("INSERT INTO navbar_items (name, path, sort, icon) VALUES (:name, :path, :sort, :icon)");
    foreach ($items as $item) {
        $stmt->execute([
            'name' => $item['name'] ?? '',
            'path' => $item['path'] ?? '',
            'sort' => $item['sort'] ?? 0,
            'icon' => $item['icon'] ?? ''
        ]);
    }
}

function getFooterItems(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM footer_items WHERE is_active = 1 ORDER BY sort ASC");
    return $stmt->fetchAll();
}

function saveFooterItems(PDO $pdo, array $items): void
{
    $pdo->exec("DELETE FROM footer_items");
    
    $stmt = $pdo->prepare("INSERT INTO footer_items (name, path, sort, icon) VALUES (:name, :path, :sort, :icon)");
    foreach ($items as $item) {
        $stmt->execute([
            'name' => $item['name'] ?? '',
            'path' => $item['path'] ?? '',
            'sort' => $item['sort'] ?? 0,
            'icon' => $item['icon'] ?? ''
        ]);
    }
}

function getFooterSettings(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM footer_settings");
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    foreach (['social', 'links', 'groups'] as $jsonKey) {
        if (isset($settings[$jsonKey]) && is_string($settings[$jsonKey])) {
            $decoded = json_decode($settings[$jsonKey], true);
            if (is_array($decoded)) {
                $settings[$jsonKey] = $decoded;
            }
        }
    }
    return $settings;
}

function saveFooterSettings(PDO $pdo, array $settings): void
{
    $stmt = $pdo->prepare("
        INSERT INTO footer_settings (setting_key, setting_value) 
        VALUES (:key, :value)
        ON DUPLICATE KEY UPDATE setting_value = :value
    ");
    foreach ($settings as $key => $value) {
        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $stmt->execute(['key' => $key, 'value' => (string)$value]);
    }
}

function getTemplateBlocks(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM template_blocks ORDER BY block_order ASC");
    return $stmt->fetchAll();
}

function saveTemplateBlocks(PDO $pdo, array $blocks): void
{
    $pdo->exec("DELETE FROM template_blocks");
    
    $stmt = $pdo->prepare("INSERT INTO template_blocks (block_id, block_order, is_visible) VALUES (:id, :order, :visible)");
    foreach ($blocks as $block) {
        $stmt->execute([
            'id' => $block['id'] ?? '',
            'order' => $block['order'] ?? 0,
            'visible' => $block['visible'] ? 1 : 0
        ]);
    }
}

function getInformationBlocks(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM information_blocks WHERE is_active = 1 ORDER BY sort ASC");
    return $stmt->fetchAll();
}

function saveInformationBlocks(PDO $pdo, array $blocks): void
{
    $pdo->exec("DELETE FROM information_blocks");
    
    $stmt = $pdo->prepare("INSERT INTO information_blocks (block_type, content, level, url, style, sort) VALUES (:type, :content, :level, :url, :style, :sort)");
    foreach ($blocks as $block) {
        $stmt->execute([
            'type' => $block['type'] ?? 'text',
            'content' => $block['content'] ?? '',
            'level' => $block['level'] ?? 'h2',
            'url' => $block['url'] ?? '',
            'style' => $block['style'] ?? '',
            'sort' => $block['sort'] ?? 0
        ]);
    }
}

function getServers(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT * FROM servers WHERE is_active = 1 ORDER BY id ASC");
    return $stmt->fetchAll();
}

function saveServers(PDO $pdo, array $servers): void
{
    $pdo->exec("DELETE FROM servers");
    
    $stmt = $pdo->prepare("INSERT INTO servers (name, ip, port, rcon, vip_sid, punishment_sid, mode, tag) VALUES (:name, :ip, :port, :rcon, :vip_sid, :punishment_sid, :mode, :tag)");
    foreach ($servers as $server) {
        $stmt->execute([
            'name' => $server['name'] ?? '',
            'ip' => $server['ip'] ?? '',
            'port' => $server['port'] ?? 27015,
            'rcon' => $server['rcon'] ?? '',
            'vip_sid' => max(1, (int)($server['vip_sid'] ?? 1)),
            'punishment_sid' => max(1, (int)($server['punishment_sid'] ?? 1)),
            'mode' => normalizeServerMode($server['mode'] ?? 'PUBLIC'),
            'tag' => trim((string)($server['tag'] ?? '')),
        ]);
    }
}

function addServer(PDO $pdo, string $name, string $ip, int $port, string $rcon = '', int $vipSid = 1, int $punishmentSid = 1, string $mode = 'PUBLIC', string $tag = ''): void
{
    $stmt = $pdo->prepare("INSERT INTO servers (name, ip, port, rcon, vip_sid, punishment_sid, mode, tag) VALUES (:name, :ip, :port, :rcon, :vip_sid, :punishment_sid, :mode, :tag)");
    $stmt->execute([
        'name' => $name,
        'ip' => $ip,
        'port' => $port,
        'rcon' => $rcon,
        'vip_sid' => max(1, $vipSid),
        'punishment_sid' => max(1, $punishmentSid),
        'mode' => normalizeServerMode($mode),
        'tag' => trim($tag),
    ]);
}

function updateServer(PDO $pdo, int $id, string $name, string $ip, int $port, string $rcon = '', int $vipSid = 1, int $punishmentSid = 1, string $mode = 'PUBLIC', string $tag = ''): void
{
    $stmt = $pdo->prepare("
        UPDATE servers
        SET name = :name,
            ip = :ip,
            port = :port,
            rcon = :rcon,
            vip_sid = :vip_sid,
            punishment_sid = :punishment_sid,
            mode = :mode,
            tag = :tag
        WHERE id = :id
    ");
    $stmt->execute([
        'id' => $id,
        'name' => $name,
        'ip' => $ip,
        'port' => $port,
        'rcon' => $rcon,
        'vip_sid' => max(1, $vipSid),
        'punishment_sid' => max(1, $punishmentSid),
        'mode' => normalizeServerMode($mode),
        'tag' => trim($tag),
    ]);
}

function removeServer(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare("DELETE FROM servers WHERE id = :id");
    $stmt->execute(['id' => $id]);
}

function normalizeServerMode(string $mode): string
{
    $mode = strtoupper(trim($mode));
    return $mode !== '' ? substr($mode, 0, 64) : 'PUBLIC';
}
