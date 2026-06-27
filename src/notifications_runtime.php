<?php
/**
 * Lightweight notification runtime for user-facing modules.
 *
 * Modules can call createNotification($pdo, $userId, ...). The storage stays
 * generic so future shop/order modules can reuse it without schema changes.
 */

function initNotificationsDatabase(PDO $pdo): void
{
    static $initialized = [];

    $key = spl_object_hash($pdo);
    if (isset($initialized[$key])) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `user_id` VARCHAR(64) NOT NULL,
            `module` VARCHAR(64) NOT NULL DEFAULT 'system',
            `type` VARCHAR(32) NOT NULL DEFAULT 'info',
            `title` VARCHAR(255) NOT NULL,
            `message` TEXT,
            `payload` TEXT NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
            INDEX `idx_notifications_module` (`module`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $initialized[$key] = true;
}

function createNotification(
    PDO $pdo,
    string $userId,
    string $module,
    string $type,
    string $title,
    string $message = '',
    array $payload = []
): bool {
    if ($userId === '' || $title === '') {
        return false;
    }

    initNotificationsDatabase($pdo);
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, module, type, title, message, payload)
        VALUES (:user_id, :module, :type, :title, :message, :payload)
    ");

    return $stmt->execute([
        'user_id' => $userId,
        'module' => preg_replace('/[^a-zA-Z0-9_-]/', '', $module) ?: 'system',
        'type' => preg_replace('/[^a-zA-Z0-9_-]/', '', $type) ?: 'info',
        'title' => substr($title, 0, 255),
        'message' => $message,
        'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
}

function getUserNotifications(PDO $pdo, string $userId, int $limit = 20): array
{
    initNotificationsDatabase($pdo);
    $limit = max(1, min(50, $limit));
    $stmt = $pdo->prepare("
        SELECT id, module, type, title, message, payload, is_read, created_at
        FROM notifications
        WHERE user_id = :user_id
        ORDER BY created_at DESC
        LIMIT $limit
    ");
    $stmt->execute(['user_id' => $userId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($items as &$item) {
        $item['payload'] = $item['payload'] ? (json_decode($item['payload'], true) ?: []) : [];
        $item['is_read'] = (bool)$item['is_read'];
    }
    unset($item);
    return $items;
}

function getUnreadNotificationsCount(PDO $pdo, string $userId): int
{
    initNotificationsDatabase($pdo);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0");
    $stmt->execute(['user_id' => $userId]);
    return (int)$stmt->fetchColumn();
}

function markNotificationRead(PDO $pdo, string $userId, int $id): bool
{
    initNotificationsDatabase($pdo);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id");
    return $stmt->execute(['id' => $id, 'user_id' => $userId]);
}

function markAllNotificationsRead(PDO $pdo, string $userId): bool
{
    initNotificationsDatabase($pdo);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0");
    return $stmt->execute(['user_id' => $userId]);
}
