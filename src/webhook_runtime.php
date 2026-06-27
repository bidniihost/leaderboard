<?php

function awesomeWebhookNormalizeRoleId(string $value): string
{
    $value = preg_replace('/\D+/', '', trim($value));
    return is_string($value) ? substr($value, 0, 32) : '';
}

function awesomeWebhookIpIsPublic(string $ip): bool
{
    if ($ip === '') {
        return false;
    }

    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function awesomeWebhookNormalizeUrl(string $value): string
{
    $value = trim($value);
    if ($value === '' || !filter_var($value, FILTER_VALIDATE_URL)) {
        return '';
    }

    $parts = parse_url($value);
    if (!is_array($parts)) {
        return '';
    }

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($scheme !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass'])) {
        return '';
    }

    $allowedHosts = ['discord.com', 'discordapp.com', 'canary.discord.com', 'ptb.discord.com'];
    $path = (string)($parts['path'] ?? '');
    if (!in_array($host, $allowedHosts, true) || !preg_match('#^/api(?:/v\d+)?/webhooks/\d+/[A-Za-z0-9._-]+$#D', $path)) {
        return '';
    }

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return awesomeWebhookIpIsPublic($host) ? $value : '';
    }

    $resolved = @gethostbynamel($host);
    if (!is_array($resolved) || !$resolved) {
        return '';
    }
    foreach ($resolved as $ip) {
        if (!awesomeWebhookIpIsPublic((string)$ip)) {
            return '';
        }
    }

    return $value;
}

function awesomeWebhookField(string $name, $value, bool $inline = true): ?array
{
    $name = trim((string)$name);
    $value = trim((string)$value);
    if ($name === '' || $value === '') {
        return null;
    }

    if (function_exists('mb_substr')) {
        $name = mb_substr($name, 0, 256, 'UTF-8');
        $value = mb_substr($value, 0, 1024, 'UTF-8');
    } else {
        $name = substr($name, 0, 256);
        $value = substr($value, 0, 1024);
    }

    return [
        'name' => $name,
        'value' => $value,
        'inline' => $inline,
    ];
}

function awesomeWebhookPostJson(string $url, array $payload, int $timeoutSeconds = 8): array
{
    $url = awesomeWebhookNormalizeUrl($url);
    if ($url === '') {
        throw new RuntimeException('Webhook URL is not allowed');
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json) || $json === '') {
        throw new RuntimeException('Webhook payload encoding failed');
    }

    if (function_exists('curl_init')) {
        $parts = parse_url($url);
        $host = strtolower((string)($parts['host'] ?? ''));
        $ips = @gethostbynamel($host);
        $ip = is_array($ips) ? (string)($ips[0] ?? '') : '';
        if (!awesomeWebhookIpIsPublic($ip)) {
            throw new RuntimeException('Webhook host did not resolve to a public address');
        }

        $ch = curl_init($url);
        $curlOptions = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeoutSeconds),
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RESOLVE => [$host . ':443:' . $ip],
        ];
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            $curlOptions[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        curl_setopt_array($ch, $curlOptions);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException($error !== '' ? $error : 'Webhook request failed');
        }

        return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => (string)$body];
    }

    // cURL is required so DNS can be pinned between validation and connection.
    throw new RuntimeException('Secure webhook transport requires the cURL extension');
}

function awesomeSendDiscordWebhookMessage(string $url, string $title, array $fields = [], string $roleId = '', array $options = []): bool
{
    $url = awesomeWebhookNormalizeUrl($url);
    if ($url === '') {
        return false;
    }

    $roleId = awesomeWebhookNormalizeRoleId($roleId);
    $embedFields = [];
    foreach ($fields as $field) {
        if (is_array($field) && !empty($field['name']) && !empty($field['value'])) {
            $embedFields[] = $field;
        }
    }

    $payload = [
        'content' => $roleId !== '' ? '<@&' . $roleId . '>' : '',
        'allowed_mentions' => [
            'parse' => [],
            'roles' => $roleId !== '' ? [$roleId] : [],
        ],
        'embeds' => [[
            'title' => trim($title) !== '' ? $title : 'Notification',
            'description' => trim((string)($options['description'] ?? '')) ?: null,
            'color' => (int)($options['color'] ?? 5814783),
            'fields' => $embedFields,
            'footer' => ['text' => (string)($options['footer'] ?? 'Awesome Local')],
            'timestamp' => gmdate('c'),
        ]],
    ];

    $result = awesomeWebhookPostJson($url, $payload, (int)($options['timeout'] ?? 8));
    if (empty($result['ok'])) {
        throw new RuntimeException('Webhook responded with HTTP ' . (int)($result['status'] ?? 0));
    }

    return true;
}
