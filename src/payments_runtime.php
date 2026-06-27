<?php
/**
 * Payments & Currencies Runtime Module
 * Handles database tables, currency conversion, payment methods, promocodes and transaction logic.
 */

require_once ROOT_DIR . '/src/webhook_runtime.php';

function getPaymentsPdo(array $config): PDO
{
    $db = $config['siteDB'] ?? $config['DB'] ?? null;
    if (!is_array($db) || empty($db['host']) || empty($db['database']) || empty($db['user'])) {
        throw new RuntimeException('Payments database is not configured');
    }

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
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pool[$key];
}

function initPaymentsDatabase(PDO $pdo): void
{
    // 1. Users table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` VARCHAR(32) PRIMARY KEY,
            `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 2. Currencies table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `currencies` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `code` VARCHAR(10) NOT NULL UNIQUE,
            `rate_to_base` DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
            `auto_update` TINYINT(1) NOT NULL DEFAULT 0,
            `markup_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 3. Payment methods table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payment_methods` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `icon` VARCHAR(255) DEFAULT '',
            `currency_id` INT NOT NULL,
            `fee_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `min_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `max_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payment_method_currencies` (
            `payment_method_id` INT NOT NULL,
            `currency_id` INT NOT NULL,
            PRIMARY KEY (`payment_method_id`, `currency_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 4. Promocodes table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `promocodes` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `code` VARCHAR(50) NOT NULL UNIQUE,
            `bonus_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `bonus_flat` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `min_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `is_public` TINYINT(1) NOT NULL DEFAULT 0,
            `max_activations` INT NOT NULL DEFAULT 0,
            `used_activations` INT NOT NULL DEFAULT 0,
            `expires_at` TIMESTAMP NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 5. Transactions table (logs & history)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `transactions` (
            `id` VARCHAR(64) PRIMARY KEY,
            `user_id` VARCHAR(32) NOT NULL,
            `payment_method_id` INT NOT NULL,
            `amount` DECIMAL(15,2) NOT NULL,
            `currency_code` VARCHAR(10) NOT NULL,
            `converted_amount` DECIMAL(15,2) NOT NULL,
            `fee_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `promo_code` VARCHAR(50) DEFAULT NULL,
            `promo_bonus` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `final_yu` DECIMAL(15,2) NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 6. Ready sums table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `ready_sums` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `amount` INT NOT NULL,
            `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
            `sort_order` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 7. Payment System Info table for help dialog
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `payment_settings` (
            `setting_key` VARCHAR(255) PRIMARY KEY,
            `setting_value` TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // 8. Currency rates change history table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `currency_rate_history` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `currency_code` VARCHAR(10) NOT NULL,
            `old_rate` DECIMAL(12,6) NOT NULL,
            `new_rate` DECIMAL(12,6) NOT NULL,
            `updated_by` VARCHAR(128) NOT NULL DEFAULT 'system',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    ensurePaymentColumn($pdo, 'currencies', 'updated_at', "`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    ensurePaymentColumn($pdo, 'payment_methods', 'updated_at', "`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    ensurePaymentColumn($pdo, 'payment_methods', 'provider', "`provider` VARCHAR(64) NOT NULL DEFAULT 'manual'");
    ensurePaymentColumn($pdo, 'payment_methods', 'limit_currency_label', "`limit_currency_label` VARCHAR(24) DEFAULT NULL");
    ensurePaymentColumn($pdo, 'promocodes', 'is_public', "`is_public` TINYINT(1) NOT NULL DEFAULT 0 AFTER `min_amount`");
    ensurePaymentColumn($pdo, 'transactions', 'updated_at', "`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    ensurePaymentColumn($pdo, 'transactions', 'external_invoice_id', "`external_invoice_id` VARCHAR(128) DEFAULT NULL");
    ensurePaymentColumn($pdo, 'transactions', 'payment_url', "`payment_url` TEXT NULL");
    ensurePaymentColumn($pdo, 'transactions', 'provider_payload', "`provider_payload` TEXT NULL");
    ensurePaymentColumn($pdo, 'currency_rate_history', 'created_at', "`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

    $defaultSettings = [
        'base_currency_name' => 'Yoom',
        'base_currency_symbol' => 'Yu',
        'usd_to_yu_base_rate' => '40.000000',
        'system_markup_percent' => '10.00',
        'info_instructions' => '<h3>Deposit instructions</h3><p>Choose a payment method, check the commission, enter a promo code if you have one, and continue to payment.</p>',
        'aifo_enabled' => '0',
        'aifo_shop_id' => '',
        'aifo_secret_key' => '',
        'aifo_checkout_base' => 'https://aifo.pro/pay',
        'aifo_ref_url' => 'https://aifo.pro/account/register?ref=47',
        'anypay_enabled' => '0',
        'anypay_api_id' => '',
        'anypay_api_key' => '',
        'anypay_project_id' => '',
        'anypay_secret_key' => '',
        'payment_success_webhook_url' => '',
        'payment_success_webhook_role_id' => '',
    ];
    $stmtSeedSetting = $pdo->prepare("INSERT IGNORE INTO `payment_settings` (`setting_key`, `setting_value`) VALUES (:key, :value)");
    foreach ($defaultSettings as $settingKey => $settingValue) {
        $stmtSeedSetting->execute(['key' => $settingKey, 'value' => $settingValue]);
    }

    // Populate initial currencies if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM `currencies`");
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO `currencies` (`name`, `code`, `rate_to_base`, `auto_update`, `markup_percent`) VALUES 
            ('Ukrainian Hryvnia', 'UAH', '1.000000', 0, '0.00'),
            ('Russian Ruble', 'RUB', '0.500000', 0, '0.00'),
            ('US Dollar', 'USD', '40.000000', 1, '0.00'),
            ('Euro', 'EUR', '43.500000', 1, '0.00')
        ");
    }

    // Populate initial ready sums if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM `ready_sums`");
    if ((int)$stmt->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO `ready_sums` (`amount`, `is_popular`, `sort_order`) VALUES 
            (500, 0, 0),
            (1000, 1, 1),
            (2500, 0, 2),
            (5000, 0, 3)
        ");
    }

    if (getPaymentSetting($pdo, 'payment_methods_reset_20260527_force_clean_2', '0') !== '1') {
        try {
            $pdo->exec("SET FOREIGN_KEY_CHECKS=0");
            $pdo->exec("DELETE FROM `transactions`");
            $pdo->exec("DELETE FROM `payment_methods`");

            $uahId = $pdo->query("SELECT id FROM `currencies` WHERE `code` = 'UAH' LIMIT 1")->fetchColumn();
            if (!$uahId) {
                $stmt = $pdo->prepare("INSERT INTO `currencies` (`name`, `code`, `rate_to_base`, `auto_update`, `markup_percent`) VALUES ('Ukrainian Hryvnia', 'UAH', 1.000000, 0, 0.00)");
                $stmt->execute();
                $uahId = $pdo->lastInsertId();
            }

            $stmt = $pdo->prepare("
                INSERT INTO `payment_methods`
                    (`name`, `icon`, `currency_id`, `fee_percent`, `min_amount`, `max_amount`, `is_active`, `provider`)
                VALUES
                    ('AIFO.PRO', 'fa-solid fa-building-columns', :currency_id, 2.00, 10.00, 50000.00, 0, 'aifo')
            ");
            $stmt->execute(['currency_id' => $uahId]);
            syncPaymentMethodCurrencies($pdo, (int)$pdo->lastInsertId(), [$uahId]);
            $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

            setPaymentSetting($pdo, 'payment_methods_reset_20260527_force_clean_2', '1');
            setPaymentSetting($pdo, 'aifo_enabled', '0');
        } catch (Throwable $e) {
            try {
                $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
            } catch (Throwable $ignored) {
            }
            if (function_exists('awesomeLog')) {
                awesomeLog('error', 'Payment methods cleanup failed: ' . $e->getMessage());
            }
        }
    }

    $methodRows = $pdo->query("SELECT `id`, `currency_id` FROM `payment_methods`")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($methodRows as $methodRow) {
        $methodId = (int)($methodRow['id'] ?? 0);
        $currencyId = (int)($methodRow['currency_id'] ?? 0);
        if ($methodId > 0 && $currencyId > 0) {
            getPaymentMethodCurrencyIds($pdo, $methodId);
        }
    }
}

function syncPaymentMethodCurrencies(PDO $pdo, int $paymentMethodId, array $currencyIds): void
{
    $currencyIds = array_values(array_unique(array_filter(array_map('intval', $currencyIds))));
    if ($paymentMethodId <= 0) {
        return;
    }

    $pdo->prepare("DELETE FROM `payment_method_currencies` WHERE `payment_method_id` = :id")->execute(['id' => $paymentMethodId]);

    if (empty($currencyIds)) {
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO `payment_method_currencies` (`payment_method_id`, `currency_id`) VALUES (:payment_method_id, :currency_id)");
    foreach ($currencyIds as $currencyId) {
        $stmt->execute([
            'payment_method_id' => $paymentMethodId,
            'currency_id' => $currencyId,
        ]);
    }
}

function getPaymentMethodCurrencyIds(PDO $pdo, int $paymentMethodId): array
{
    if ($paymentMethodId <= 0) {
        return [];
    }

    $stmt = $pdo->prepare("SELECT `currency_id` FROM `payment_method_currencies` WHERE `payment_method_id` = :id ORDER BY `currency_id` ASC");
    $stmt->execute(['id' => $paymentMethodId]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    if (empty($ids)) {
        $fallbackStmt = $pdo->prepare("SELECT `currency_id` FROM `payment_methods` WHERE `id` = :id LIMIT 1");
        $fallbackStmt->execute(['id' => $paymentMethodId]);
        $fallbackId = (int)($fallbackStmt->fetchColumn() ?: 0);
        if ($fallbackId > 0) {
            $ids = [$fallbackId];
            syncPaymentMethodCurrencies($pdo, $paymentMethodId, $ids);
        }
    }

    return $ids;
}

function paymentMethodSupportsCurrency(PDO $pdo, int $paymentMethodId, int $currencyId): bool
{
    return in_array($currencyId, getPaymentMethodCurrencyIds($pdo, $paymentMethodId), true);
}

function ensurePaymentColumn(PDO $pdo, string $table, string $column, string $definition): void
{
    $tableSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $columnSafe = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    if ($tableSafe === '' || $columnSafe === '') {
        return;
    }
    $stmt = $pdo->query("SHOW COLUMNS FROM `$tableSafe` LIKE " . $pdo->quote($columnSafe));
    if (!$stmt || !$stmt->fetch()) {
        $pdo->exec("ALTER TABLE `$tableSafe` ADD COLUMN $definition");
    }
}

// User helper
function getUserBalance(PDO $pdo, string $steamId): float
{
    $stmt = $pdo->prepare("SELECT `balance` FROM `users` WHERE `id` = :id");
    $stmt->execute(['id' => $steamId]);
    $val = $stmt->fetchColumn();
    if ($val === false) {
        // Create user with 0 balance
        $stmt2 = $pdo->prepare("INSERT INTO `users` (`id`, `balance`) VALUES (:id, 0.00)");
        $stmt2->execute(['id' => $steamId]);
        return 0.00;
    }
    return (float)$val;
}

function updateUserBalance(PDO $pdo, string $steamId, float $amount): bool
{
    // Ensure user exists
    getUserBalance($pdo, $steamId);
    $stmt = $pdo->prepare("UPDATE `users` SET `balance` = `balance` + :amount WHERE `id` = :id");
    return $stmt->execute(['amount' => $amount, 'id' => $steamId]);
}

// Payment Settings
function getPaymentSetting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT `setting_value` FROM `payment_settings` WHERE `setting_key` = :key");
    $stmt->execute(['key' => $key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

function setPaymentSetting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare("INSERT INTO `payment_settings` (`setting_key`, `setting_value`) VALUES (:key, :value) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
    $stmt->execute(['key' => $key, 'value' => $value]);
}

function getPaymentSettingsMap(PDO $pdo, array $keys): array
{
    if (empty($keys)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM payment_settings WHERE setting_key IN ($placeholders)");
    $stmt->execute(array_values($keys));
    $values = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $values[$row['setting_key']] = $row['setting_value'];
    }
    return $values;
}

function awesomePaymentMethodWebhookLabel(PDO $pdo, array $tx, array $context = []): string
{
    $label = trim((string)($context['provider_name'] ?? $context['payment_name'] ?? ''));
    if ($label !== '') {
        return $label;
    }

    $methodId = (int)($tx['payment_method_id'] ?? 0);
    if ($methodId <= 0) {
        return trim((string)($context['provider'] ?? 'Manual top-up')) ?: 'Manual top-up';
    }

    static $cache = [];
    if (!isset($cache[$methodId])) {
        $stmt = $pdo->prepare("SELECT name, provider FROM payment_methods WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $methodId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $cache[$methodId] = trim((string)($row['name'] ?? $row['provider'] ?? ''));
    }

    return $cache[$methodId] !== '' ? $cache[$methodId] : (trim((string)($context['provider'] ?? 'Manual top-up')) ?: 'Manual top-up');
}

function awesomeSendPaymentSuccessWebhook(PDO $pdo, array $tx, array $context = []): void
{
    $settings = getPaymentSettingsMap($pdo, ['payment_success_webhook_url', 'payment_success_webhook_role_id']);
    $url = awesomeWebhookNormalizeUrl((string)($settings['payment_success_webhook_url'] ?? ''));
    if ($url === '') {
        return;
    }

    $roleId = awesomeWebhookNormalizeRoleId((string)($settings['payment_success_webhook_role_id'] ?? ''));
    $providerLabel = awesomePaymentMethodWebhookLabel($pdo, $tx, $context);
    $steamId = trim((string)($tx['user_id'] ?? ''));
    $amount = number_format((float)($tx['amount'] ?? 0), 2, '.', ' ');
    $currency = trim((string)($tx['currency_code'] ?? ''));
    $credited = number_format((float)($tx['final_yu'] ?? 0), 2, '.', ' ');
    $txId = trim((string)($tx['id'] ?? ''));
    $mode = !empty($context['manual']) ? 'manual' : 'gateway';

    $fields = array_values(array_filter([
        awesomeWebhookField('SteamID', $steamId),
        awesomeWebhookField('Provider', $providerLabel),
        awesomeWebhookField('Paid amount', trim($amount . ' ' . $currency)),
        awesomeWebhookField('Credited', $credited . ' Yu'),
        awesomeWebhookField('Transaction ID', $txId),
        awesomeWebhookField('Mode', $mode),
        awesomeWebhookField('Promo code', (string)($tx['promo_code'] ?? '')),
    ]));

    $description = !empty($context['manual'])
        ? 'Balance was credited manually by an administrator.'
        : 'A successful balance top-up was credited to the user.';

    awesomeSendDiscordWebhookMessage($url, 'Balance top-up credited', $fields, $roleId, [
        'description' => $description,
        'color' => 5763719,
        'footer' => 'Awesome Local · Payments',
    ]);
}

function aifoAmount(float $amount): string
{
    return number_format($amount, 2, '.', '');
}

function aifoSettlementCurrencyCode(): string
{
    return 'UAH';
}

function anypaySettlementCurrencyCode(): string
{
    return 'RUB';
}

function anypayApiId(PDO $pdo): string
{
    return trim(getPaymentSetting($pdo, 'anypay_api_id', ''));
}

function anypayApiKey(PDO $pdo): string
{
    $apiKey = trim(getPaymentSetting($pdo, 'anypay_api_key', ''));
    if ($apiKey !== '') {
        return $apiKey;
    }

    return trim(getPaymentSetting($pdo, 'anypay_secret_key', ''));
}

function anypayNotificationTrustedIps(): array
{
    return [
        '185.162.128.38',
        '185.162.128.39',
        '185.162.128.88',
    ];
}

function anypayIsTrustedNotificationIp(?string $ip = null): bool
{
    $remoteIp = trim((string)($ip ?? ($_SERVER['REMOTE_ADDR'] ?? '')));
    return $remoteIp !== '' && in_array($remoteIp, anypayNotificationTrustedIps(), true);
}

function anypayNotificationSha256Sign(string $currency, string $amount, string $payId, string $merchantId, string $status, string $secretKey): string
{
    return hash('sha256', implode(':', [$currency, $amount, $payId, $merchantId, $status, $secretKey]));
}

function anypayNotificationMd5Sign(string $currency, string $amount, string $payId, string $merchantId, string $secretKey): string
{
    return md5(implode(':', [strtoupper($currency), $amount, $secretKey, $merchantId, $payId]));
}

function anypayNotificationLegacyMd5Sign(string $merchantId, string $amount, string $payId, string $secretKey): string
{
    return md5(implode(':', [$merchantId, $amount, $payId, $secretKey]));
}

function anypayNumericPayId(string $transactionId): string
{
    $hash = substr(hash('sha256', $transactionId), 0, 12);
    $number = sprintf('%u', hexdec($hash));
    return substr(preg_replace('/\D+/', '', $number), 0, 15) ?: (string)random_int(100000, 999999999);
}

function anypayApiSign(PDO $pdo, string $scope, array $parts): string
{
    return hash('sha256', $scope . anypayApiId($pdo) . implode('', array_map('strval', $parts)) . anypayApiKey($pdo));
}

function anypayApiRequest(PDO $pdo, string $endpoint, array $params): ?array
{
    $apiId = anypayApiId($pdo);
    $apiKey = anypayApiKey($pdo);
    if ($apiId === '' || $apiKey === '') {
        return null;
    }

    $url = 'https://anypay.io/api/' . trim($endpoint, '/') . '/' . rawurlencode($apiId);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Accept: application/json\r\nContent-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($params),
            'timeout' => 12,
            'ignore_errors' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $context);
    if ($raw === false || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function anypayFetchBalance(PDO $pdo): ?array
{
    return anypayApiRequest($pdo, 'balance', [
        'sign' => anypayApiSign($pdo, 'balance', []),
    ]);
}

function anypayFetchRates(PDO $pdo): ?array
{
    return anypayApiRequest($pdo, 'rates', [
        'sign' => anypayApiSign($pdo, 'rates', []),
    ]);
}

function anypayFetchCommissions(PDO $pdo, ?string $projectId = null): ?array
{
    $projectId = trim((string)($projectId ?? getPaymentSetting($pdo, 'anypay_project_id', '')));
    if ($projectId === '') {
        return null;
    }

    return anypayApiRequest($pdo, 'commissions', [
        'project_id' => $projectId,
        'sign' => anypayApiSign($pdo, 'commissions', [$projectId]),
    ]);
}

function anypayFetchPayment(PDO $pdo, string $payId): ?array
{
    $projectId = trim(getPaymentSetting($pdo, 'anypay_project_id', ''));
    if ($projectId === '' || $payId === '') {
        return null;
    }

    return anypayApiRequest($pdo, 'payments', [
        'project_id' => $projectId,
        'pay_id' => $payId,
        'sign' => anypayApiSign($pdo, 'payments', [$projectId]),
    ]);
}

function anypayExtractPaymentRow(?array $response, string $payId): ?array
{
    if (!is_array($response) || isset($response['error'])) {
        return null;
    }
    $payments = $response['result']['payments'] ?? null;
    if (!is_array($payments)) {
        return null;
    }

    foreach ($payments as $payment) {
        if (is_array($payment) && (string)($payment['pay_id'] ?? '') === (string)$payId) {
            return $payment;
        }
    }

    return null;
}

function anypayCreatePayment(PDO $pdo, string $payId, float $amount, string $currency, string $description, string $email, string $method = 'card', string $successUrl = '', string $failUrl = '', string $lang = 'ru'): ?array
{
    $projectId = trim(getPaymentSetting($pdo, 'anypay_project_id', ''));
    if ($projectId === '') {
        return null;
    }

    $amountText = number_format($amount, 2, '.', '');
    $description = substr($description, 0, 150);
    $params = [
        'project_id' => $projectId,
        'pay_id' => $payId,
        'amount' => $amountText,
        'currency' => strtolower($currency),
        'desc' => $description,
        'email' => $email,
        'method' => $method,
        'lang' => $lang === 'en' ? 'en' : 'ru',
        'sign' => anypayApiSign($pdo, 'create-payment', [$projectId, $payId, $amountText, strtolower($currency), $description, $method]),
    ];
    if ($successUrl !== '') {
        $params['success_url'] = $successUrl;
    }
    if ($failUrl !== '') {
        $params['fail_url'] = $failUrl;
    }

    return anypayApiRequest($pdo, 'create-payment', $params);
}

function aifoApiBaseUrl(PDO $pdo): string
{
    $checkoutBase = trim(getPaymentSetting($pdo, 'aifo_checkout_base', 'https://aifo.pro/pay'));
    $parts = parse_url($checkoutBase);
    if (!is_array($parts)
        || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
        || strtolower((string)($parts['host'] ?? '')) !== 'aifo.pro'
        || !empty($parts['user'])
        || !empty($parts['pass'])
    ) {
        return 'https://aifo.pro';
    }
    return 'https://aifo.pro';
}

function normalizePaymentProviderRedirectUrl(string $url, array $allowedHosts): string
{
    $url = trim($url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $parts = parse_url($url);
    if (!is_array($parts)
        || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
        || !empty($parts['user'])
        || !empty($parts['pass'])
    ) {
        return '';
    }
    $host = strtolower((string)($parts['host'] ?? ''));
    $port = (int)($parts['port'] ?? 443);
    $allowedHosts = array_map(static fn($item): string => strtolower(trim((string)$item)), $allowedHosts);
    if ($host === '' || $port !== 443 || !in_array($host, $allowedHosts, true)) {
        return '';
    }
    return $url;
}

function aifoBuildHmacSignature(string $method, string $path, int $timestamp, string $nonce, array $params, string $secretKey): string
{
    foreach (['sign', 'signature', 'timestamp', 'nonce', 'idempotency_key', 'aifo_signature', 'aifo_timestamp', 'aifo_nonce'] as $field) {
        unset($params[$field]);
    }
    ksort($params);
    $canonical = http_build_query($params, '', '&');
    $base = strtoupper($method) . "\n" . $path . "\n" . $timestamp . "\n" . $nonce . "\n" . $canonical;
    return hash_hmac('sha256', $base, $secretKey);
}

function aifoApiRequest(PDO $pdo, string $method, string $path, array $params): ?array
{
    $shopId = trim(getPaymentSetting($pdo, 'aifo_shop_id', ''));
    $secret = trim(getPaymentSetting($pdo, 'aifo_secret_key', ''));
    if ($shopId === '' || $secret === '') {
        return null;
    }

    $timestamp = time();
    $nonce = bin2hex(random_bytes(16));
    $params['shop_id'] = ctype_digit($shopId) ? (int)$shopId : $shopId;
    $signature = aifoBuildHmacSignature($method, $path, $timestamp, $nonce, $params, $secret);
    $signedParams = array_merge($params, [
        'timestamp' => $timestamp,
        'nonce' => $nonce,
        'signature' => $signature,
    ]);

    $url = rtrim(aifoApiBaseUrl($pdo), '/') . $path;
    $context = null;
    if (strtoupper($method) === 'GET') {
        $url .= '?' . http_build_query($signedParams);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => strtoupper($method),
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($signedParams),
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);
    }

    $raw = @file_get_contents($url, false, $context);
    if ($raw === false || $raw === '') {
        return null;
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : null;
}

function createAifoInvoiceCheckout(PDO $pdo, string $transactionId, float $amount, string $callbackUrl = ''): ?array
{
    $params = [
        'amount' => aifoAmount($amount),
        'external_id' => $transactionId,
        'description' => 'Deposit ' . $transactionId,
    ];
    if ($callbackUrl !== '') {
        $params['callback_url'] = $callbackUrl;
    }

    $response = aifoApiRequest($pdo, 'POST', '/api/v2/invoices/create', $params);
    if (!is_array($response) || ($response['status'] ?? '') !== 'success' || empty($response['data']['payment_url'])) {
        return null;
    }

    $paymentUrl = normalizePaymentProviderRedirectUrl((string)$response['data']['payment_url'], ['aifo.pro', 'www.aifo.pro']);
    if ($paymentUrl === '') {
        return null;
    }

    return [
        'payment_url' => $paymentUrl,
        'invoice_id' => (string)($response['data']['invoice_id'] ?? ''),
        'raw' => $response,
    ];
}

function fetchAifoInvoiceStatus(PDO $pdo, string $externalId): ?array
{
    if ($externalId === '') {
        return null;
    }
    $response = aifoApiRequest($pdo, 'GET', '/api/v2/invoices/status', [
        'external_id' => $externalId,
    ]);
    return is_array($response) ? $response : null;
}

function fetchAifoInvoiceStatusByInvoiceId(PDO $pdo, string $invoiceId): ?array
{
    if ($invoiceId === '') {
        return null;
    }
    $response = aifoApiRequest($pdo, 'GET', '/api/v2/invoices/status', [
        'invoice_id' => $invoiceId,
    ]);
    return is_array($response) ? $response : null;
}

function fetchAifoTransactionStatus(PDO $pdo, array $tx): ?array
{
    $externalInvoiceId = trim((string)($tx['external_invoice_id'] ?? ''));
    $transactionId = trim((string)($tx['id'] ?? ''));

    $checks = [];
    if ($externalInvoiceId !== '') {
        // AIFO direct checkout can create a paid invoice whose external_id equals the first invoice id.
        $checks[] = ['external', $externalInvoiceId];
    }
    if ($externalInvoiceId !== '' && ctype_digit($externalInvoiceId)) {
        $checks[] = ['invoice', $externalInvoiceId];
    }
    if ($transactionId !== '') {
        $checks[] = ['external', $transactionId];
    }

    $firstSuccess = null;
    foreach ($checks as [$type, $value]) {
        $response = $type === 'invoice'
            ? fetchAifoInvoiceStatusByInvoiceId($pdo, $value)
            : fetchAifoInvoiceStatus($pdo, $value);
        if (is_array($response) && ($response['status'] ?? '') === 'success') {
            if ($firstSuccess === null) {
                $firstSuccess = $response;
            }
            if (aifoStatusIsPaidUah($response)) {
                return $response;
            }
        }
    }

    return $firstSuccess;
}

function aifoStatusIsPaidUah(?array $statusResponse): bool
{
    if (!is_array($statusResponse) || ($statusResponse['status'] ?? '') !== 'success') {
        return false;
    }
    $data = is_array($statusResponse['data'] ?? null) ? $statusResponse['data'] : [];
    $statusText = strtolower((string)($data['status_text'] ?? ''));
    $currency = strtoupper((string)($data['currency'] ?? $data['provider_currency'] ?? $data['settlement_currency'] ?? ''));
    return $statusText === 'paid' && $currency === aifoSettlementCurrencyCode();
}

function buildAifoPaymentUrl(PDO $pdo, string $transactionId, float $amount): ?string
{
    $shopId = trim(getPaymentSetting($pdo, 'aifo_shop_id', ''));
    $secret = trim(getPaymentSetting($pdo, 'aifo_secret_key', ''));
    $checkoutSetting = trim(getPaymentSetting($pdo, 'aifo_checkout_base', 'https://aifo.pro/pay'));
    $checkoutParts = parse_url($checkoutSetting);
    $checkoutBase = is_array($checkoutParts)
        && strtolower((string)($checkoutParts['scheme'] ?? '')) === 'https'
        && strtolower((string)($checkoutParts['host'] ?? '')) === 'aifo.pro'
        && empty($checkoutParts['user'])
        && empty($checkoutParts['pass'])
        ? rtrim($checkoutSetting, '/')
        : 'https://aifo.pro/pay';
    if ($shopId === '' || $secret === '') {
        return null;
    }

    $amountText = aifoAmount($amount);
    $sign = hash('sha256', $shopId . ':' . $amountText . ':' . $secret . ':' . $transactionId);
    return $checkoutBase . '?' . http_build_query([
        'shop_id' => $shopId,
        'pay_id' => $transactionId,
        'amount' => $amountText,
        'sign' => $sign,
    ]);
}

function verifyAifoSignature(PDO $pdo, string $invoice, string $amount, string $signature): bool
{
    $shopId = trim(getPaymentSetting($pdo, 'aifo_shop_id', ''));
    $secret = trim(getPaymentSetting($pdo, 'aifo_secret_key', ''));
    if ($shopId === '' || $secret === '' || $invoice === '' || $signature === '') {
        return false;
    }
    $expected = hash('sha256', $shopId . ':' . aifoAmount((float)$amount) . ':' . $secret . ':' . $invoice);
    return hash_equals($expected, $signature);
}

function claimTransactionPromo(PDO $pdo, array &$transaction): bool
{
    $code = trim((string)($transaction['promo_code'] ?? ''));
    if ($code === '') {
        return true;
    }

    $claim = $pdo->prepare("
        UPDATE promocodes
        SET used_activations = used_activations + 1
        WHERE code = :code
          AND (max_activations = 0 OR used_activations < max_activations)
          AND (expires_at IS NULL OR expires_at >= NOW())
    ");
    $claim->execute(['code' => $code]);
    if ($claim->rowCount() > 0) {
        return true;
    }

    $bonus = max(0.0, (float)($transaction['promo_bonus'] ?? 0));
    $transaction['final_yu'] = max(0.0, (float)($transaction['final_yu'] ?? 0) - $bonus);
    $transaction['promo_bonus'] = 0;
    $transaction['promo_code'] = null;
    $update = $pdo->prepare("UPDATE transactions SET final_yu = :final_yu, promo_bonus = 0, promo_code = NULL WHERE id = :id");
    $update->execute(['final_yu' => $transaction['final_yu'], 'id' => $transaction['id']]);
    return false;
}

function processAifoCallback(PDO $pdo, array $callback, string $currentLang = 'en', bool $setSessionToast = false): array
{
    $nestedData = is_array($callback['data'] ?? null) ? $callback['data'] : [];
    $invoice = '';
    foreach (['invoice', 'pay_id', 'external_id', 'invoice_id', 'id'] as $invoiceKey) {
        if (isset($callback[$invoiceKey]) && trim((string)$callback[$invoiceKey]) !== '') {
            $invoice = trim((string)$callback[$invoiceKey]);
            break;
        }
    }
    if ($invoice === '') {
        foreach (['external_id', 'invoice_id', 'id'] as $invoiceKey) {
            if (isset($nestedData[$invoiceKey]) && trim((string)$nestedData[$invoiceKey]) !== '') {
                $invoice = trim((string)$nestedData[$invoiceKey]);
                break;
            }
        }
    }
    $amount = trim((string)($callback['sum'] ?? $callback['amount'] ?? ''));
    $signature = trim((string)($callback['http_auth_signature'] ?? $callback['sign'] ?? ''));

    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :transaction_id OR external_invoice_id = :external_invoice_id LIMIT 1");
    $stmt->execute([
        'transaction_id' => $invoice,
        'external_invoice_id' => $invoice,
    ]);
    $tx = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$tx && $invoice !== '' && ctype_digit($invoice)) {
        $statusResponse = fetchAifoInvoiceStatusByInvoiceId($pdo, $invoice);
        $statusData = is_array($statusResponse['data'] ?? null) ? $statusResponse['data'] : [];
        $linkedExternalId = trim((string)($statusData['external_id'] ?? ''));
        if ($linkedExternalId !== '') {
            $stmt->execute([
                'transaction_id' => $linkedExternalId,
                'external_invoice_id' => $linkedExternalId,
            ]);
            $tx = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($tx && aifoStatusIsPaidUah($statusResponse)) {
                $callback['status_response'] = $statusResponse;
                $callback['reconciled'] = true;
                $amount = trim((string)($statusData['amount'] ?? $amount));
            }
        }
    }
    if (!$tx) {
        if (function_exists('awesomeLog')) {
            awesomeLog('error', 'AIFO callback transaction not found', [
                'invoice' => $invoice,
                'provider' => 'aifo',
            ]);
        }
        return ['ok' => false, 'code' => 404, 'message' => 'Transaction not found'];
    }

    $signatureValid = verifyAifoSignature($pdo, $invoice, $amount !== '' ? $amount : aifoAmount((float)$tx['amount']), $signature);
    if (!$signatureValid) {
        $statusResponse = fetchAifoTransactionStatus($pdo, $tx);
        if (!aifoStatusIsPaidUah($statusResponse)) {
            if (function_exists('awesomeLog')) {
                awesomeLog('error', 'AIFO callback invalid signature', [
                    'invoice' => $invoice,
                    'amount' => $amount,
                    'has_signature' => $signature !== '',
                    'provider' => 'aifo',
                ]);
            }
            return ['ok' => false, 'code' => 403, 'message' => 'Invalid AIFO signature'];
        }
        $callback['status_response'] = $statusResponse;
        $callback['reconciled'] = true;
        $amount = aifoAmount((float)$tx['amount']);
    }

    if ($amount === '') {
        if (function_exists('awesomeLog')) {
            awesomeLog('error', 'AIFO callback amount missing', [
                'transaction_id' => $tx['id'],
                'provider' => 'aifo',
            ]);
        }
        return ['ok' => false, 'code' => 400, 'message' => 'Amount missing'];
    }

    if ((float)$tx['amount'] !== (float)$amount) {
        if (function_exists('awesomeLog')) {
            awesomeLog('error', 'AIFO callback amount mismatch', [
                'transaction_id' => $tx['id'],
                'expected_amount' => aifoAmount((float)$tx['amount']),
                'received_amount' => aifoAmount((float)$amount),
                'stored_currency' => $tx['currency_code'] ?? '',
            ]);
        }
        return ['ok' => false, 'code' => 400, 'message' => 'Amount mismatch'];
    }

    $storedCurrency = strtoupper((string)($tx['currency_code'] ?? ''));
    $statusData = is_array($callback['status_response']['data'] ?? null) ? $callback['status_response']['data'] : [];
    $providerCurrency = strtoupper((string)($statusData['currency'] ?? $statusData['provider_currency'] ?? $statusData['settlement_currency'] ?? ''));
    $isVerifiedAifoReconcile = !empty($callback['reconciled'])
        && is_array($statusData)
        && strtolower((string)($statusData['status_text'] ?? '')) === 'paid'
        && $providerCurrency === aifoSettlementCurrencyCode();

    if ($storedCurrency !== aifoSettlementCurrencyCode() && !$isVerifiedAifoReconcile) {
        if (function_exists('awesomeLog')) {
            awesomeLog('error', 'AIFO callback currency mismatch', [
                'transaction_id' => $tx['id'],
                'stored_currency' => $tx['currency_code'] ?? '',
            ]);
        }
        return ['ok' => false, 'code' => 400, 'message' => 'Currency mismatch'];
    }

    if ($tx['status'] === 'success') {
        if ($setSessionToast && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['payment_success_toast'] = [
                'amount' => $tx['final_yu'],
                'tx' => $tx['id'],
            ];
        }
        return ['ok' => true, 'code' => 200, 'message' => 'Already processed', 'transaction' => $tx];
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare("SELECT * FROM transactions WHERE id = :id FOR UPDATE");
        $lock->execute(['id' => $tx['id']]);
        $lockedTx = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$lockedTx) {
            $pdo->rollBack();
            return ['ok' => false, 'code' => 404, 'message' => 'Transaction not found'];
        }
        if ((string)($lockedTx['status'] ?? '') === 'success') {
            $pdo->commit();
            return ['ok' => true, 'code' => 200, 'message' => 'Already processed', 'transaction' => $lockedTx];
        }
        $tx = $lockedTx;
        claimTransactionPromo($pdo, $tx);

        $stmt = $pdo->prepare("UPDATE transactions SET status = 'success', currency_code = :currency_code, provider_payload = :payload WHERE id = :id AND status <> 'success'");
        $stmt->execute([
            'id' => $tx['id'],
            'currency_code' => aifoSettlementCurrencyCode(),
            'payload' => json_encode($callback, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        updateUserBalance($pdo, (string)$tx['user_id'], (float)$tx['final_yu']);
        createNotification(
            $pdo,
            (string)$tx['user_id'],
            'payments',
            'success',
            $currentLang === 'ru' ? 'Баланс пополнен' : 'Balance credited',
            ($currentLang === 'ru' ? 'Зачислено ' : 'Credited ') . number_format((float)$tx['final_yu'], 2) . ' Yu',
            ['transaction_id' => $tx['id'], 'provider' => 'aifo', 'url' => '/' . $currentLang . '/shop']
        );
        try {
            awesomeSendPaymentSuccessWebhook($pdo, $tx, [
                'provider' => 'aifo',
                'provider_name' => 'AIFO.PRO',
                'manual' => false,
            ]);
        } catch (Throwable $webhookError) {
            if (function_exists('awesomeLog')) {
                awesomeLog('warning', 'Payment success webhook failed', [
                    'transaction_id' => $tx['id'] ?? '',
                    'provider' => 'aifo',
                    'error' => $webhookError->getMessage(),
                ]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if (function_exists('awesomeLog')) {
            awesomeLog('critical', 'AIFO callback processing failed', [
                'transaction_id' => $tx['id'] ?? '',
                'error' => $e->getMessage(),
                'provider' => 'aifo',
            ]);
        }
        return ['ok' => false, 'code' => 500, 'message' => 'Callback error'];
    }

    $tx['status'] = 'success';
    if ($setSessionToast && session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['payment_success_toast'] = [
            'amount' => $tx['final_yu'],
            'tx' => $tx['id'],
        ];
    }

    return ['ok' => true, 'code' => 200, 'message' => 'OK', 'transaction' => $tx];
}

function reconcilePendingAifoTransactions(PDO $pdo, string $steamId, string $currentLang = 'en', bool $setSessionToast = false): int
{
    if ($steamId === '') {
        return 0;
    }

    $stmt = $pdo->prepare("
        SELECT t.*
        FROM transactions t
        JOIN payment_methods pm ON pm.id = t.payment_method_id
        WHERE t.user_id = :uid
          AND t.status = 'pending'
          AND LOWER(COALESCE(pm.provider, '')) = 'aifo'
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $stmt->execute(['uid' => $steamId]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $completed = 0;

    foreach ($transactions as $tx) {
        $statusResponse = fetchAifoTransactionStatus($pdo, $tx);
        if (!aifoStatusIsPaidUah($statusResponse)) {
            continue;
        }

        $synthetic = [
            'invoice' => (string)$tx['id'],
            'sum' => aifoAmount((float)$tx['amount']),
            'http_auth_signature' => hash(
                'sha256',
                trim(getPaymentSetting($pdo, 'aifo_shop_id', '')) . ':' . aifoAmount((float)$tx['amount']) . ':' . trim(getPaymentSetting($pdo, 'aifo_secret_key', '')) . ':' . (string)$tx['id']
            ),
            'status_response' => $statusResponse,
            'reconciled' => true,
        ];
        $result = processAifoCallback($pdo, $synthetic, $currentLang, $setSessionToast);
        if (!empty($result['ok'])) {
            $completed++;
        }
    }

    return $completed;
}

function reconcilePendingAnypayTransactions(PDO $pdo, string $steamId, string $currentLang = 'en', bool $setSessionToast = false): int
{
    if ($steamId === '') {
        return 0;
    }

    $stmt = $pdo->prepare("
        SELECT t.*
        FROM transactions t
        JOIN payment_methods pm ON pm.id = t.payment_method_id
        WHERE t.user_id = :uid
          AND t.status = 'pending'
          AND LOWER(COALESCE(pm.provider, '')) = 'anypay'
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    $stmt->execute(['uid' => $steamId]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $completed = 0;

    foreach ($transactions as $tx) {
        $payId = trim((string)($tx['external_invoice_id'] ?? ''));
        if ($payId === '') {
            continue;
        }

        $payment = anypayExtractPaymentRow(anypayFetchPayment($pdo, $payId), $payId);
        if (!is_array($payment) || strtolower((string)($payment['status'] ?? '')) !== 'paid') {
            continue;
        }
        if (strtolower((string)$tx['currency_code']) !== strtolower((string)($payment['currency'] ?? ''))) {
            continue;
        }
        if (abs((float)$tx['amount'] - (float)($payment['amount'] ?? 0)) > 0.01) {
            continue;
        }

        try {
            $pdo->beginTransaction();
            $stmtUpdate = $pdo->prepare("UPDATE transactions SET status = 'success', provider_payload = :payload WHERE id = :id AND status <> 'success'");
            $stmtUpdate->execute([
                'id' => $tx['id'],
                'payload' => json_encode(['api_payment' => $payment, 'reconciled' => true], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            if ($stmtUpdate->rowCount() > 0) {
                updateUserBalance($pdo, (string)$tx['user_id'], (float)$tx['final_yu']);
                createNotification(
                    $pdo,
                    (string)$tx['user_id'],
                    'payments',
                    'success',
                    $currentLang === 'ru' ? 'Баланс пополнен' : 'Balance credited',
                    ($currentLang === 'ru' ? 'Зачислено ' : 'Credited ') . number_format((float)$tx['final_yu'], 2) . ' Yu',
                    ['transaction_id' => $tx['id'], 'provider' => 'anypay', 'url' => '/' . $currentLang . '/shop']
                );
                try {
                    awesomeSendPaymentSuccessWebhook($pdo, $tx, [
                        'provider' => 'anypay',
                        'provider_name' => 'AnyPay.io',
                        'manual' => false,
                    ]);
                } catch (Throwable $webhookError) {
                    if (function_exists('awesomeLog')) {
                        awesomeLog('warning', 'Payment success webhook failed', [
                            'transaction_id' => $tx['id'] ?? '',
                            'provider' => 'anypay',
                            'error' => $webhookError->getMessage(),
                        ]);
                    }
                }
                claimTransactionPromo($pdo, $tx);
                if ($setSessionToast && session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['payment_success_toast'] = [
                        'amount' => $tx['final_yu'],
                        'tx' => $tx['id'],
                    ];
                }
                $completed++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (function_exists('awesomeLog')) {
                awesomeLog('error', 'AnyPay reconciliation failed: ' . $e->getMessage(), ['transaction_id' => $tx['id'] ?? '']);
            }
        }
    }

    return $completed;
}

// Currency Auto Rates Updater
function updateAutoRates(PDO $pdo, string $adminName = 'system'): void
{
    try {
        $usdToYu = (float)getPaymentSetting($pdo, 'usd_to_yu_base_rate', '40.000000');
        $systemMarkup = (float)getPaymentSetting($pdo, 'system_markup_percent', '10.00');

        // Fetch latest rates relative to USD
        $ctx = stream_context_create(['http' => ['timeout' => 3]]);
        $raw = @file_get_contents('https://open.er-api.com/v6/latest/USD', false, $ctx);
        if (!$raw) {
            $raw = @file_get_contents('https://api.exchangerate-api.com/v4/latest/USD', false, $ctx);
        }

        if ($raw) {
            $data = json_decode($raw, true);
            if (!empty($data['rates'])) {
                $rates = $data['rates'];

                // Select currencies that have auto_update active
                $stmt = $pdo->query("SELECT * FROM `currencies` WHERE `auto_update` = 1");
                $activeCurrencies = $stmt->fetchAll();

                foreach ($activeCurrencies as $curr) {
                    $code = strtoupper($curr['code']);
                    $currencyMarkup = (float)$curr['markup_percent'];
                    $totalMarkup = $systemMarkup + $currencyMarkup;
                    if ($code === 'USD') {
                        $newRate = $usdToYu * (1 + ($totalMarkup / 100));
                    } else if (isset($rates[$code]) && (float)$rates[$code] > 0) {
                        // Rate of USD to currency (e.g. 1 USD = 38 UAH) -> 1 UAH = (USD_to_Yu / USD_to_UAH) Yu
                        $usdToCurrency = (float)$rates[$code];

                        $rawRate = $usdToYu / $usdToCurrency;
                        $newRate = $rawRate * (1 + ($totalMarkup / 100));
                    } else {
                        continue;
                    }

                    $oldRate = (float)$curr['rate_to_base'];
                    if (abs($oldRate - $newRate) > 0.000001) {
                        // Update rate
                        $stmtUpdate = $pdo->prepare("UPDATE `currencies` SET `rate_to_base` = :rate WHERE `id` = :id");
                        $stmtUpdate->execute(['rate' => $newRate, 'id' => $curr['id']]);

                        // Log history
                        $stmtLog = $pdo->prepare("INSERT INTO `currency_rate_history` (`currency_code`, `old_rate`, `new_rate`, `updated_by`) VALUES (:code, :old, :new, :admin)");
                        $stmtLog->execute(['code' => $curr['code'], 'old' => $oldRate, 'new' => $newRate, 'admin' => $adminName]);
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('Failed auto rate update: ' . $e->getMessage());
    }
}

function updateAutoRatesIfDue(PDO $pdo, string $adminName = 'system', int $intervalSeconds = 3600): bool
{
    $lastSyncAt = trim(getPaymentSetting($pdo, 'auto_rates_last_sync_at', ''));
    $lastSyncTs = $lastSyncAt !== '' ? strtotime($lastSyncAt) : false;
    $now = time();
    if ($lastSyncTs !== false && ($now - $lastSyncTs) < $intervalSeconds) {
        return false;
    }

    updateAutoRates($pdo, $adminName);
    setPaymentSetting($pdo, 'auto_rates_last_sync_at', date('Y-m-d H:i:s', $now));
    return true;
}
