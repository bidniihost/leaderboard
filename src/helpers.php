<?php
/**
 * Helper functions
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */

/**
 * Safely escape HTML output
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function awesomePdoDriverAvailable(string $driver = 'mysql'): bool
{
    static $drivers = null;
    if ($drivers === null) {
        $drivers = class_exists('PDO') ? PDO::getAvailableDrivers() : [];
    }
    return in_array(strtolower($driver), array_map('strtolower', $drivers), true);
}

function awesomeModuleFile(string $module, string $relativePath = 'view.php'): ?string
{
    $module = strtolower(trim($module));
    $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
    if (!preg_match('/^[a-z0-9_-]+$/', $module) || $relativePath === '' || str_contains($relativePath, '..')) {
        return null;
    }

    $path = ROOT_DIR . '/modules/' . $module . '/' . $relativePath;
    return is_file($path) ? $path : null;
}

function awesomeModuleInstalled(string $module): bool
{
    return awesomeModuleFile($module, 'view.php') !== null;
}

function awesomeRenderNotFound(string $currentLang = 'en'): void
{
    http_response_code(404);
    $errorCode = 404;
    $errorTitle = match ($currentLang) {
        'ru' => 'Модуль не установлен',
        'uk' => 'Модуль не встановлено',
        'pl' => 'Moduł nie jest zainstalowany',
        default => 'Module is not installed',
    };
    $errorMessage = match ($currentLang) {
        'ru' => 'Этот раздел сейчас недоступен.',
        'uk' => 'Цей розділ зараз недоступний.',
        'pl' => 'Ta sekcja jest obecnie niedostępna.',
        default => 'This section is currently unavailable.',
    };
    require ROOT_DIR . '/views/error.php';
}

/**
 * Encode data for an inline JavaScript expression without allowing </script>
 * or malformed UTF-8 to break out of the script element.
 */
function jsonForHtml($value, int $flags = 0): string
{
    $json = json_encode(
        $value,
        $flags
        | JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE
    );

    return is_string($json) ? $json : 'null';
}

function writeJsonFileAtomic(string $path, array $data, int $flags = 0): bool
{
    $json = json_encode(
        $data,
        $flags | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if (!is_string($json)) {
        return false;
    }

    $dir = dirname($path);
    if (!is_dir($dir)) {
        return false;
    }

    try {
        $suffix = bin2hex(random_bytes(6));
    } catch (Throwable $e) {
        $suffix = str_replace('.', '', uniqid('', true));
    }
    $tmp = $path . '.tmp.' . $suffix;
    $handle = @fopen($tmp, 'xb');
    if (!is_resource($handle)) {
        return false;
    }

    $ok = false;
    try {
        if (flock($handle, LOCK_EX)) {
            $written = fwrite($handle, $json . PHP_EOL);
            $ok = $written !== false && $written === strlen($json . PHP_EOL) && fflush($handle);
            flock($handle, LOCK_UN);
        }
    } finally {
        fclose($handle);
    }

    if (!$ok) {
        @unlink($tmp);
        return false;
    }

    @chmod($tmp, 0600);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    @chmod($path, 0600);
    return true;
}

/**
 * Output JSON and exit
 */
function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    // Очищаем все уровни буферизации, чтобы JSON был чистым
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    echo is_string($json) ? $json : '{"success":false,"error":"Response encoding failed"}';
    exit;
}

/**
 * Get POST JSON body
 */
function getJsonBody(int $maxBytes = 1048576): array
{
    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > $maxBytes) {
        jsonResponse(['success' => false, 'error' => 'Payload too large'], 413);
    }

    $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if (!is_string($raw) || strlen($raw) > $maxBytes) {
        jsonResponse(['success' => false, 'error' => 'Payload too large'], 413);
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function sanitizeHttpImageUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    if ($url[0] === '/') {
        if (strpos($url, '//') === 0 || strpos($url, '/\\') === 0 || preg_match('/[\x00-\x1F\x7F\\\\]/', $url)) {
            return '';
        }
        return preg_match('#^/[A-Za-z0-9._~!$&\'()*+,;=:@%/-]+(?:\?[A-Za-z0-9._~!$&\'()*+,;=:@%/?-]*)?$#', $url) ? $url : '';
    }

    if (!preg_match('#^https?://#i', $url)) {
        return '';
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $parts = parse_url($url);
    if (!is_array($parts) || !empty($parts['user']) || !empty($parts['pass'])) {
        return '';
    }

    return strtolower((string)($parts['scheme'] ?? '')) === 'https' ? $url : '';
}

function sanitizeSteamCommunityUrl(string $url): string
{
    $url = trim($url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $parts = parse_url($url);
    if (!is_array($parts) || !empty($parts['user']) || !empty($parts['pass'])) {
        return '';
    }

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($scheme !== 'https' || $host !== 'steamcommunity.com') {
        return '';
    }

    $path = (string)($parts['path'] ?? '');
    if (!preg_match('#^/(?:id|profiles)/[A-Za-z0-9._~%/-]+$#D', $path)) {
        return '';
    }

    return $url;
}

function sanitizePublicExternalUrl(string $url, array $allowedSchemes = ['https']): string
{
    $url = trim($url);
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $parts = parse_url($url);
    if (!is_array($parts) || !empty($parts['user']) || !empty($parts['pass'])) {
        return '';
    }

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($host === '' || !in_array($scheme, $allowedSchemes, true)) {
        return '';
    }

    if (!preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])$/i', $host)) {
        return '';
    }

    return $url;
}

function sanitizePublicMediaUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }

    if ($url[0] === '/') {
        return sanitizeLocalRedirectPath($url, '');
    }

    return sanitizePublicExternalUrl($url, ['https']);
}

function sanitizeEmailAddress(string $email): string
{
    $email = trim($email);
    if ($email === '' || strlen($email) > 254) {
        return '';
    }

    $sanitized = filter_var($email, FILTER_SANITIZE_EMAIL);
    return filter_var($sanitized, FILTER_VALIDATE_EMAIL) ? $sanitized : '';
}

function sanitizeLocalRedirectPath(string $path, string $fallback = '/'): string
{
    $path = trim($path, " \t\n\r\0\x0B");
    if ($path === '' || $path[0] !== '/') {
        return $fallback;
    }

    $decoded = rawurldecode($path);
    if (strpos($path, '//') === 0
        || strpos($decoded, '//') === 0
        || strpos($decoded, '/\\') === 0
        || strpos($decoded, '\\') !== false
    ) {
        return $fallback;
    }

    if (preg_match('/[\x00-\x1F\x7F]/', $decoded)) {
        return $fallback;
    }

    $parts = parse_url($path);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return $fallback;
    }

    return $path;
}

function normalizeNetworkHost(string $host): string
{
    $host = trim($host);
    if ($host === '' || strlen($host) > 253 || preg_match('/[\x00-\x20\x7F;\/?#@]/', $host)) {
        return '';
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return $host;
    }
    if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/iD', $host)) {
        return '';
    }
    return strtolower($host);
}

function normalizeDatabaseName(string $value): string
{
    $value = trim($value);
    return preg_match('/^[A-Za-z0-9_$-]{1,64}$/D', $value) ? $value : '';
}

function normalizeSingleLineText(string $value, int $maxLength = 255): string
{
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($value));
    if (!is_string($value)) {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }
    return substr($value, 0, $maxLength);
}

function sanitizeUserText(string $value, int $maxLength = 255, bool $allowNewlines = false): string
{
    $pattern = $allowNewlines
        ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]/u'
        : '/[\x00-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';
    $clean = preg_replace($pattern, '', $value);
    if (!is_string($clean)) {
        return '';
    }
    $clean = $allowNewlines ? trim($clean) : trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    if (function_exists('mb_substr')) {
        return mb_substr($clean, 0, $maxLength, 'UTF-8');
    }
    return substr($clean, 0, $maxLength);
}

function sanitizePlayerDisplayText(string $value, int $maxLength = 128): string
{
    $value = preg_replace('/\\\\x[0-9A-Fa-f]{2}/', '', $value);
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', (string)$value);
    if (!is_string($value)) {
        return '';
    }

    return sanitizeUserText(strip_tags($value), $maxLength, false);
}

function sanitizeTrustedHtmlFragment(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    $allowedTags = '<p><br><strong><b><em><i><u><ul><ol><li><a><code><pre><blockquote><h1><h2><h3><h4>';
    $html = strip_tags($html, $allowedTags);

    if (!class_exists('DOMDocument')) {
        return preg_replace('/on[a-z]+\s*=\s*([\'"]).*?\1/iu', '', $html) ?? '';
    }

    $doc = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<div>' . $html . '</div>';
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        return '';
    }

    $allowedElements = [
        'div', 'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'a', 'code', 'pre', 'blockquote', 'h1', 'h2', 'h3', 'h4'
    ];

    $nodes = [];
    foreach ($doc->getElementsByTagName('*') as $node) {
        $nodes[] = $node;
    }

    foreach ($nodes as $node) {
        $tag = strtolower($node->nodeName);
        if (!in_array($tag, $allowedElements, true)) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
            continue;
        }

        $attributes = [];
        if ($node->hasAttributes()) {
            foreach ($node->attributes as $attribute) {
                $attributes[] = $attribute->nodeName;
            }
        }

        foreach ($attributes as $attributeName) {
            $attrLower = strtolower($attributeName);
            if ($tag === 'a' && $attrLower === 'href') {
                $href = sanitizePublicExternalUrl((string)$node->getAttribute($attributeName), ['https']);
                if ($href === '') {
                    $node->removeAttribute($attributeName);
                } else {
                    $node->setAttribute('href', $href);
                    $node->setAttribute('rel', 'noopener noreferrer');
                    $node->setAttribute('target', '_blank');
                }
                continue;
            }

            $node->removeAttribute($attributeName);
        }
    }

    $result = '';
    foreach ($doc->documentElement->childNodes as $child) {
        $result .= $doc->saveHTML($child);
    }

    return trim($result);
}

function getCsrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string)$_SESSION['csrf_token'];
}

function csrfInputTag(): string
{
    $token = getCsrfToken();
    return $token !== ''
        ? '<input type="hidden" name="csrf_token" value="' . e($token) . '">'
        : '';
}

function csrfMetaTag(): string
{
    $token = getCsrfToken();
    return $token !== ''
        ? '<meta name="csrf-token" content="' . e($token) . '">'
        : '';
}

function requireCsrfToken(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        jsonResponse(['success' => false, 'message' => 'Session is not active'], 403);
    }

    $expected = (string)($_SESSION['csrf_token'] ?? '');
    if ($expected === '') {
        $expected = getCsrfToken();
    }

    $provided = trim((string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if ($provided === '' && isset($_POST['csrf_token'])) {
        $provided = trim((string)$_POST['csrf_token']);
    }

    if ($provided === '') {
        $raw = file_get_contents('php://input', false, null, 0, 1048577);
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['csrf_token'])) {
                $provided = trim((string)$decoded['csrf_token']);
            }
        }
    }

    if ($provided === '' || !hash_equals($expected, $provided)) {
        jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
}

function destroyCurrentSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?: '',
            'secure' => (bool)$params['secure'],
            'httponly' => true,
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

function requestHostFromHeader(string $value): string
{
    $host = parse_url($value, PHP_URL_HOST);
    return is_string($host) ? strtolower($host) : '';
}

function requestAuthorityFromHeader(string $value): string
{
    $host = parse_url($value, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return '';
    }

    $authority = strtolower($host);
    $port = parse_url($value, PHP_URL_PORT);
    if (is_int($port) && $port > 0) {
        $authority .= ':' . $port;
    }

    return $authority;
}

function forwardedProto(): string
{
    $raw = trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($raw === '') {
        return '';
    }

    $parts = array_map('trim', explode(',', strtolower($raw)));
    $proto = (string)($parts[0] ?? '');
    return in_array($proto, ['http', 'https'], true) ? $proto : '';
}

function forwardedHost(): string
{
    $raw = trim((string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));
    if ($raw === '') {
        return '';
    }

    $parts = array_map('trim', explode(',', strtolower($raw)));
    $host = (string)($parts[0] ?? '');
    if ($host === '' || !preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::\d{1,5})?$/i', $host)) {
        return '';
    }

    return $host;
}

function forwardedPort(): int
{
    $raw = trim((string)($_SERVER['HTTP_X_FORWARDED_PORT'] ?? ''));
    if ($raw === '') {
        return 0;
    }

    $parts = array_map('trim', explode(',', $raw));
    $port = (int)($parts[0] ?? 0);
    return ($port >= 1 && $port <= 65535) ? $port : 0;
}

function safeRequestAuthority(string $fallback = 'localhost'): string
{
    $raw = forwardedHost();
    if ($raw === '') {
        $raw = trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    }
    if ($raw === '') {
        return $fallback;
    }

    $authority = strtolower($raw);
    if (!preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])(?::\d{1,5})?$/i', $authority)) {
        return $fallback;
    }

    return $authority;
}

function trustedBaseUrl(array $config = []): string
{
    $configured = trim((string)(getenv('AWESOME_BASE_URL') ?: ($config['base_url'] ?? '')));
    if ($configured !== '' && filter_var($configured, FILTER_VALIDATE_URL)) {
        $parts = parse_url($configured);
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        if (in_array($scheme, ['http', 'https'], true) && $host !== '' && empty($parts['user']) && empty($parts['pass'])) {
            $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
            return $scheme . '://' . $host . $port;
        }
    }

    $forwardedProto = forwardedProto();
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $forwardedProto === 'https';
    $scheme = $https ? 'https' : 'http';
    $authority = safeRequestAuthority('');
    if ($authority !== '') {
        $host = strtolower((string)parse_url($scheme . '://' . $authority, PHP_URL_HOST));
        $port = (int)(parse_url($scheme . '://' . $authority, PHP_URL_PORT) ?? 0);
    } else {
        $host = strtolower((string)($_SERVER['SERVER_NAME'] ?? 'localhost'));
        $port = 0;
    }
    if (!preg_match('/^(?:[a-z0-9.-]+|\[[a-f0-9:]+\])$/i', $host)) {
        $host = 'localhost';
    }
    if ($port <= 0) {
        $port = forwardedPort();
    }
    if ($port <= 0) {
        $port = (int)($_SERVER['SERVER_PORT'] ?? ($https ? 443 : 80));
    }
    $portPart = (($https && $port === 443) || (!$https && $port === 80)) ? '' : ':' . $port;
    return $scheme . '://' . $host . $portPart;
}

if (!function_exists('requireSameOriginRequest')) {
    function requireSameOriginRequest(): void
    {
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $expectedAuthority = safeRequestAuthority('');
        if ($expectedAuthority === '') {
            jsonResponse(['success' => false, 'message' => 'Invalid request host'], 400);
        }

        $originAuthority = requestAuthorityFromHeader((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        $refererAuthority = requestAuthorityFromHeader((string)($_SERVER['HTTP_REFERER'] ?? ''));

        $fetchSite = strtolower(trim((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
        if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'none'], true)) {
            jsonResponse(['success' => false, 'message' => 'Cross-site request blocked'], 403);
        }

        if ($originAuthority !== '' && !hash_equals($expectedAuthority, $originAuthority)) {
            jsonResponse(['success' => false, 'message' => 'Cross-site request blocked'], 403);
        }

        if ($originAuthority === '' && $refererAuthority !== '' && !hash_equals($expectedAuthority, $refererAuthority)) {
            jsonResponse(['success' => false, 'message' => 'Cross-site request blocked'], 403);
        }

        if ($originAuthority === '' && $refererAuthority === '' && $fetchSite === '') {
            jsonResponse(['success' => false, 'message' => 'Missing request origin'], 403);
        }

        requireCsrfToken();
    }
}

/**
 * Load translation file for given language
 * Returns associative array of translations
 */
function loadLang(string $langCode): array
{
    static $cache = [];
    if (isset($cache[$langCode])) {
        return $cache[$langCode];
    }
    $file = ROOT_DIR . '/src/lang/' . $langCode . '.json';
    if (!file_exists($file)) {
        $file = ROOT_DIR . '/src/lang/en.json';
    }
    $data = json_decode(file_get_contents($file), true);
    $cache[$langCode] = is_array($data) ? $data : [];
    return $cache[$langCode];
}

/**
 * Get translation by dot-notation key
 * Example: t('admin.settings') returns the translation for admin->settings
 */
function t(string $key, ?array $lang = null)
{
    global $__lang;
    $translations = $lang ?? $__lang ?? [];
    
    $keys = explode('.', $key);
    $value = $translations;
    foreach ($keys as $k) {
        if (!is_array($value) || !isset($value[$k])) {
            return $key; // Return key itself as fallback
        }
        $value = $value[$k];
    }
    return $value;
}

/**
 * Send baseline security headers.
 */
function applySecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' https: data:; media-src 'self' https:; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self'; object-src 'none'; frame-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self' https://steamcommunity.com; upgrade-insecure-requests");
    if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Simple file-based sliding window rate limiter.
 */
function awesomeRuntimeWritableDir(): string
{
    $candidates = [
        ROOT_DIR . '/data/runtime',
        ROOT_DIR . '/data',
        ROOT_DIR,
    ];

    foreach ($candidates as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (is_dir($dir) && is_writable($dir)) {
            return $dir;
        }
    }

    return ROOT_DIR;
}

if (!function_exists('enforceRateLimit')) {
    function enforceRateLimit(string $key, int $maxRequests, int $windowSeconds): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $bucket = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key . '_' . $ip);
        $file = awesomeRuntimeWritableDir() . DIRECTORY_SEPARATOR . 'awesome_rl_' . $bucket . '.json';
        $now = time();
        $windowStart = $now - $windowSeconds;

        $handle = @fopen($file, 'c+');
        if (!is_resource($handle) || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            jsonResponse(['error' => 'Rate limiter unavailable'], 503);
        }

        $content = stream_get_contents($handle);
        $decoded = json_decode(is_string($content) && $content !== '' ? $content : '[]', true);
        $history = is_array($decoded) ? $decoded : [];

        $history = array_values(array_filter($history, static function ($ts) use ($windowStart) {
            return is_int($ts) && $ts >= $windowStart;
        }));

        if (count($history) >= $maxRequests) {
            flock($handle, LOCK_UN);
            fclose($handle);
            jsonResponse([
                'error' => 'Too many requests. Please slow down.',
                'retry_after' => $windowSeconds
            ], 429);
        }

        $history[] = $now;
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, json_encode($history));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}
