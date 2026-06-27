<?php
if (!headers_sent() && ob_get_level() === 0) {
    ob_start();
}

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/**
 * CS2 WeaponPaints Website - PHP Version
 * Main entry point / router
 * Requires PHP 8.1+
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */

// Emergency fatal logger for production debugging
if (!function_exists('awesomeWriteRuntimeError')) {
function awesomeWriteRuntimeError(string $message): void
{
    $logPath = ROOT_DIR . '/runtime-error.log';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX);
    if (function_exists('awesomeLog')) {
        awesomeLog('critical', $message);
    }
}
}

register_shutdown_function(static function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $msg = sprintf(
            'FATAL: %s in %s:%d',
            $error['message'] ?? 'Unknown fatal error',
            $error['file'] ?? 'unknown',
            $error['line'] ?? 0
        );
        awesomeWriteRuntimeError($msg);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo "Internal Server Error (logged)";
    }
});

set_exception_handler(static function (Throwable $e) {
    $msg = sprintf(
        'UNCAUGHT: %s in %s:%d | trace: %s',
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    awesomeWriteRuntimeError($msg);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo "Internal Server Error (logged)";
    exit;
});

define('ROOT_DIR', __DIR__);

// Supported languages
$supportedLangs = ['en', 'ru', 'uk', 'pl'];

// Check if config exists
$externalConfigPath = trim((string)(getenv('AWESOME_CONFIG_PATH') ?: ''));
$configPath = $externalConfigPath !== '' ? $externalConfigPath : (ROOT_DIR . '/config.json');
$configExists = file_exists($configPath);

$config = null;
if ($configExists) {
    $configContent = file_get_contents($configPath);
    $config = json_decode($configContent, true);
    if (!is_array($config)) {
        $config = null;
    } else {
        @chmod($configPath, 0600);
    }
}

// Determine the request path
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$scriptNameHasFrontController = (strpos($scriptName, 'index.php') !== false);
$basePath = $scriptNameHasFrontController ? rtrim(dirname($scriptName), '/\\') : '';
$basePath = ($basePath === '.' || $basePath === '\\' || $basePath === '/') ? '' : $basePath;
$path = parse_url($requestUri, PHP_URL_PATH);
if ($basePath !== '' && strpos((string)$path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}
if ($path === false || $path === '') {
    $path = '/';
}
if (is_string($path) && isset($path[0]) && $path[0] !== '/') {
    $path = '/' . $path;
}

// Extract language prefix from path: /en/install/step2 -> lang=en, path=/install/step2
$currentLang = null;
$pathParts = explode('/', ltrim($path, '/'), 2);
if (!empty($pathParts[0]) && in_array($pathParts[0], $supportedLangs)) {
    $currentLang = $pathParts[0];
    $path = '/' . ($pathParts[1] ?? '');
    if ($path === '/') {
        $path = '/';
    }
} else {
    // Default language from config or 'en'
    $currentLang = $config['lang'] ?? 'en';
}

if (!in_array($currentLang, $supportedLangs, true)) {
    $currentLang = 'en';
}

$noIndexPrefixes = ['/api/', '/admin', '/profile', '/request', '/report', '/reports', '/payment-gateway', '/go/'];
foreach ($noIndexPrefixes as $noIndexPrefix) {
    if ($path === rtrim($noIndexPrefix, '/') || strpos($path, $noIndexPrefix) === 0) {
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Cache-Control: private, no-store, max-age=0');
        break;
    }
}

// Serve static files from public directory
// Debugging static file serving - uncomment these lines to see what's happening
// error_log("Request path: " . $path);
// error_log("ROOT_DIR: " . ROOT_DIR);
// error_log("Public directory: " . ROOT_DIR . '/public');
$publicDir = ROOT_DIR . '/public';
$assetRelativePath = ltrim((string)$path, '/\\');

if ($assetRelativePath === 'favicon.ico') {
    $assetRelativePath = 'images/favicon.ico';
}

// Fallback: if URL mistakenly contains "/public/", strip it
if (strpos($assetRelativePath, 'public/') === 0) {
    $assetRelativePath = substr($assetRelativePath, 7);
}

$staticCandidate = $publicDir . DIRECTORY_SEPARATOR . $assetRelativePath;
// error_log("Static candidate: " . $staticCandidate);
// error_log("Is file: " . (is_file($staticCandidate) ? 'yes' : 'no'));
// error_log("Real path of public dir: " . realpath($publicDir));
$staticFile = realpath($staticCandidate);
$publicRoot = realpath($publicDir);
if ((!$staticFile || !is_file($staticFile)) && preg_match('~^js/json/defaults/[A-Za-z0-9_-]+-defaults\.json$~', $assetRelativePath)) {
    $defaultsFallback = $publicDir . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'json' . DIRECTORY_SEPARATOR . 'defaults' . DIRECTORY_SEPARATOR . basename($assetRelativePath);
    if (!is_file($defaultsFallback)) {
        $defaultsFallback = $publicDir . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'json' . DIRECTORY_SEPARATOR . 'defaults' . DIRECTORY_SEPARATOR . 'en-defaults.json';
    }
    $staticFile = realpath($defaultsFallback);
}
$staticInsidePublic = is_string($staticFile)
    && is_string($publicRoot)
    && strncmp($staticFile, $publicRoot . DIRECTORY_SEPARATOR, strlen($publicRoot . DIRECTORY_SEPARATOR)) === 0;
if ($staticInsidePublic && is_file($staticFile)) {
    $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
    $mimeTypes = [
        'css'   => 'text/css',
        'js'    => 'application/javascript',
        'json'  => 'application/json',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'svg'   => 'image/svg+xml',
        'webp'  => 'image/webp',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'ico'   => 'image/x-icon',
        'webmanifest' => 'application/manifest+json',
        'xml'   => 'application/xml',
        'txt'   => 'text/plain',
        'mp4'   => 'video/mp4',
        'webm'  => 'video/webm',
        'ogv'   => 'video/ogg',
    ];
    if (isset($mimeTypes[$ext])) {
        // error_log("Serving static file: " . $staticFile . " with Content-Type: " . $mimeTypes[$ext]);
        header('Content-Type: ' . $mimeTypes[$ext]);
    }
    header('Content-Length: ' . filesize($staticFile));
    $etag = '"' . md5($staticFile . '|' . (string)filemtime($staticFile) . '|' . (string)filesize($staticFile)) . '"';
    header('ETag: ' . $etag);
    $isVersioned = isset($_GET['v']) && trim((string)$_GET['v']) !== '';
    $longLived = in_array($ext, ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'woff', 'woff2', 'ttf', 'ico', 'webmanifest'], true);
    $cacheMaxAge = $longLived ? ($isVersioned ? 31536000 : 2592000) : ($ext === 'json' ? 604800 : 3600);
    header('Cache-Control: public, max-age=' . $cacheMaxAge . ($isVersioned && $longLived ? ', immutable' : ''));
    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        exit;
    }
    // Flush every output-buffer level so static assets are delivered immediately.
    // This prevents delayed CSS delivery and visible content flashing.
    while (ob_get_level()) {
        ob_end_clean();
    }
    readfile($staticFile);
    exit;
}

// ---- ENGINE LOAD ----
// Load the application core, session, and modules only for dynamic requests.
// Static styles and scripts bypass database and session startup.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    $sessionSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
session_start();
require_once ROOT_DIR . '/src/helpers.php';
// Compatibility fallbacks keep the entry point alive during staggered/partial deployments.
if (!function_exists('awesomePdoDriverAvailable')) {
    function awesomePdoDriverAvailable(string $driver = 'mysql'): bool
    {
        return class_exists('PDO') && in_array(strtolower($driver), array_map('strtolower', PDO::getAvailableDrivers()), true);
    }
}
if (!function_exists('awesomeModuleFile')) {
    function awesomeModuleFile(string $module, string $relativePath = 'view.php'): ?string
    {
        $module = strtolower(trim($module));
        $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if (!preg_match('/^[a-z0-9_-]+$/', $module) || $relativePath === '' || str_contains($relativePath, '..')) {
            return null;
        }
        $candidate = ROOT_DIR . '/modules/' . $module . '/' . $relativePath;
        return is_file($candidate) ? $candidate : null;
    }
}
if (!function_exists('awesomeModuleInstalled')) {
    function awesomeModuleInstalled(string $module): bool
    {
        return awesomeModuleFile($module, 'view.php') !== null;
    }
}
if (!function_exists('awesomeRenderNotFound')) {
    function awesomeRenderNotFound(string $currentLang = 'en'): void
    {
        http_response_code(404);
        $errorCode = 404;
        $errorTitle = $currentLang === 'ru' ? 'Модуль не установлен' : 'Module is not installed';
        $errorMessage = $currentLang === 'ru' ? 'Этот раздел сейчас недоступен.' : 'This section is currently unavailable.';
        require ROOT_DIR . '/views/error.php';
    }
}
require_once ROOT_DIR . '/src/admin_runtime.php';
require_once ROOT_DIR . '/src/admin_system_runtime.php';
require_once ROOT_DIR . '/src/leaderboard_runtime.php';
require_once ROOT_DIR . '/src/payments_runtime.php';
require_once ROOT_DIR . '/src/notifications_runtime.php';
foreach (['punishment', 'request', 'report', 'shop'] as $optionalModule) {
    $optionalRuntime = awesomeModuleFile($optionalModule, 'runtime.php');
    if ($optionalRuntime !== null) {
        require_once $optionalRuntime;
    }
}

function awesomeIsMaintenanceActive(array $config): bool
{
    $maintenance = $config['maintenance'] ?? [];
    if (!is_array($maintenance) || empty($maintenance['enabled'])) {
        return false;
    }

    $disableAt = trim((string)($maintenance['disable_at'] ?? ''));
    if ($disableAt === '') {
        return true;
    }

    $disableTs = strtotime($disableAt);
    if (!$disableTs) {
        return true;
    }

    return $disableTs > time();
}

function awesomeMaintenanceIsAdmin(?array $user, array $config): bool
{
    $adminSteamId = preg_replace('/[^0-9]/', '', (string)($config['steamId'] ?? ''));
    $userSteamId = preg_replace('/[^0-9]/', '', (string)($user['steamid'] ?? ''));
    return $adminSteamId !== '' && $adminSteamId === $userSteamId;
}

function awesomeRenderMaintenancePage(string $lang, array $config): void
{
    $isRu = $lang === 'ru';
    $title = $isRu ? 'Технические работы' : 'Maintenance mode';
    $subtitle = $isRu
        ? 'Сайт временно доступен только владельцу проекта. Попробуйте зайти немного позже.'
        : 'The site is temporarily available only to the project owner. Please try again later.';
    http_response_code(503);
    header('Retry-After: 3600');
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - <?= e($config['name'] ?? 'Awesome') ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260606c">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: #0d0d0f; padding: 20px; }
        .maintenance-card { width: min(620px, 100%); padding: 34px 30px; border-radius: 28px; border: 1px solid rgba(255,255,255,.08); background: linear-gradient(180deg, rgba(28,28,30,.96), rgba(16,16,18,.98)); box-shadow: 0 28px 90px rgba(0,0,0,.4); text-align: center; color: #fff; }
        .maintenance-card i { font-size: 2.1rem; margin-bottom: 16px; color: rgba(255,255,255,.82); }
        .maintenance-card h1 { margin: 0 0 12px; font-size: clamp(2rem, 4vw, 3rem); font-weight: 900; letter-spacing: -.05em; }
        .maintenance-card p { margin: 0 auto; max-width: 440px; color: rgba(255,255,255,.64); line-height: 1.65; }
    </style>
</head>
<body>
    <main class="maintenance-card">
        <i class="fa-solid fa-screwdriver-wrench"></i>
        <h1><?= e($title) ?></h1>
        <p><?= e($subtitle) ?></p>
    </main>
</body>
</html>
<?php
    exit;
}

$maintenanceUser = $_SESSION['steam_user'] ?? null;
$maintenanceBypassPaths = [
    '/api/auth/steam',
    '/api/auth/steam/return',
    '/api/auth/steam/callback',
    '/api/logout',
];
if (is_array($config) && awesomeIsMaintenanceActive($config) && !awesomeMaintenanceIsAdmin($maintenanceUser, $config) && !in_array($path, $maintenanceBypassPaths, true)) {
    if (strpos($path, '/api/') === 0) {
        jsonResponse(['success' => false, 'message' => 'Maintenance mode'], 503);
    }
    awesomeRenderMaintenancePage($currentLang, $config);
}
awesomeRegisterRuntimeLogging();

// Backward compatibility in case server still has older helpers.php
if (!function_exists('applySecurityHeaders')) {
    function applySecurityHeaders(): void
    {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
applySecurityHeaders();

// If no config, redirect to install (except for /install routes)
if (!$config || empty($config['name']) || empty($config['DB'])) {
    if (strpos($path, '/install') !== 0) {
        header('Location: /' . $currentLang . '/install');
        exit;
    }
}

// ---- ROUTING ----

// Install wizard - only allow if config doesn't exist or is invalid
if (strpos($path, '/install') === 0) {
    if ($config && !empty($config['name']) && !empty($config['DB'])) {
        // Site is already installed, redirect to home
        header('Location: /' . $currentLang);
        exit;
    }
    require ROOT_DIR . '/src/install.php';
    exit;
}

$earlyUser = $_SESSION['steam_user'] ?? null;
awesomeVisitorCookie();
awesomeBlockBannedVisitor($earlyUser, $currentLang);
awesomeDecorateSessionUser();

if (!empty($earlyUser['steamid']) && awesomePdoDriverAvailable('mysql') && awesomeModuleFile('payments', 'providers.php') !== null && strpos($path, '/api/payments/aifo/callback') !== 0) {
    $lastAifoReconcileAt = (int)($_SESSION['aifo_last_reconcile_at'] ?? 0);
    $shouldReconcileAifo = ($lastAifoReconcileAt <= 0) || ((time() - $lastAifoReconcileAt) >= 20);
    if ($shouldReconcileAifo) {
        // Record the attempt before connecting so a failing database cannot spam every page load.
        $_SESSION['aifo_last_reconcile_at'] = time();
        try {
            $reconcilePdo = getPaymentsPdo($config ?? []);
            initPaymentsDatabase($reconcilePdo);
            initNotificationsDatabase($reconcilePdo);
            reconcilePendingAifoTransactions($reconcilePdo, (string)$earlyUser['steamid'], $currentLang, true);
            reconcilePendingAnypayTransactions($reconcilePdo, (string)$earlyUser['steamid'], $currentLang, true);
            $_SESSION['aifo_last_reconcile_at'] = time();
        } catch (Throwable $e) {
            $lastAifoFailureLogAt = (int)($_SESSION['aifo_last_failure_log_at'] ?? 0);
            if (function_exists('awesomeLog') && (time() - $lastAifoFailureLogAt) >= 300) {
                awesomeLog('error', 'AIFO early reconcile failed', [
                    'steamid' => (string)$earlyUser['steamid'],
                    'message' => $e->getMessage(),
                    'provider' => 'aifo',
                ]);
                $_SESSION['aifo_last_failure_log_at'] = time();
            }
        }
    }
}

if (strpos($path, '/api/payments/aifo/callback') !== 0) {
    $aifoReturn = $_POST ?: $_GET;
    $hasAifoReturn = !empty($aifoReturn['invoice']) && !empty($aifoReturn['sum']) && !empty($aifoReturn['http_auth_signature']);
    if ($hasAifoReturn) {
        require_once ROOT_DIR . '/src/db.php';
        require_once ROOT_DIR . '/src/site_db.php';
        require_once ROOT_DIR . '/src/payments_runtime.php';
        try {
            $paymentsPdo = getPaymentsPdo($config);
            initPaymentsDatabase($paymentsPdo);
            initNotificationsDatabase($paymentsPdo);
            $aifoReturnResult = processAifoCallback($paymentsPdo, $aifoReturn, $currentLang, true);
            if (!empty($aifoReturnResult['ok'])) {
                header('Location: /' . $currentLang, true, 302);
                exit;
            }
            if (function_exists('awesomeLog')) {
                awesomeLog('error', 'AIFO browser return rejected', [
                    'code' => $aifoReturnResult['code'] ?? 500,
                    'message' => $aifoReturnResult['message'] ?? 'Unknown AIFO return error',
                    'provider' => 'aifo',
                ]);
            }
        } catch (Throwable $e) {
            if (function_exists('awesomeLog')) {
                awesomeLog('critical', 'AIFO browser return failed', [
                    'error' => $e->getMessage(),
                    'provider' => 'aifo',
                ]);
            }
        }
    }
}

if (strpos($path, '/api/admin/') === 0) {
    $adminApiMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $adminGetRoutes = [
        '/api/admin/users/roles',
        '/api/admin/shop/backup/list',
        '/api/admin/shop/backup/download',
    ];
    if ($adminApiMethod === 'GET' && !in_array($path, $adminGetRoutes, true)) {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    if (!in_array($adminApiMethod, ['GET', 'POST'], true)) {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    requireSameOriginRequest();
}

// Steam auth
if ($path === '/api/auth/steam') {
    enforceRateLimit('api_auth_steam', 40, 60);
    require ROOT_DIR . '/src/auth.php';
    steamLogin($config);
    exit;
}

if ($path === '/api/auth/steam/return') {
    enforceRateLimit('api_auth_steam_return', 40, 60);
    // Extract query string from REQUEST_URI (nginx workaround)
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $queryString = '';
    if (strpos($requestUri, '?') !== false) {
        $queryString = substr($requestUri, strpos($requestUri, '?') + 1);
    }
    parse_str($queryString, $parsedQuery);
    
    // Also try POST data
    $rawPostData = file_get_contents('php://input');
    parse_str($rawPostData, $parsedPost);
    
    // Merge all sources into $_GET for auth.php
    $_GET = array_merge($parsedQuery, $parsedPost, $_GET);
    
    require ROOT_DIR . '/src/auth.php';
    steamReturn($config);
    exit;
}

// Logout
if ($path === '/api/logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireSameOriginRequest();
    if (!empty($_SESSION['steam_user']['steamid'])) {
        awesomeLog('info', 'Steam user signed out', ['steamid' => $_SESSION['steam_user']['steamid']]);
    }
    destroyCurrentSession();
    $redirectPath = sanitizeLocalRedirectPath((string)($_POST['redirect'] ?? ''), '/' . $currentLang);
    header('Location: ' . $redirectPath);
    exit;
}

if ($path === '/api/logout') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Delete account
if ($path === '/api/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireSameOriginRequest();
    if (isset($_SESSION['steam_user'])) {
        require ROOT_DIR . '/src/db.php';
        $steamid = $_SESSION['steam_user']['steamid'];
        $pdo = getDb($config);
        $tables = [
            'wp_player_agents',
            'wp_player_gloves',
            'wp_player_knife',
            'wp_player_music',
            'wp_player_skins',
        ];
        foreach ($tables as $table) {
            $stmt = $pdo->prepare("DELETE FROM `{$table}` WHERE steamid = :steamid");
            $stmt->execute(['steamid' => $steamid]);
        }
    }
    destroyCurrentSession();
    header('Location: /' . $currentLang);
    exit;
}

if ($path === '/api/delete') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Weapon API (AJAX replacement for Socket.IO)
if (strpos($path, '/api/weapon/') === 0) {
    enforceRateLimit('api_weapon', 180, 60);
    requireSameOriginRequest();
    require_once ROOT_DIR . '/src/api.php';
    handleWeaponApi($path, $config);
    exit;
}

// Optional module APIs must degrade to a JSON 404 instead of crashing the application.
foreach ([
    '/api/admin/shop' => 'shop',
    '/api/shop' => 'shop',
    '/api/admin/punishment' => 'punishment',
    '/api/punishment' => 'punishment',
    '/api/admin/report' => 'report',
    '/api/report' => 'report',
    '/api/admin/request' => 'request',
    '/api/request' => 'request',
] as $optionalApiPrefix => $optionalApiModule) {
    if (($path === $optionalApiPrefix || str_starts_with($path, $optionalApiPrefix . '/')) && !awesomeModuleInstalled($optionalApiModule)) {
        jsonResponse(['success' => false, 'error' => 'Module is not installed'], 404);
    }
}

// Report API
if (strpos($path, '/api/report/') === 0) {
    enforceRateLimit('api_report', 180, 60);
    require_once ROOT_DIR . '/modules/report/api.php';
    handleReportApi($path, $config);
    exit;
}

// Request API
if (strpos($path, '/api/request/') === 0) {
    enforceRateLimit('api_request', 180, 60);
    require_once ROOT_DIR . '/modules/request/api.php';
    handleRequestApi($path, $config);
    exit;
}

if (strpos($path, '/api/admin/') === 0 && strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
    requireSameOriginRequest();
}

if ($path === '/api/admin/report/save') {
    enforceRateLimit('api_admin_report_save', 20, 60);
    require_once ROOT_DIR . '/modules/report/api.php';
    handleReportApi($path, $config);
    exit;
}

// SEO helpers
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: public, max-age=86400');
    $configuredBase = rtrim((string)($config['base_url'] ?? ''), '/');
    if (!preg_match('~^https?://~i', $configuredBase)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $configuredBase = $scheme . '://' . safeRequestAuthority('localhost');
    }
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /api/\n";
    echo "Disallow: /*/api/\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /admin\n";
    echo "Disallow: /*/admin/\n";
    echo "Disallow: /*/admin\n";
    echo "Disallow: /*/profile\n";
    echo "Disallow: /*/request\n";
    echo "Disallow: /*/report\n";
    echo "Disallow: /*/payment-gateway\n";
    echo "Disallow: /*/go/\n";
    echo "Sitemap: {$configuredBase}/sitemap.xml\n";
    exit;
}

if ($path === '/api/admin/request/save') {
    enforceRateLimit('api_admin_request_save', 20, 60);
    require_once ROOT_DIR . '/modules/request/api.php';
    handleRequestAdminApi($path, $config);
    exit;
}

if ($path === '/sitemap.xml') {
    header('Content-Type: application/xml; charset=UTF-8');
    header('Cache-Control: public, max-age=3600');
    $base = rtrim((string)($config['base_url'] ?? ''), '/');
    if (!preg_match('~^https?://~i', $base)) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = $scheme . '://' . safeRequestAuthority('localhost');
    }
    $routes = [
        ['path' => '/', 'priority' => '1.0', 'changefreq' => 'daily', 'file' => ROOT_DIR . '/modules/home/view.php'],
        ['path' => '/skins', 'priority' => '0.8', 'changefreq' => 'weekly', 'file' => ROOT_DIR . '/modules/skins/view.php'],
        ['path' => '/legal?section=offer', 'priority' => '0.3', 'changefreq' => 'monthly', 'file' => ROOT_DIR . '/modules/legal/view.php'],
        ['path' => '/legal?section=privacy', 'priority' => '0.3', 'changefreq' => 'monthly', 'file' => ROOT_DIR . '/modules/legal/view.php'],
        ['path' => '/legal?section=cookies', 'priority' => '0.3', 'changefreq' => 'monthly', 'file' => ROOT_DIR . '/modules/legal/view.php'],
        ['path' => '/legal?section=contacts', 'priority' => '0.3', 'changefreq' => 'monthly', 'file' => ROOT_DIR . '/modules/legal/view.php'],
    ];
    if (!empty($config['leaderboard']['enabled'])) {
        $routes[] = ['path' => '/leaderboard', 'priority' => '0.8', 'changefreq' => 'hourly', 'file' => ROOT_DIR . '/modules/leaderboard/view.php'];
    }
    if (!isset($config['punishment']['enabled']) || !empty($config['punishment']['enabled'])) {
        $routes[] = ['path' => '/punishment', 'priority' => '0.7', 'changefreq' => 'hourly', 'file' => ROOT_DIR . '/modules/punishment/view.php'];
    }
    if (!empty($config['shop']['enabled'])) {
        $routes[] = ['path' => '/shop', 'priority' => '0.7', 'changefreq' => 'daily', 'file' => ROOT_DIR . '/modules/shop/view.php'];
    }
    $defaultLanguage = in_array((string)($config['lang'] ?? ''), $supportedLangs, true) ? (string)$config['lang'] : 'en';
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n";
    foreach ($routes as $route) {
        $suffix = $route['path'] === '/' ? '/' : $route['path'];
        $lastmod = is_file($route['file']) ? gmdate('Y-m-d', (int)filemtime($route['file'])) : gmdate('Y-m-d');
        foreach ($supportedLangs as $lng) {
            $loc = $base . '/' . rawurlencode($lng) . $suffix;
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            echo "    <lastmod>{$lastmod}</lastmod>\n";
            echo "    <changefreq>{$route['changefreq']}</changefreq>\n";
            echo "    <priority>{$route['priority']}</priority>\n";
            foreach ($supportedLangs as $altLang) {
                $alt = $base . '/' . rawurlencode($altLang) . $suffix;
                echo "    <xhtml:link rel=\"alternate\" hreflang=\"" . htmlspecialchars($altLang, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "\" href=\"" . htmlspecialchars($alt, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "\"/>\n";
            }
            $xDefault = $base . '/' . rawurlencode($defaultLanguage) . $suffix;
            echo "    <xhtml:link rel=\"alternate\" hreflang=\"x-default\" href=\"" . htmlspecialchars($xDefault, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "\"/>\n";
            echo "  </url>\n";
        }
    }
    echo "</urlset>\n";
    exit;
}

// Admin save API
    if ($path === '/api/admin/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_save', 30, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    
    // Update config with admin settings
    if (isset($data['name'])) $config['name'] = $data['name'];
    if (isset($data['pageTitle'])) $config['pageTitle'] = $data['pageTitle'];
    if (isset($data['metaDescription'])) $config['metaDescription'] = $data['metaDescription'];
    if (isset($data['lang'])) $config['lang'] = in_array($data['lang'], ['ru', 'en', 'uk', 'pl'], true) ? $data['lang'] : ($config['lang'] ?? 'en');
    if (isset($data['enabled_languages']) && is_array($data['enabled_languages'])) {
        $enabledLanguages = array_values(array_unique(array_filter(array_map(static function ($lang): string {
            return in_array((string)$lang, ['ru', 'en', 'uk', 'pl'], true) ? (string)$lang : '';
        }, $data['enabled_languages']))));
        $config['enabled_languages'] = $enabledLanguages ?: ['ru', 'en'];
    }
    if (isset($data['steamId'])) $config['steamId'] = preg_replace('/[^0-9]/', '', (string)$data['steamId']);
    if (isset($data['STEAMAPIKEY'])) $config['STEAMAPIKEY'] = trim((string)$data['STEAMAPIKEY']);
    if (isset($data['timezone'])) $config['timezone'] = trim((string)$data['timezone']);
    if (isset($data['steam_profile_refresh_seconds'])) $config['steam_profile_refresh_seconds'] = max(0, (int)$data['steam_profile_refresh_seconds']);
    if (isset($data['support_email'])) $config['support_email'] = sanitizeEmailAddress((string)$data['support_email']);
    if (isset($data['business_email'])) $config['business_email'] = sanitizeEmailAddress((string)$data['business_email']);
    if (!isset($config['maintenance']) || !is_array($config['maintenance'])) {
        $config['maintenance'] = [];
    }
    if (array_key_exists('maintenance_enabled', $data)) {
        $config['maintenance']['enabled'] = !empty($data['maintenance_enabled']);
    }
    if (array_key_exists('maintenance_hours', $data)) {
        $hours = trim((string)$data['maintenance_hours']);
        if ($hours === '' || (float)$hours <= 0) {
            $config['maintenance']['disable_at'] = '';
        } else {
            $config['maintenance']['disable_at'] = date('Y-m-d H:i:s', time() + (int)round(((float)$hours) * 3600));
        }
    }
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true]);
}

// Admin add server API
if ($path === '/api/admin/servers/add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_servers_add', 30, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    $name = normalizeSingleLineText((string)($data['name'] ?? ''), 80);
    $ip = normalizeNetworkHost((string)($data['ip'] ?? ''));
    $port = (int)($data['port'] ?? 27015);
    $rcon = normalizeSingleLineText((string)($data['rcon'] ?? ''), 255);
    $vipSid = max(1, (int)($data['vip_sid'] ?? 1));
    $punishmentSid = max(1, (int)($data['punishment_sid'] ?? 1));
    $mode = strtoupper(trim((string)($data['mode'] ?? 'PUBLIC')));
    $tag = normalizeSingleLineText((string)($data['tag'] ?? ''), 64);
    
    if ($name === '' || $ip === '' || $port < 1 || $port > 65535) {
        jsonResponse(['success' => false, 'message' => 'Valid name, host and port are required'], 400);
    }
    
    if (!isset($config['servers'])) {
        $config['servers'] = [];
    }
    
    $config['servers'][] = [
        'name' => $name,
        'ip' => $ip,
        'port' => $port,
        'rcon' => $rcon,
        'vip_sid' => $vipSid,
        'punishment_sid' => $punishmentSid,
        'mode' => $mode !== '' ? $mode : 'PUBLIC',
        'tag' => $tag,
    ];
    
    // Save to site database if available
    if (!empty($config['siteDB'])) {
        try {
            require_once ROOT_DIR . '/src/site_db.php';
            $sitePdo = getSiteDb($config);
            addServer($sitePdo, $name, $ip, $port, $rcon, $vipSid, $punishmentSid, $mode, $tag);
        } catch (Exception $e) {
            error_log('Failed to save server to site database: ' . $e->getMessage());
        }
    }
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true]);
}

// Admin update server API
if ($path === '/api/admin/servers/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_servers_update', 30, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $data = getJsonBody();
    $index = (int)($data['index'] ?? -1);
    $dbId = (int)($data['db_id'] ?? 0);
    $name = normalizeSingleLineText((string)($data['name'] ?? ''), 80);
    $ip = normalizeNetworkHost((string)($data['ip'] ?? ''));
    $port = (int)($data['port'] ?? 27015);
    $rcon = normalizeSingleLineText((string)($data['rcon'] ?? ''), 255);
    $vipSid = max(1, (int)($data['vip_sid'] ?? 1));
    $punishmentSid = max(1, (int)($data['punishment_sid'] ?? 1));
    $mode = strtoupper(trim((string)($data['mode'] ?? 'PUBLIC')));
    $tag = normalizeSingleLineText((string)($data['tag'] ?? ''), 64);

    if (!isset($config['servers'][$index])) {
        jsonResponse(['success' => false, 'message' => 'Server not found'], 404);
    }

    if ($name === '' || $ip === '' || $port < 1 || $port > 65535) {
        jsonResponse(['success' => false, 'message' => 'Valid name, host and port are required'], 400);
    }

    $config['servers'][$index] = array_merge($config['servers'][$index], [
        'name' => $name,
        'ip' => $ip,
        'port' => $port,
        'rcon' => $rcon,
        'vip_sid' => $vipSid,
        'punishment_sid' => $punishmentSid,
        'mode' => $mode !== '' ? $mode : 'PUBLIC',
        'tag' => $tag,
    ]);

    if (!empty($config['siteDB'])) {
        try {
            require_once ROOT_DIR . '/src/site_db.php';
            $sitePdo = getSiteDb($config);
            if ($dbId > 0) {
                updateServer($sitePdo, $dbId, $name, $ip, $port, $rcon, $vipSid, $punishmentSid, $mode, $tag);
            }
        } catch (Exception $e) {
            error_log('Failed to update server in site database: ' . $e->getMessage());
        }
    }

    $result = writeJsonFileAtomic($configPath, $config);
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }

    jsonResponse(['success' => true]);
}

// Admin remove server API
if ($path === '/api/admin/servers/remove' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_servers_remove', 30, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    $index = (int)($data['index'] ?? -1);
    
    if (!isset($config['servers'][$index])) {
        jsonResponse(['success' => false, 'message' => 'Server not found']);
    }
    
    $serverToRemove = $config['servers'][$index];

    // Save to site database if available
    if (!empty($config['siteDB'])) {
        try {
            require_once ROOT_DIR . '/src/site_db.php';
            $sitePdo = getSiteDb($config);
            $dbServers = getServers($sitePdo);
            foreach ($dbServers as $dbServer) {
                if (
                    (string)($dbServer['name'] ?? '') === (string)($serverToRemove['name'] ?? '') &&
                    (string)($dbServer['ip'] ?? '') === (string)($serverToRemove['ip'] ?? '') &&
                    (int)($dbServer['port'] ?? 0) === (int)($serverToRemove['port'] ?? 0)
                ) {
                    removeServer($sitePdo, (int)$dbServer['id']);
                    break;
                }
            }
        } catch (Exception $e) {
            error_log('Failed to remove server from site database: ' . $e->getMessage());
        }
    }
    
    array_splice($config['servers'], $index, 1);
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true]);
}

// Server status query API
if ($path === '/api/server/status') {
    enforceRateLimit('api_server_status', 90, 60);
    require ROOT_DIR . '/src/sourcequery.php';
    
    $index = (int)($_GET['index'] ?? -1);
    $servers = $config['servers'] ?? [];
    
    if (!isset($servers[$index])) {
        jsonResponse(['online' => false, 'error' => 'Server not found']);
    }
    
    $server = $servers[$index];
    $info = queryServer($server['ip'], $server['port']);
    
    jsonResponse($info);
}

if (!function_exists('awesomeNormalizeDbProfileInput')) {
    function awesomeNormalizeDbProfileInput(array $profile, string $type = 'main'): array
    {
        $normalized = [
            'id' => preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($profile['id'] ?? '')) ?: ('db_' . substr(md5(json_encode($profile)), 0, 10)),
            'label' => trim((string)($profile['label'] ?? '')) ?: 'Connection',
            'tag' => trim((string)($profile['tag'] ?? '')),
            'host' => normalizeNetworkHost((string)($profile['host'] ?? 'localhost')) ?: 'localhost',
            'port' => max(1, min(65535, (int)($profile['port'] ?? 3306) ?: 3306)),
            'database' => normalizeDatabaseName((string)($profile['database'] ?? '')),
            'user' => normalizeDatabaseName((string)($profile['user'] ?? '')),
            'password' => (string)($profile['password'] ?? ''),
        ];
        if ($type === 'levelranks') {
            $normalized['enabled'] = !empty($profile['enabled']);
            $normalized['table'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($profile['table'] ?? 'lvl_base')) ?: 'lvl_base';
        }
        if ($type === 'adminsystem') {
            $normalized['enabled'] = !empty($profile['enabled']);
            $normalized['prefix'] = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($profile['prefix'] ?? 'as_')) ?: 'as_';
        }
        if ($type === 'vip' || $type === 'iksadmin' || $type === 'iksadminnew') {
            $normalized['enabled'] = !empty($profile['enabled']);
        }
        return $normalized;
    }

    function awesomeNormalizeDbProfilesInput(array $profiles, string $type = 'main'): array
    {
        $normalized = [];
        foreach ($profiles as $profile) {
            if (!is_array($profile)) {
                continue;
            }
            $item = awesomeNormalizeDbProfileInput($profile, $type);
            if ($item['database'] === '' && $item['user'] === '' && $item['host'] === 'localhost' && $item['tag'] === '') {
                continue;
            }
            $normalized[] = $item;
        }
        return array_values($normalized);
    }

    function awesomeResolveActiveDbProfileInput(array $data, string $type = 'main'): array
    {
        $profiles = [];
        if (!empty($data['profiles']) && is_array($data['profiles'])) {
            $profiles = awesomeNormalizeDbProfilesInput($data['profiles'], $type);
        }
        if (!empty($profiles)) {
            $activeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($data['active_profile_id'] ?? ''));
            foreach ($profiles as $profile) {
                if ($activeId !== '' && $profile['id'] === $activeId) {
                    return $profile;
                }
            }
            return $profiles[0];
        }
        return awesomeNormalizeDbProfileInput($data, $type);
    }
}

// Admin database test API
if ($path === '/api/admin/database/test' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_database_test', 20, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    $activeProfile = awesomeResolveActiveDbProfileInput($data, (string)($data['type'] ?? 'main'));
    $host = $activeProfile['host'] ?? 'localhost';
    $port = (int)($activeProfile['port'] ?? 3306);
    $database = $activeProfile['database'] ?? '';
    $dbUser = $activeProfile['user'] ?? '';
    $dbPass = $activeProfile['password'] ?? '';
    
    if (empty($database)) {
        jsonResponse(['success' => false, 'message' => 'Database name is required']);
    }
    
    try {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);
        $testPdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        
        // If LevelRanks, check table exists
        if (($data['type'] ?? '') === 'levelranks' && !empty($activeProfile['table'])) {
            $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$activeProfile['table']);
            $stmt = $testPdo->query("SHOW TABLES LIKE '" . $table . "'");
            if ($stmt->rowCount() === 0) {
                jsonResponse(['success' => false, 'message' => 'Connected, but table \'' . $table . '\' not found']);
            }
            $count = $testPdo->query("SELECT COUNT(*) FROM `" . $table . "`")->fetchColumn();
            jsonResponse(['success' => true, 'message' => 'Connected! Table has ' . $count . ' rows']);
        }

        if (($data['type'] ?? '') === 'adminsystem') {
            $prefix = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($activeProfile['prefix'] ?? 'as_')) ?: 'as_';
            jsonResponse(['success' => true, 'message' => 'Connection successful! Prefix: ' . $prefix]);
        }

        if (in_array(($data['type'] ?? ''), ['vip', 'iksadmin', 'iksadminnew'], true)) {
            jsonResponse(['success' => true, 'message' => 'Connection successful!']);
        }
        
        jsonResponse(['success' => true, 'message' => 'Connection successful!']);
    } catch (PDOException $e) {
        awesomeLog('warning', 'Admin database test failed', ['error' => $e->getMessage(), 'type' => (string)($data['type'] ?? '')]);
        jsonResponse(['success' => false, 'message' => 'Connection failed']);
    }
}

// Admin database save API
if ($path === '/api/admin/database/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_database_save', 20, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    $type = $data['type'] ?? '';
    $profiles = !empty($data['profiles']) && is_array($data['profiles'])
        ? awesomeNormalizeDbProfilesInput($data['profiles'], (string)$type)
        : [];
    $activeProfile = !empty($profiles)
        ? awesomeResolveActiveDbProfileInput($data, (string)$type)
        : [];
    
    if ($type === 'main') {
        if (!empty($profiles)) {
            $config['DB'] = [
                'host' => $activeProfile['host'] ?? 'localhost',
                'port' => (int)($activeProfile['port'] ?? 3306),
                'database' => $activeProfile['database'] ?? '',
                'user' => $activeProfile['user'] ?? '',
                'password' => $activeProfile['password'] ?? '',
                'label' => $activeProfile['label'] ?? 'Main connection',
                'tag' => $activeProfile['tag'] ?? '',
                'active_profile_id' => $activeProfile['id'] ?? '',
                'profiles' => $profiles,
            ];
        } else {
            $config['DB'] = [
                'host' => $data['host'] ?? 'localhost',
                'port' => (int)($data['port'] ?? 3306),
                'database' => $data['database'] ?? '',
                'user' => $data['user'] ?? '',
                'password' => $data['password'] ?? '',
            ];
        }
    } elseif ($type === 'site') {
        $config['siteDB'] = [
            'host' => $data['host'] ?? 'localhost',
            'port' => (int)($data['port'] ?? 3306),
            'database' => $data['database'] ?? '',
            'user' => $data['user'] ?? '',
            'password' => $data['password'] ?? '',
        ];
    } elseif ($type === 'levelranks') {
        if (!empty($profiles)) {
            $config['levelranks'] = [
                'enabled' => !empty($activeProfile['enabled']),
                'host' => $activeProfile['host'] ?? 'localhost',
                'port' => (int)($activeProfile['port'] ?? 3306),
                'database' => $activeProfile['database'] ?? '',
                'table' => $activeProfile['table'] ?? 'lvl_base',
                'user' => $activeProfile['user'] ?? '',
                'password' => $activeProfile['password'] ?? '',
                'label' => $activeProfile['label'] ?? 'LevelRanks',
                'tag' => $activeProfile['tag'] ?? '',
                'active_profile_id' => $activeProfile['id'] ?? '',
                'profiles' => $profiles,
            ];
        } else {
            $config['levelranks'] = [
                'enabled' => !empty($data['enabled']),
                'host' => $data['host'] ?? 'localhost',
                'port' => (int)($data['port'] ?? 3306),
                'database' => $data['database'] ?? '',
                'table' => $data['table'] ?? 'lvl_base',
                'user' => $data['user'] ?? '',
                'password' => $data['password'] ?? '',
            ];
        }
    } elseif ($type === 'adminsystem') {
        if (!empty($profiles)) {
            $config['adminsystem'] = [
                'enabled' => !empty($activeProfile['enabled']),
                'host' => $activeProfile['host'] ?? 'localhost',
                'port' => (int)($activeProfile['port'] ?? 3306),
                'database' => $activeProfile['database'] ?? '',
                'user' => $activeProfile['user'] ?? '',
                'password' => $activeProfile['password'] ?? '',
                'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($activeProfile['prefix'] ?? 'as_')) ?: 'as_',
                'label' => $activeProfile['label'] ?? 'Admin System',
                'tag' => $activeProfile['tag'] ?? '',
                'active_profile_id' => $activeProfile['id'] ?? '',
                'profiles' => $profiles,
            ];
        } else {
            $config['adminsystem'] = [
                'enabled' => !empty($data['enabled']),
                'host' => $data['host'] ?? 'localhost',
                'port' => (int)($data['port'] ?? 3306),
                'database' => $data['database'] ?? '',
                'user' => $data['user'] ?? '',
                'password' => $data['password'] ?? '',
                'prefix' => preg_replace('/[^a-zA-Z0-9_]/', '', (string)($data['prefix'] ?? 'as_')) ?: 'as_',
            ];
        }
    } elseif ($type === 'vip' || $type === 'iksadmin' || $type === 'iksadminnew') {
        $targetKey = $type;
        if (!empty($profiles)) {
            $config[$targetKey] = [
                'enabled' => !empty($activeProfile['enabled']),
                'host' => $activeProfile['host'] ?? 'localhost',
                'port' => (int)($activeProfile['port'] ?? 3306),
                'database' => $activeProfile['database'] ?? '',
                'user' => $activeProfile['user'] ?? '',
                'password' => $activeProfile['password'] ?? '',
                'label' => $activeProfile['label'] ?? ucfirst($targetKey),
                'tag' => $activeProfile['tag'] ?? '',
                'active_profile_id' => $activeProfile['id'] ?? '',
                'profiles' => $profiles,
            ];
        } else {
            $config[$targetKey] = [
                'enabled' => !empty($data['enabled']),
                'host' => $data['host'] ?? 'localhost',
                'port' => (int)($data['port'] ?? 3306),
                'database' => $data['database'] ?? '',
                'user' => $data['user'] ?? '',
                'password' => $data['password'] ?? '',
            ];
        }
    } else {
        jsonResponse(['success' => false, 'message' => 'Invalid type']);
    }
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true, 'message' => 'Saved!']);
}

// Admin template save API
if ($path === '/api/admin/template/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_template_save', 20, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    $blocks = [];
    foreach (($data['blocks'] ?? []) as $block) {
        $blocks[] = [
            'id' => $block['id'] ?? '',
            'order' => (int)($block['order'] ?? 0),
            'visible' => !empty($block['visible']),
        ];
    }
    
    $config['template'] = ['blocks' => $blocks];
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true, 'message' => $currentLang === 'ru' ? 'Шаблон сохранён!' : 'Template saved!']);
}

// Admin information save API
if ($path === '/api/admin/information/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_information_save', 20, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    $blocks = [];
    foreach (($data['blocks'] ?? []) as $block) {
        $b = ['type' => $block['type'] ?? 'text'];
        if (isset($block['content'])) $b['content'] = $block['content'];
        if (isset($block['level'])) $b['level'] = $block['level'];
        if (isset($block['url'])) $b['url'] = $block['url'];
        if (isset($block['style'])) $b['style'] = $block['style'];
        $blocks[] = $b;
    }
    
    $config['information'] = ['blocks' => $blocks];
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true, 'message' => $currentLang === 'ru' ? 'Информация сохранена!' : 'Information saved!']);
}

if ($path === '/api/admin/leaderboard/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_leaderboard_save', 20, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $data = getJsonBody();
    $existing = awesomeLeaderboardConfig($config);
    $config['leaderboard'] = [
        'enabled' => !empty($data['enabled']),
        'title' => trim((string)($data['title'] ?? $existing['title'])),
        'subtitle' => trim((string)($data['subtitle'] ?? $existing['subtitle'])),
        'hide_modes' => !empty($data['hide_modes']),
        'default_period' => in_array((string)($data['default_period'] ?? 'month'), ['month', 'global'], true) ? (string)($data['default_period'] ?? 'month') : 'month',
        'rank_icon_pack' => in_array((string)($data['rank_icon_pack'] ?? 'classic'), ['classic', 'premier', 'custom'], true) ? (string)($data['rank_icon_pack'] ?? 'classic') : 'classic',
        'custom_rank_folder' => trim((string)($data['custom_rank_folder'] ?? '')),
        'rows_limit' => max(10, min(100, (int)($data['rows_limit'] ?? 25))),
    ];

    $result = writeJsonFileAtomic($configPath, $config);
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }

    jsonResponse(['success' => true, 'message' => $currentLang === 'ru' ? 'Настройки лидерборда сохранены!' : 'Leaderboard settings saved!']);
}

// Admin navigation save API
if ($path === '/api/admin/navigation/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_navigation_save', 20, 60);
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    
    $data = getJsonBody();
    
    $navbar = [];
    foreach (($data['navbar'] ?? []) as $item) {
        if (!empty($item['name']) && !empty($item['path'])) {
            $navbar[] = [
                'name' => $item['name'],
                'path' => $item['path'],
                'sort' => (int)($item['sort'] ?? 0),
                'icon' => $item['icon'] ?? '',
            ];
        }
    }
    
    $footer = [];
    foreach (($data['footer'] ?? []) as $item) {
        if (!empty($item['name']) && !empty($item['path'])) {
            $footer[] = [
                'name' => $item['name'],
                'path' => $item['path'],
                'sort' => (int)($item['sort'] ?? 0),
                'icon' => $item['icon'] ?? '',
            ];
        }
    }
    
    // Save to config.json
    $config['navigation'] = [
        'navbar' => $navbar,
        'footer' => $footer,
    ];
    
    // Save footer settings (text, custom links, social)
    if (isset($data['footerSettings'])) {
        $fs = $data['footerSettings'];
        $config['footer'] = [
            'text' => $fs['text'] ?? '',
            'links' => $fs['links'] ?? [],
            'groups' => $fs['groups'] ?? [],
            'social' => $fs['social'] ?? [],
        ];
    }
    
    // Save to site database if available
    if (!empty($config['siteDB'])) {
        try {
        require_once ROOT_DIR . '/src/site_db.php';
        $sitePdo = getSiteDb($config);
        initSiteDatabase($sitePdo);
        saveNavbarItems($sitePdo, $navbar);
        saveFooterItems($sitePdo, $footer);
            if (isset($data['footerSettings'])) {
                saveFooterSettings($sitePdo, $fs);
            }
        } catch (Exception $e) {
            error_log('Failed to save to site database: ' . $e->getMessage());
        }
    }
    
    $result = writeJsonFileAtomic($configPath, $config);
    
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }
    
    jsonResponse(['success' => true, 'message' => 'Navigation saved!']);
}

// Admin users API
if ($path === '/api/admin/users/ban' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_users_ban', 30, 60);
    awesomeAdminRequire($config);

    $data = getJsonBody();
    $steamId = preg_replace('/[^0-9]/', '', (string)($data['steamid'] ?? ''));
    $banned = !empty($data['banned']);
    $reason = trim((string)($data['reason'] ?? ''));
    $admin = (string)($_SESSION['steam_user']['steamid'] ?? '');

    if ($steamId === '') {
        jsonResponse(['success' => false, 'message' => 'SteamID is required'], 422);
    }
    if ($banned && $admin !== '' && $steamId === $admin) {
        jsonResponse(['success' => false, 'message' => 'You cannot ban yourself'], 422);
    }

    if (!awesomeSetUserBan($steamId, $banned, $reason, $admin)) {
        jsonResponse(['success' => false, 'message' => 'User not found'], 404);
    }

    jsonResponse(['success' => true, 'message' => $banned ? 'User banned' : 'User unbanned']);
}

if ($path === '/api/admin/users/roles' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    enforceRateLimit('api_admin_users_roles_get', 60, 60);
    awesomeAdminRequire($config);
    jsonResponse(['success' => true, 'roles' => awesomeGetRoles()]);
}

if ($path === '/api/admin/users/roles' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_users_roles_save', 30, 60);
    awesomeAdminRequire($config);
    $data = getJsonBody();

    try {
        $role = awesomeSaveRole($data);
        awesomeLog('info', 'Admin saved user role', ['admin' => $_SESSION['steam_user']['steamid'] ?? '', 'role_id' => $role['id']]);
        jsonResponse(['success' => true, 'role' => $role]);
    } catch (Throwable $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
    }
}

if ($path === '/api/admin/users/roles/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_users_roles_delete', 20, 60);
    awesomeAdminRequire($config);
    $data = getJsonBody();
    $roleId = (string)($data['id'] ?? '');
    if ($roleId === '') {
        jsonResponse(['success' => false, 'message' => 'Role ID is required'], 422);
    }

    awesomeDeleteRole($roleId);
    awesomeLog('warning', 'Admin deleted user role', ['admin' => $_SESSION['steam_user']['steamid'] ?? '', 'role_id' => $roleId]);
    jsonResponse(['success' => true]);
}

if ($path === '/api/admin/users/tag' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_users_tag_save', 30, 60);
    awesomeAdminRequire($config);
    $data = getJsonBody();
    $steamId = preg_replace('/[^0-9]/', '', (string)($data['steamid'] ?? ''));

    if ($steamId === '') {
        jsonResponse(['success' => false, 'message' => 'SteamID is required'], 422);
    }

    try {
        $assignment = awesomeSetUserTagAssignment($steamId, $data);
        awesomeLog('info', 'Admin updated user tag', ['admin' => $_SESSION['steam_user']['steamid'] ?? '', 'steamid' => $steamId, 'role_id' => $assignment['role_id'] ?? '']);
        jsonResponse(['success' => true, 'assignment' => $assignment, 'tag' => awesomeResolveUserTag(['steamid' => $steamId])]);
    } catch (Throwable $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 422);
    }
}

if ($path === '/api/admin/users/balance' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_users_balance_save', 30, 60);
    awesomeAdminRequire($config);
    require_once ROOT_DIR . '/src/payments_runtime.php';

    $data = getJsonBody();
    $steamId = preg_replace('/[^0-9]/', '', (string)($data['steamid'] ?? ''));
    $action = strtolower(trim((string)($data['action'] ?? 'add')));
    $amount = round((float)($data['amount'] ?? 0), 2);
    $reason = trim((string)($data['reason'] ?? ''));

    if ($steamId === '') {
        jsonResponse(['success' => false, 'message' => 'SteamID is required'], 422);
    }
    if (!in_array($action, ['add', 'subtract', 'set'], true)) {
        jsonResponse(['success' => false, 'message' => 'Invalid balance action'], 422);
    }
    if ($amount < 0) {
        jsonResponse(['success' => false, 'message' => 'Amount must be zero or greater'], 422);
    }

    try {
        $paymentsPdo = getPaymentsPdo($config);
        initPaymentsDatabase($paymentsPdo);
        initNotificationsDatabase($paymentsPdo);

        $paymentsPdo->beginTransaction();
        $stmt = $paymentsPdo->prepare("INSERT INTO users (id, balance) VALUES (:id, 0) ON DUPLICATE KEY UPDATE id = id");
        $stmt->execute(['id' => $steamId]);

        $stmt = $paymentsPdo->prepare("SELECT balance FROM users WHERE id = :id FOR UPDATE");
        $stmt->execute(['id' => $steamId]);
        $oldBalance = round((float)($stmt->fetchColumn() ?: 0), 2);

        if ($action === 'add') {
            $newBalance = $oldBalance + $amount;
        } elseif ($action === 'subtract') {
            $newBalance = max(0, $oldBalance - $amount);
        } else {
            $newBalance = $amount;
        }
        $newBalance = round($newBalance, 2);
        $delta = round($newBalance - $oldBalance, 2);

        $stmt = $paymentsPdo->prepare("UPDATE users SET balance = :balance WHERE id = :id");
        $stmt->execute(['balance' => $newBalance, 'id' => $steamId]);

        if (abs($delta) > 0.0001) {
            $baseSymbol = getPaymentSetting($paymentsPdo, 'base_currency_symbol', 'Yu');
            createNotification(
                $paymentsPdo,
                $steamId,
                'payments',
                $delta > 0 ? 'success' : 'info',
                $currentLang === 'ru' ? 'Баланс изменён администратором' : 'Balance changed by admin',
                ($delta > 0 ? '+' : '') . number_format($delta, 2, '.', ' ') . ' ' . $baseSymbol,
                [
                    'admin' => $_SESSION['steam_user']['steamid'] ?? '',
                    'old_balance' => $oldBalance,
                    'new_balance' => $newBalance,
                    'reason' => $reason,
                    'url' => '/' . $currentLang . '/shop',
                ]
            );
        }

        $paymentsPdo->commit();
        awesomeLog('warning', 'Admin changed user balance', [
            'admin' => $_SESSION['steam_user']['steamid'] ?? '',
            'steamid' => $steamId,
            'action' => $action,
            'amount' => $amount,
            'old_balance' => $oldBalance,
            'new_balance' => $newBalance,
            'reason' => $reason,
        ]);

        jsonResponse([
            'success' => true,
            'balance' => $newBalance,
            'old_balance' => $oldBalance,
            'delta' => $delta,
        ]);
    } catch (Throwable $e) {
        if (isset($paymentsPdo) && $paymentsPdo instanceof PDO && $paymentsPdo->inTransaction()) {
            $paymentsPdo->rollBack();
        }
        awesomeLog('error', 'Admin balance update failed: ' . $e->getMessage(), ['steamid' => $steamId]);
        jsonResponse(['success' => false, 'message' => 'Balance update failed'], 500);
    }
}

// Admin logs API
if ($path === '/api/admin/logs/clear' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_logs_clear', 10, 60);
    awesomeAdminRequire($config);
    awesomeClearLogs();
    awesomeLog('info', 'Admin logs cleared', ['admin' => $_SESSION['steam_user']['steamid'] ?? '']);
    jsonResponse(['success' => true, 'message' => 'Logs cleared']);
}

if ($path === '/api/admin/punishment/remove' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_punishment_remove', 20, 60);
    awesomeAdminRequire($config);

    $data = getJsonBody();
    $table = (string)($data['table'] ?? '');
    $id = (string)($data['id'] ?? '');

    try {
        $result = awesomePunishmentRemove($config, $table, $id);
        if (empty($result['success'])) {
            jsonResponse($result, 422);
        }
        awesomeLog('warning', 'Admin removed punishment', [
            'admin' => $_SESSION['steam_user']['steamid'] ?? '',
            'table' => $table,
            'id' => $id,
        ]);
        jsonResponse($result);
    } catch (Throwable $e) {
        awesomeLog('error', 'Punishment remove failed: ' . $e->getMessage(), ['table' => $table, 'id' => $id]);
        jsonResponse(['success' => false, 'message' => 'Failed to remove punishment'], 500);
    }
}

if ($path === '/api/punishment/redeem' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_punishment_redeem', 10, 60);
    $user = $_SESSION['steam_user'] ?? null;
    if (empty($user['steamid'])) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $data = getJsonBody();
    $table = (string)($data['table'] ?? '');
    $id = (string)($data['id'] ?? '');
    try {
        $result = awesomePunishmentRedeem($config, $table, $id, (string)$user['steamid'], $currentLang);
        if (empty($result['success'])) {
            jsonResponse($result, 422);
        }
        jsonResponse($result);
    } catch (Throwable $e) {
        awesomeLog('error', 'Punishment redeem failed: ' . $e->getMessage(), ['table' => $table, 'id' => $id, 'steamid' => $user['steamid'] ?? '']);
        jsonResponse(['success' => false, 'message' => 'Failed to redeem punishment'], 500);
    }
}

if ($path === '/api/admin/punishment/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_punishment_save', 20, 60);
    awesomeAdminRequire($config);

    $data = getJsonBody();
    $config['punishment'] = awesomePunishmentConfig([
        'punishment' => is_array($data) ? $data : [],
    ]);

    $result = writeJsonFileAtomic($configPath, $config, JSON_UNESCAPED_SLASHES);
    if ($result === false) {
        jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
    }

    awesomeLog('info', 'Admin saved punishment settings', ['admin' => $_SESSION['steam_user']['steamid'] ?? '']);
    jsonResponse(['success' => true, 'punishment' => $config['punishment']]);
}

if ($path === '/api/admin/shop/backup/list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    awesomeAdminRequire($config);
    jsonResponse(['success' => true, 'backups' => awesomeShopBackupList()]);
}

if ($path === '/api/admin/shop/backup/create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_shop_backup_create', 10, 60);
    awesomeAdminRequire($config);
    $data = getJsonBody();
    $name = sanitizeUserText((string)($data['name'] ?? ''), 80, false);
    if ($name === '') {
        $name = 'Backup ' . date('d.m.Y H:i');
    }
    if (!awesomeShopWriteCacheBackup(awesomeShopConfig($config), true, $name)) {
        jsonResponse(['success' => false, 'message' => 'Failed to create backup'], 500);
    }
    $backups = awesomeShopBackupList();
    awesomeLog('info', 'Admin created shop backup', ['admin' => $_SESSION['steam_user']['steamid'] ?? '', 'name' => $name]);
    jsonResponse(['success' => true, 'backup' => $backups[0] ?? null, 'backups' => $backups]);
}

if ($path === '/api/admin/shop/backup/download' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    awesomeAdminRequire($config);
    $backupId = trim((string)($_GET['id'] ?? ''));
    $shopBackup = $backupId !== '' ? awesomeShopLoadSnapshotById($backupId) : awesomeShopConfig($config);
    if (!is_array($shopBackup)) {
        jsonResponse(['success' => false, 'message' => 'Backup not found'], 404);
    }
    $backupPayload = json_encode([
        'version' => 1,
        'id' => $backupId !== '' ? $backupId : 'current',
        'exported_at' => date(DATE_ATOM),
        'shop' => $shopBackup,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($backupPayload)) {
        jsonResponse(['success' => false, 'message' => 'Failed to create backup'], 500);
    }
    header('Content-Type: application/json; charset=UTF-8');
    $downloadName = $backupId !== '' ? $backupId : ('shop-current-' . date('Y-m-d-His'));
    header('Content-Disposition: attachment; filename="' . $downloadName . '.json"');
    header('Cache-Control: no-store');
    echo $backupPayload;
    exit;
}

if ($path === '/api/admin/shop/backup/restore' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_shop_restore', 5, 60);
    awesomeAdminRequire($config);
    $data = getJsonBody();
    $backupId = trim((string)($data['id'] ?? ''));
    $restoredShop = awesomeShopLoadSnapshotById($backupId);
    if (!is_array($restoredShop)) {
        jsonResponse(['success' => false, 'message' => 'Shop backup not found'], 404);
    }
    $currentShop = awesomeShopConfig($config);
    awesomeShopWriteCacheBackup($currentShop, true, 'Before restore ' . $backupId);
    $config['shop'] = awesomeShopConfig(['shop' => $restoredShop]);
    if (!writeJsonFileAtomic($configPath, $config, JSON_UNESCAPED_SLASHES)) {
        jsonResponse(['success' => false, 'message' => 'Failed to restore config'], 500);
    }
    awesomeShopWriteCacheBackup($config['shop'], false);
    awesomeLog('warning', 'Admin restored shop backup', ['admin' => $_SESSION['steam_user']['steamid'] ?? '', 'backup_id' => $backupId]);
    jsonResponse(['success' => true, 'shop' => $config['shop']]);
}

if ($path === '/api/admin/shop/backup/delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_shop_backup_delete', 20, 60);
    awesomeAdminRequire($config);
    $data = getJsonBody();
    $backupId = trim((string)($data['id'] ?? ''));
    if (!awesomeShopDeleteBackup($backupId)) {
        jsonResponse(['success' => false, 'message' => 'Shop backup not found'], 404);
    }
    awesomeLog('warning', 'Admin deleted shop backup', ['admin' => $_SESSION['steam_user']['steamid'] ?? '', 'backup_id' => $backupId]);
    jsonResponse(['success' => true, 'backups' => awesomeShopBackupList()]);
}

if ($path === '/api/admin/shop/save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_shop_save', 20, 60);
    awesomeAdminRequire($config);

    try {
        $data = getJsonBody();
        $shop = awesomeShopConfig(['shop' => is_array($data) ? $data : []]);
        $previousBackupSaved = awesomeShopWriteCacheBackup(awesomeShopConfig($config), true, 'Автосохранение перед изменением');
        $config['shop'] = $shop;

        $result = writeJsonFileAtomic($configPath, $config, JSON_UNESCAPED_SLASHES);
        if ($result === false) {
            jsonResponse(['success' => false, 'message' => 'Failed to write config'], 500);
        }

        $latestBackupSaved = awesomeShopWriteCacheBackup($shop, false);
        if (!$previousBackupSaved || !$latestBackupSaved) {
            awesomeLog('warning', 'Shop config saved but cache backup failed', [
                'admin' => $_SESSION['steam_user']['steamid'] ?? '',
            ]);
        }

        awesomeLog('info', 'Admin saved shop settings', ['admin' => $_SESSION['steam_user']['steamid'] ?? '']);
        jsonResponse(['success' => true, 'shop' => $shop, 'backup_saved' => $previousBackupSaved && $latestBackupSaved]);
    } catch (Throwable $e) {
        awesomeLog('error', 'Admin shop save failed: ' . $e->getMessage(), ['admin' => $_SESSION['steam_user']['steamid'] ?? '']);
        jsonResponse(['success' => false, 'message' => 'Shop save failed: ' . $e->getMessage()], 500);
    }
}

if ($path === '/api/admin/shop/clear-orders' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_shop_clear_orders', 10, 60);
    awesomeAdminRequire($config);
    $paymentsPdo = getPaymentsPdo($config);
    initPaymentsDatabase($paymentsPdo);
    awesomeShopClearOrders($paymentsPdo);
    awesomeLog('warning', 'Admin cleared shop orders', ['admin' => $_SESSION['steam_user']['steamid'] ?? '']);
    jsonResponse(['success' => true]);
}

if ($path === '/api/admin/shop/clear-logs' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_admin_shop_clear_logs', 10, 60);
    awesomeAdminRequire($config);
    awesomeClearLogs();
    awesomeLog('warning', 'Admin cleared shop logs', ['admin' => $_SESSION['steam_user']['steamid'] ?? '']);
    jsonResponse(['success' => true]);
}

if ($path === '/api/shop/purchase' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceRateLimit('api_shop_purchase', 20, 60);
    requireSameOriginRequest();
    if (empty($_SESSION['steam_user']['steamid'])) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    $data = getJsonBody();
    $productId = trim((string)($data['product_id'] ?? ''));
    $days = (int)($data['days'] ?? 0);
    $serverIds = $data['server_ids'] ?? [];
    if (!is_array($serverIds)) {
        $serverIds = [$serverIds];
    }

    $result = awesomeShopPurchase(
        $config,
        $productId,
        $days,
        (string)$_SESSION['steam_user']['steamid'],
        $serverIds,
        $currentLang
    );

    jsonResponse($result, 200);
}

// LevelRanks stats API
if ($path === '/api/levelranks/stats') {
    enforceRateLimit('api_levelranks_stats', 60, 60);
    header('Cache-Control: public, max-age=60, stale-while-revalidate=120');
    
    $lr = $config['levelranks'] ?? [];
    if (empty($lr['enabled'])) {
        jsonResponse(['enabled' => false]);
    }
    
    try {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $lr['host'], $lr['port'] ?? 3306, $lr['database']);
        $lrPdo = new PDO($dsn, $lr['user'] ?? '', $lr['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($lr['table'] ?? 'lvl_base')) ?: 'lvl_base';
        $columns = $lrPdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        $columnTypes = [];
        foreach ($columns as $column) {
            $columnTypes[(string)($column['Field'] ?? '')] = strtolower((string)($column['Type'] ?? ''));
        }
        $lastColumn = isset($columnTypes['lastconnect']) ? 'lastconnect' : (isset($columnTypes['last_connection']) ? 'last_connection' : '');

        if ($lastColumn === '') {
            $totalAll = (int)$lrPdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            $totalMonth = $totalWeek = $totalToday = 0;
        } else {
            $numericDates = (bool)preg_match('/(?:^|\b)(?:tinyint|smallint|mediumint|int|bigint|decimal|float|double)/', $columnTypes[$lastColumn]);
            $thresholds = $numericDates
                ? [strtotime(date('Y-m-01 00:00:00')), strtotime('monday this week'), strtotime('today')]
                : [date('Y-m-01 00:00:00'), date('Y-m-d 00:00:00', strtotime('monday this week')), date('Y-m-d 00:00:00')];
            $stmt = $lrPdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(`{$lastColumn}` >= ?), 0) AS month_count, COALESCE(SUM(`{$lastColumn}` >= ?), 0) AS week_count, COALESCE(SUM(`{$lastColumn}` >= ?), 0) AS today_count FROM `{$table}`");
            $stmt->execute($thresholds);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $totalAll = (int)($row['total'] ?? 0);
            $totalMonth = (int)($row['month_count'] ?? 0);
            $totalWeek = (int)($row['week_count'] ?? 0);
            $totalToday = (int)($row['today_count'] ?? 0);
        }
        
        jsonResponse([
            'enabled' => true,
            'total' => $totalAll,
            'month' => $totalMonth,
            'week' => $totalWeek,
            'today' => $totalToday,
            'source' => 'levelranks',
        ]);
    } catch (Throwable $e) {
        if ($e->getMessage() !== 'could not find driver') {
            awesomeLogThrottled('warning', 'LevelRanks stats API failed', ['error' => $e->getMessage()], 1800);
        }
        $users = awesomeGetUsers();
        $monthStart = strtotime(date('Y-m-01 00:00:00'));
        $weekStart = strtotime('monday this week');
        $todayStart = strtotime('today');
        $fallback = ['total' => count($users), 'month' => 0, 'week' => 0, 'today' => 0];
        foreach ($users as $siteUser) {
            $lastSeen = strtotime((string)($siteUser['last_seen'] ?? '')) ?: 0;
            if ($lastSeen >= $monthStart) $fallback['month']++;
            if ($lastSeen >= $weekStart) $fallback['week']++;
            if ($lastSeen >= $todayStart) $fallback['today']++;
        }
        jsonResponse(array_merge(['enabled' => true, 'source' => 'site_users', 'degraded' => true], $fallback));
    }
}

// All servers status API (for home page)
if ($path === '/api/servers') {
    enforceRateLimit('api_servers', 90, 60);
    require ROOT_DIR . '/src/sourcequery.php';
    
    $servers = $config['servers'] ?? [];
    $result = [];
    
    foreach ($servers as $i => $server) {
        $info = queryServer($server['ip'], $server['port']);
        $info['name'] = $server['name'];
        $info['ip'] = $server['ip'];
        $info['port'] = $server['port'];
        $info['index'] = $i;
        $result[] = $info;
    }
    
    jsonResponse($result);
}

// ---- PAYMENTS AND CURRENCY APIS ----
if (strpos($path, '/api/payments/') === 0 || strpos($path, '/api/admin/payments/') === 0) {
    header('Content-Type: application/json');
    $paymentMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $paymentCallbackPaths = ['/api/payments/aifo/callback', '/api/payments/anypay/callback'];
    $paymentPostPaths = ['/api/payments/calculate', '/api/payments/deposit', '/api/payments/complete-simulated'];
    if (in_array($path, $paymentPostPaths, true) && $paymentMethod !== 'POST') {
        jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
    }
    if ($paymentMethod !== 'GET' && !in_array($path, $paymentCallbackPaths, true)) {
        requireSameOriginRequest();
    }
    require_once ROOT_DIR . '/src/db.php';
    require_once ROOT_DIR . '/src/site_db.php';
    require_once ROOT_DIR . '/src/payments_runtime.php';
    try {
        $pdo = getPaymentsPdo($config);
        if (function_exists('initSiteDatabase')) {
            initSiteDatabase($pdo);
        }
        initPaymentsDatabase($pdo);
        initNotificationsDatabase($pdo);
        updateAutoRatesIfDue($pdo, $_SESSION['steam_user']['personaname'] ?? 'system');
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => 'Database connection failed'], 500);
    }

    if ($path === '/api/payments/aifo/callback') {
        enforceRateLimit('payments_aifo_callback', 300, 60);
        $callback = $_POST ?: ($_GET ?: getJsonBody());
        $aifoResult = processAifoCallback($pdo, $callback, $currentLang, false);
        if (empty($aifoResult['ok'])) {
            jsonResponse(['success' => false, 'message' => $aifoResult['message'] ?? 'AIFO callback error'], (int)($aifoResult['code'] ?? 500));
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo 'OK';
        exit;
    }

    if ($path === '/api/payments/aifo/callback-legacy-disabled') {
        jsonResponse(['success' => false, 'message' => 'Legacy callback is disabled'], 410);
        $callback = $_POST ?: getJsonBody();
        $invoice = trim((string)($callback['invoice'] ?? $callback['pay_id'] ?? $callback['external_id'] ?? ''));
        $amount = trim((string)($callback['sum'] ?? $callback['amount'] ?? ''));
        $signature = trim((string)($callback['http_auth_signature'] ?? $callback['sign'] ?? ''));
        if (!verifyAifoSignature($pdo, $invoice, $amount, $signature)) {
            jsonResponse(['success' => false, 'message' => 'Invalid AIFO signature'], 403);
        }
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :transaction_id OR external_invoice_id = :external_invoice_id LIMIT 1");
        $stmt->execute([
            'transaction_id' => $invoice,
            'external_invoice_id' => $invoice,
        ]);
        $tx = $stmt->fetch();
        if (!$tx) {
            jsonResponse(['success' => false, 'message' => 'Transaction not found'], 404);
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
            jsonResponse(['success' => false, 'message' => 'Amount mismatch'], 400);
        }
        if (strtoupper((string)($tx['currency_code'] ?? '')) !== aifoSettlementCurrencyCode()) {
            if (function_exists('awesomeLog')) {
                awesomeLog('error', 'AIFO callback currency mismatch', [
                    'transaction_id' => $tx['id'],
                    'stored_currency' => $tx['currency_code'] ?? '',
                ]);
            }
            jsonResponse(['success' => false, 'message' => 'Currency mismatch'], 400);
        }
        if ($tx['status'] !== 'success') {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare("SELECT * FROM transactions WHERE id = :id FOR UPDATE");
                $lock->execute(['id' => $tx['id']]);
                $lockedTx = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTx) {
                    $pdo->rollBack();
                    jsonResponse(['success' => false, 'message' => 'Transaction not found'], 404);
                }
                if ((string)($lockedTx['status'] ?? '') === 'success') {
                    $pdo->commit();
                    header('Content-Type: text/plain; charset=utf-8');
                    echo 'OK';
                    exit;
                }
                $tx = $lockedTx;
                claimTransactionPromo($pdo, $tx);
                $stmt = $pdo->prepare("UPDATE transactions SET status = 'success', provider_payload = :payload WHERE id = :id AND status <> 'success'");
                $stmt->execute([
                    'id' => $tx['id'],
                    'payload' => json_encode($callback, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
                updateUserBalance($pdo, $tx['user_id'], (float)$tx['final_yu']);
                createNotification(
                    $pdo,
                    (string)$tx['user_id'],
                    'payments',
                    'success',
                    $currentLang === 'ru' ? 'Баланс пополнен' : 'Balance credited',
                    ($currentLang === 'ru' ? 'Зачислено ' : 'Credited ') . number_format((float)$tx['final_yu'], 2) . ' Yu',
                    ['transaction_id' => $tx['id'], 'provider' => 'aifo', 'url' => '/' . $currentLang . '/shop']
                );
                $pdo->commit();
                try {
                    awesomeSendPaymentSuccessWebhook($pdo, $tx, ['provider' => 'aifo', 'provider_name' => 'AIFO.PRO', 'manual' => false]);
                } catch (Throwable $webhookError) {
                    awesomeLog('warning', 'Payment success webhook failed: ' . $webhookError->getMessage(), ['transaction_id' => $tx['id'], 'provider' => 'aifo']);
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Callback error'], 500);
            }
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo 'OK';
        exit;
    }

    if ($path === '/api/payments/anypay/callback') {
        enforceRateLimit('payments_anypay_callback', 300, 60);
        $callback = $_POST ?: $_GET;
        $payId = trim((string)($callback['pay_id'] ?? ''));
        $amount = trim((string)($callback['amount'] ?? ''));
        $currencyRaw = trim((string)($callback['currency'] ?? ''));
        $currency = strtolower($currencyRaw);
        $merchantId = trim((string)($callback['merchant_id'] ?? $callback['project_id'] ?? ''));
        $status = strtolower(trim((string)($callback['status'] ?? '')));
        $testMode = (string)($callback['test'] ?? '0');
        $sign = trim((string)($callback['sign'] ?? ''));
        $remoteIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));

        $projectId = trim(getPaymentSetting($pdo, 'anypay_project_id', ''));
        $secretKey = getPaymentSetting($pdo, 'anypay_secret_key', '');
        if ($payId === '') {
            jsonResponse(['success' => false, 'message' => 'AnyPay pay_id is missing'], 400);
        }

        $signatureOk = false;
        if ($sign !== '' && $secretKey !== '' && $merchantId !== '') {
            $checkSha256 = anypayNotificationSha256Sign($currency, $amount, $payId, $merchantId, $status, $secretKey);
            $checkMd5 = anypayNotificationMd5Sign($currencyRaw !== '' ? $currencyRaw : $currency, $amount, $payId, $merchantId, $secretKey);
            $checkLegacyMd5 = anypayNotificationLegacyMd5Sign($merchantId, $amount, $payId, $secretKey);
            $signatureOk = hash_equals($checkSha256, $sign) || hash_equals($checkMd5, $sign) || hash_equals($checkLegacyMd5, $sign);
        }
        $trustedIp = anypayIsTrustedNotificationIp($remoteIp);
        $apiPayment = null;
        if ($signatureOk || $trustedIp) {
            $apiPayment = anypayExtractPaymentRow(anypayFetchPayment($pdo, $payId), $payId);
        }
        $apiStatus = strtolower((string)($apiPayment['status'] ?? ''));
        $apiAmount = (string)($apiPayment['amount'] ?? $amount);
        $apiCurrency = strtolower((string)($apiPayment['currency'] ?? $currency));
        if (!$signatureOk && (!$trustedIp || !$apiPayment)) {
            jsonResponse(['success' => false, 'message' => 'AnyPay payment verification failed'], 403);
        }
        if ($projectId !== '' && $merchantId !== '' && (string)$merchantId !== (string)$projectId) {
            jsonResponse(['success' => false, 'message' => 'Invalid AnyPay merchant id'], 403);
        }
        if (!$trustedIp && function_exists('awesomeLog')) {
            awesomeLog('warning', 'AnyPay callback received from untrusted IP', [
                'ip' => $remoteIp,
                'pay_id' => $payId,
                'merchant_id' => $merchantId,
                'signature_ok' => $signatureOk,
                'provider' => 'anypay',
            ]);
        }

        if (($apiStatus ?: $status) !== 'paid') {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'OK';
            exit;
        }
        if ($testMode === '1') {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'OK';
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :id OR external_invoice_id = :external_id LIMIT 1");
        $stmt->execute(['id' => $payId, 'external_id' => $payId]);
        $tx = $stmt->fetch();

        if (!$tx) {
            jsonResponse(['success' => false, 'message' => 'Transaction not found'], 404);
        }
        $verifiedCurrency = $apiCurrency !== '' ? $apiCurrency : $currency;
        $verifiedAmount = $apiAmount !== '' ? $apiAmount : $amount;
        if (strtolower((string)$tx['currency_code']) !== strtolower((string)$verifiedCurrency) || abs((float)$tx['amount'] - (float)$verifiedAmount) > 0.01) {
            jsonResponse(['success' => false, 'message' => 'AnyPay callback data mismatch'], 400);
        }

        if ($tx['status'] !== 'success') {
            $pdo->beginTransaction();
            try {
                $lock = $pdo->prepare("SELECT * FROM transactions WHERE id = :id FOR UPDATE");
                $lock->execute(['id' => $tx['id']]);
                $lockedTx = $lock->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTx) {
                    $pdo->rollBack();
                    jsonResponse(['success' => false, 'message' => 'Transaction not found'], 404);
                }
                if ((string)($lockedTx['status'] ?? '') === 'success') {
                    $pdo->commit();
                    header('Content-Type: text/plain; charset=utf-8');
                    echo 'OK';
                    exit;
                }
                $tx = $lockedTx;
                claimTransactionPromo($pdo, $tx);
                $stmt = $pdo->prepare("UPDATE transactions SET status = 'success', provider_payload = :payload WHERE id = :id AND status <> 'success'");
                $stmt->execute([
                    'id' => $tx['id'],
                    'payload' => json_encode([
                        'callback' => $callback,
                        'api_payment' => $apiPayment,
                        'trusted_ip' => $trustedIp,
                        'remote_ip' => $remoteIp,
                        'signature_ok' => $signatureOk,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ]);
                updateUserBalance($pdo, $tx['user_id'], (float)$tx['final_yu']);
                createNotification(
                    $pdo,
                    (string)$tx['user_id'],
                    'payments',
                    'success',
                    $currentLang === 'ru' ? 'Баланс пополнен' : 'Balance credited',
                    ($currentLang === 'ru' ? 'Зачислено ' : 'Credited ') . number_format((float)$tx['final_yu'], 2) . ' Yu',
                    ['transaction_id' => $tx['id'], 'provider' => 'anypay', 'url' => '/' . $currentLang . '/shop']
                );
                $pdo->commit();
                try {
                    awesomeSendPaymentSuccessWebhook($pdo, $tx, ['provider' => 'anypay', 'provider_name' => 'AnyPay.io', 'manual' => false]);
                } catch (Throwable $webhookError) {
                    awesomeLog('warning', 'Payment success webhook failed: ' . $webhookError->getMessage(), ['transaction_id' => $tx['id'], 'provider' => 'anypay']);
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                jsonResponse(['success' => false, 'message' => 'Callback error'], 500);
            }
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo 'OK';
        exit;
    }

    $user = $_SESSION['steam_user'] ?? null;
    $isAdmin = $user && ($user['steamid'] === ($config['steamId'] ?? ''));

    if (strpos($path, '/api/admin/') === 0 && !$isAdmin) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized admin access'], 403);
    }

    $data = getJsonBody();

    // 1. Info endpoint
    if ($path === '/api/payments/info') {
        enforceRateLimit('payments_info', 120, 60);
        $steamId = $user['steamid'] ?? '';
        if ($steamId !== '') {
            reconcilePendingAifoTransactions($pdo, $steamId, $currentLang, true);
            reconcilePendingAnypayTransactions($pdo, $steamId, $currentLang, true);
        }
        $balance = $steamId ? getUserBalance($pdo, $steamId) : 0.0;
        $currs = $pdo->query("SELECT * FROM currencies ORDER BY id ASC")->fetchAll();
        $methods = $pdo->query("
            SELECT pm.*, c.code as currency_code, c.name as currency_name 
            FROM payment_methods pm
            JOIN payment_method_currencies pmc ON pmc.payment_method_id = pm.id
            JOIN currencies c ON c.id = pmc.currency_id
            WHERE pm.is_active = 1
              AND pm.name NOT IN ('CryptoBot', 'Binance Pay', 'Stripe (Cards)', 'PayPal', 'FreeKassa')
            ORDER BY pm.id ASC, c.code ASC
        ")->fetchAll();
        $methods = array_values(array_filter($methods, static function ($method) {
            $provider = strtolower((string)($method['provider'] ?? ''));
            if ($provider === 'aifo') {
                return strtoupper((string)($method['currency_code'] ?? '')) === aifoSettlementCurrencyCode();
            }
            if ($provider === 'anypay') {
                return strtoupper((string)($method['currency_code'] ?? '')) === anypaySettlementCurrencyCode();
            }
            return true;
        }));
        $sums = $pdo->query("SELECT * FROM ready_sums ORDER BY sort_order ASC, amount ASC")->fetchAll();
        $publicPromos = $pdo->query("
            SELECT code, bonus_percent, bonus_flat, min_amount, max_activations, used_activations, expires_at
            FROM promocodes
            WHERE is_public = 1
            ORDER BY created_at DESC, id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse([
            'success' => true,
            'base_currency_name' => getPaymentSetting($pdo, 'base_currency_name', 'Yoom'),
            'base_currency_symbol' => getPaymentSetting($pdo, 'base_currency_symbol', 'Yu'),
            'usd_to_yu' => (float)getPaymentSetting($pdo, 'usd_to_yu_base_rate', '40.0'),
            'user_balance' => $balance,
            'currencies' => $currs,
            'payment_methods' => $methods,
            'ready_sums' => $sums,
            'public_promocodes' => $publicPromos,
            'info_instructions' => sanitizeTrustedHtmlFragment(getPaymentSetting($pdo, 'info_instructions', ''))
        ]);
    }

    // 2. Calculate endpoint
    if ($path === '/api/payments/calculate') {
        enforceRateLimit('payments_calculate', 60, 60);
        $amountYu = (float)($data['amount_yu'] ?? 0);
        $currencyCode = trim(strtoupper($data['currency_code'] ?? ''));
        $promoCodeStr = trim($data['promo_code'] ?? '');
        if (!is_finite($amountYu) || $amountYu <= 0 || $amountYu > 100000000) {
            jsonResponse(['success' => false, 'message' => 'Invalid amount'], 400);
        }
        $stmt = $pdo->prepare("SELECT * FROM currencies WHERE code = :code");
        $stmt->execute(['code' => $currencyCode]);
        $curr = $stmt->fetch();
        if (!$curr) {
            jsonResponse(['success' => false, 'message' => 'Currency not found'], 404);
        }
        $rate = (float)$curr['rate_to_base'];
        if ($rate <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid exchange rate'], 500);
        }
        $rawExternal = $amountYu / $rate;
        $promoBonusPercent = 0.0;
        $promoBonusFlat = 0.0;
        $promoApplied = false;
        if ($promoCodeStr !== '') {
            $stmt = $pdo->prepare("SELECT * FROM promocodes WHERE code = :code");
            $stmt->execute(['code' => $promoCodeStr]);
            $promo = $stmt->fetch();
            if ($promo) {
                $now = date('Y-m-d H:i:s');
                $expired = $promo['expires_at'] && ($promo['expires_at'] < $now);
                $limitReached = $promo['max_activations'] > 0 && ($promo['used_activations'] >= $promo['max_activations']);
                $minAmountNotMet = $amountYu < (float)$promo['min_amount'];
                if (!$expired && !$limitReached && !$minAmountNotMet) {
                    $promoBonusPercent = (float)$promo['bonus_percent'];
                    $promoBonusFlat = (float)$promo['bonus_flat'];
                    $promoApplied = true;
                }
            }
        }
        $bonusYu = ($amountYu * ($promoBonusPercent / 100)) + $promoBonusFlat;
        $finalYu = $amountYu + $bonusYu;
        jsonResponse([
            'success' => true,
            'amount_yu' => $amountYu,
            'currency_code' => $currencyCode,
            'rate' => $rate,
            'raw_external' => round($rawExternal, 2),
            'promo_applied' => $promoApplied,
            'promo_bonus_percent' => $promoBonusPercent,
            'promo_bonus_flat' => $promoBonusFlat,
            'bonus_yu' => $bonusYu,
            'final_yu' => $finalYu
        ]);
    }

    // 3. Deposit endpoint
    if ($path === '/api/payments/deposit') {
        enforceRateLimit('payments_deposit_' . substr(hash('sha256', (string)($user['steamid'] ?? 'guest')), 0, 16), 20, 60);
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        $amountYu = (float)($data['amount_yu'] ?? 0);
        $currencyCode = trim(strtoupper($data['currency_code'] ?? ''));
        $paymentMethodId = (int)($data['payment_method_id'] ?? 0);
        $promoCodeStr = trim($data['promo_code'] ?? '');
        $acceptOffer = !empty($data['accept_offer']);
        if (!is_finite($amountYu) || $amountYu <= 0 || $amountYu > 100000000) {
            jsonResponse(['success' => false, 'message' => 'Invalid amount'], 400);
        }
        if (!$acceptOffer) {
            jsonResponse(['success' => false, 'message' => 'Offer agreement is required'], 400);
        }
        $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE id = :id AND is_active = 1");
        $stmt->execute(['id' => $paymentMethodId]);
        $method = $stmt->fetch();
        if (!$method) {
            jsonResponse(['success' => false, 'message' => $currentLang === 'ru' ? 'Платёжный метод не найден или отключён' : 'Payment method not found or inactive'], 404);
        }
        $stmt = $pdo->prepare("SELECT * FROM currencies WHERE code = :code");
        $stmt->execute(['code' => $currencyCode]);
        $curr = $stmt->fetch();
        if (!$curr) {
            jsonResponse(['success' => false, 'message' => 'Currency not found'], 404);
        }
        if (($method['provider'] ?? 'manual') === 'aifo') {
            $stmt = $pdo->prepare("SELECT * FROM currencies WHERE code = :code LIMIT 1");
            $stmt->execute(['code' => aifoSettlementCurrencyCode()]);
            $aifoCurrency = $stmt->fetch();
            if (!$aifoCurrency) {
                jsonResponse(['success' => false, 'message' => 'AIFO settlement currency is not configured'], 500);
            }
            if (!paymentMethodSupportsCurrency($pdo, (int)$method['id'], (int)$aifoCurrency['id'])) {
                jsonResponse(['success' => false, 'message' => 'AIFO must be linked to UAH in payment method settings'], 400);
            }
            $currencyCode = aifoSettlementCurrencyCode();
            $curr = $aifoCurrency;
        }
        if (($method['provider'] ?? 'manual') === 'anypay') {
            $stmt = $pdo->prepare("SELECT * FROM currencies WHERE code = :code LIMIT 1");
            $stmt->execute(['code' => anypaySettlementCurrencyCode()]);
            $anypayCurrency = $stmt->fetch();
            if (!$anypayCurrency) {
                jsonResponse(['success' => false, 'message' => 'AnyPay settlement currency is not configured'], 500);
            }
            if (!paymentMethodSupportsCurrency($pdo, (int)$method['id'], (int)$anypayCurrency['id'])) {
                jsonResponse(['success' => false, 'message' => 'AnyPay must be linked to RUB in payment method settings'], 400);
            }
            $currencyCode = anypaySettlementCurrencyCode();
            $curr = $anypayCurrency;
        }
        if (!paymentMethodSupportsCurrency($pdo, (int)$method['id'], (int)$curr['id'])) {
            jsonResponse(['success' => false, 'message' => 'Currency mismatch for payment method'], 400);
        }
        $rate = (float)$curr['rate_to_base'];
        if (!is_finite($rate) || $rate <= 0) {
            jsonResponse(['success' => false, 'message' => 'Invalid exchange rate'], 500);
        }
        $rawExternal = $amountYu / $rate;
        if ($rawExternal < (float)$method['min_amount'] || $rawExternal > (float)$method['max_amount']) {
            $providerTitle = trim((string)($method['name'] ?? 'Payment method'));
            jsonResponse([
                'success' => false,
                'message' => $currentLang === 'ru' 
                    ? sprintf('Сумма для %s вне лимита. Доступно: %.2f - %.2f %s. Сейчас: %.2f %s.', 
                        $providerTitle, (float)$method['min_amount'], (float)$method['max_amount'], $currencyCode, $rawExternal, $currencyCode)
                    : sprintf('Amount for %s is out of limits. Available: %.2f - %.2f %s. Current: %.2f %s.', 
                        $providerTitle, (float)$method['min_amount'], (float)$method['max_amount'], $currencyCode, $rawExternal, $currencyCode)
            ], 400);
        }
        if ($rawExternal < (float)$method['min_amount'] || $rawExternal > (float)$method['max_amount']) {
            jsonResponse([
                'success' => false, 
                'message' => $currentLang === 'ru'
                    ? sprintf('Сумма выходит за лимиты платёжной системы (%s - %s %s)', round($method['min_amount'], 2), round($method['max_amount'], 2), $currencyCode)
                    : sprintf('Amount is out of payment system limits (%s - %s %s)', round($method['min_amount'], 2), round($method['max_amount'], 2), $currencyCode)
            ], 400);
        }
        $feePercent = (float)$method['fee_percent'];
        $feeAmount = $rawExternal * ($feePercent / 100);
        $finalExternal = $rawExternal + $feeAmount;
        $promoBonusPercent = 0.0;
        $promoBonusFlat = 0.0;
        $promoApplied = false;
        if ($promoCodeStr !== '') {
            $stmt = $pdo->prepare("SELECT * FROM promocodes WHERE code = :code");
            $stmt->execute(['code' => $promoCodeStr]);
            $promo = $stmt->fetch();
            if ($promo) {
                $now = date('Y-m-d H:i:s');
                $expired = $promo['expires_at'] && ($promo['expires_at'] < $now);
                $limitReached = $promo['max_activations'] > 0 && ($promo['used_activations'] >= $promo['max_activations']);
                $minAmountNotMet = $amountYu < (float)$promo['min_amount'];
                if (!$expired && !$limitReached && !$minAmountNotMet) {
                    $promoBonusPercent = (float)$promo['bonus_percent'];
                    $promoBonusFlat = (float)$promo['bonus_flat'];
                    $promoApplied = true;
                }
            }
        }
        $bonusYu = ($amountYu * ($promoBonusPercent / 100)) + $promoBonusFlat;
        $finalYu = $amountYu + $bonusYu;
        $aifoPaymentUrl = null;
        $aifoInvoiceId = null;
        $aifoPayload = null;
        $anypayPaymentUrl = null;
        $txId = 'TX' . strtoupper(bin2hex(random_bytes(8)));
        if (($method['provider'] ?? 'manual') === 'aifo') {
            $callbackUrl = trustedBaseUrl($config) . '/api/payments/aifo/callback';
            $aifoInvoice = createAifoInvoiceCheckout($pdo, $txId, $finalExternal, $callbackUrl);
            if (is_array($aifoInvoice)) {
                $aifoPaymentUrl = (string)($aifoInvoice['payment_url'] ?? '');
                $aifoInvoiceId = (string)($aifoInvoice['invoice_id'] ?? '');
                $aifoPayload = $aifoInvoice['raw'] ?? null;
            }
            if (!$aifoPaymentUrl) {
                $aifoPaymentUrl = buildAifoPaymentUrl($pdo, $txId, $finalExternal);
            }
            $aifoPaymentUrl = normalizePaymentProviderRedirectUrl((string)$aifoPaymentUrl, ['aifo.pro', 'www.aifo.pro']);
            if (!$aifoPaymentUrl) {
                jsonResponse(['success' => false, 'message' => 'AIFO shop id or secret key is missing'], 400);
            }
        }
        if (($method['provider'] ?? 'manual') === 'anypay') {
            $projectId = getPaymentSetting($pdo, 'anypay_project_id', '');
            $apiId = anypayApiId($pdo);
            $apiKey = anypayApiKey($pdo);
            if ($projectId === '' || $apiId === '' || $apiKey === '') {
                jsonResponse(['success' => false, 'message' => 'AnyPay Project ID, API ID or API KEY is missing'], 400);
            }

            $baseUrl = trustedBaseUrl($config);
            $successUrl = $baseUrl . '/' . $currentLang . '/profile?payment=success';
            $failUrl = $baseUrl . '/' . $currentLang . '/profile?payment=failed';
            $anypayPayId = anypayNumericPayId($txId);
            $anypayEmail = preg_replace('/\D+/', '', (string)$user['steamid']) . '@steam.local';
            $anypayDesc = 'Deposit ' . $txId;
            $anypayInvoice = anypayCreatePayment($pdo, $anypayPayId, $finalExternal, $currencyCode, $anypayDesc, $anypayEmail, 'card', $successUrl, $failUrl, $currentLang);
            if (!is_array($anypayInvoice) || empty($anypayInvoice['result']['payment_url'])) {
                $message = (string)($anypayInvoice['error']['message'] ?? 'AnyPay failed to create payment');
                awesomeLog('warning', 'AnyPay payment creation failed', ['message' => $message, 'transaction_id' => $txId]);
                jsonResponse(['success' => false, 'message' => $message], 400);
            }
            $anypayPaymentUrl = normalizePaymentProviderRedirectUrl(
                (string)$anypayInvoice['result']['payment_url'],
                ['anypay.io', 'www.anypay.io']
            );
            if ($anypayPaymentUrl === '') {
                jsonResponse(['success' => false, 'message' => 'AnyPay returned an invalid payment URL'], 502);
            }
        }
        $stmt = $pdo->prepare("
            INSERT INTO transactions (id, user_id, payment_method_id, amount, currency_code, converted_amount, fee_amount, promo_code, promo_bonus, final_yu, status)
            VALUES (:id, :user_id, :pm_id, :amount, :code, :conv, :fee, :promo, :bonus, :final_yu, 'pending')
        ");
        $stmt->execute([
            'id' => $txId,
            'user_id' => $user['steamid'],
            'pm_id' => $paymentMethodId,
            'amount' => $finalExternal,
            'code' => $currencyCode,
            'conv' => $rawExternal,
            'fee' => $feeAmount,
            'promo' => $promoApplied ? $promoCodeStr : null,
            'bonus' => $bonusYu,
            'final_yu' => $finalYu
        ]);
        $redirectUrl = '/' . $currentLang . '/payment-gateway?tx=' . $txId;
        if ($aifoPaymentUrl) {
            $stmt = $pdo->prepare("UPDATE transactions SET external_invoice_id = :external_id, payment_url = :payment_url, provider_payload = :payload WHERE id = :id");
            $stmt->execute([
                'id' => $txId,
                'external_id' => $aifoInvoiceId !== null && $aifoInvoiceId !== '' ? $aifoInvoiceId : $txId,
                'payment_url' => $aifoPaymentUrl,
                'payload' => json_encode($aifoPayload ?: ['provider' => 'aifo', 'mode' => 'checkout'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $redirectUrl = $aifoPaymentUrl;
        }
        if ($anypayPaymentUrl) {
            $stmt = $pdo->prepare("UPDATE transactions SET external_invoice_id = :external_id, payment_url = :payment_url, provider_payload = :payload WHERE id = :id");
            $stmt->execute([
                'id' => $txId,
                'external_id' => $anypayPayId ?? $txId,
                'payment_url' => $anypayPaymentUrl,
                'payload' => json_encode(['provider' => 'anypay', 'mode' => 'api', 'pay_id' => $anypayPayId ?? $txId, 'raw' => $anypayInvoice ?? null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            $redirectUrl = $anypayPaymentUrl;
        }
        jsonResponse([
            'success' => true,
            'transaction_id' => $txId,
            'redirect_url' => $redirectUrl
        ]);
    }

    // 3.5 Complete Simulated endpoint
    if ($path === '/api/payments/complete-simulated') {
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        if (!$isAdmin) {
            jsonResponse(['success' => false, 'message' => 'Simulated payments are restricted to the owner'], 403);
        }
        $txId = trim($data['transaction_id'] ?? '');
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("
                SELECT t.*, LOWER(COALESCE(pm.provider, 'manual')) AS payment_provider
                FROM transactions t
                JOIN payment_methods pm ON pm.id = t.payment_method_id
                WHERE t.id = :id AND t.user_id = :uid
                FOR UPDATE
            ");
            $stmt->execute(['id' => $txId, 'uid' => $user['steamid']]);
            $tx = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$tx) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Transaction not found'], 404);
            }
            if ((string)$tx['status'] === 'success') {
                $pdo->commit();
                jsonResponse(['success' => true, 'message' => 'Transaction already completed']);
            }
            if (!in_array((string)($tx['payment_provider'] ?? ''), ['manual', 'simulated'], true)) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Provider transactions cannot be simulated'], 403);
            }
            claimTransactionPromo($pdo, $tx);
            $stmt = $pdo->prepare("UPDATE transactions SET status = 'success' WHERE id = :id AND status <> 'success'");
            $stmt->execute(['id' => $txId]);
            updateUserBalance($pdo, $tx['user_id'], (float)$tx['final_yu']);
            createNotification(
                $pdo,
                (string)$tx['user_id'],
                'payments',
                'success',
                $currentLang === 'ru' ? 'Баланс пополнен' : 'Balance credited',
                ($currentLang === 'ru' ? 'Зачислено ' : 'Credited ') . number_format((float)$tx['final_yu'], 2) . ' Yu',
                ['transaction_id' => $txId, 'amount' => (float)$tx['final_yu'], 'url' => '/' . $currentLang . '/shop']
            );
            $pdo->commit();
            try {
                awesomeSendPaymentSuccessWebhook($pdo, $tx, ['provider' => 'manual', 'provider_name' => 'Manual confirmation', 'manual' => true]);
            } catch (Throwable $webhookError) {
                awesomeLog('warning', 'Payment success webhook failed: ' . $webhookError->getMessage(), ['transaction_id' => $tx['id'], 'provider' => 'manual']);
            }
            $_SESSION['payment_success_toast'] = [
                'amount' => $tx['final_yu'],
                'tx' => $txId
            ];
            jsonResponse(['success' => true, 'message' => 'Simulated payment successful!']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            awesomeLog('error', 'Payment simulation failed', ['error' => $e->getMessage(), 'transaction_id' => $txId]);
            jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
        }
    }

    // 4. History endpoint
    if ($path === '/api/payments/history') {
        enforceRateLimit('payments_history_' . substr(hash('sha256', (string)($user['steamid'] ?? 'guest')), 0, 16), 60, 60);
        if (!$user) {
            jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        reconcilePendingAifoTransactions($pdo, $user['steamid'] ?? '', $currentLang, true);
        reconcilePendingAnypayTransactions($pdo, $user['steamid'] ?? '', $currentLang, true);
        $stmt = $pdo->prepare("
            SELECT t.*, pm.name as payment_name 
            FROM transactions t
            JOIN payment_methods pm ON t.payment_method_id = pm.id
            WHERE t.user_id = :uid 
            ORDER BY t.created_at DESC 
            LIMIT 50
        ");
        $stmt->execute(['uid' => $user['steamid']]);
        $txs = $stmt->fetchAll();
        jsonResponse([
            'success' => true,
            'transactions' => $txs
        ]);
    }

    // Admin APIs
    if ($path === '/api/admin/payments/settings') {
        setPaymentSetting($pdo, 'base_currency_name', $data['base_currency_name'] ?? 'Yoom');
        setPaymentSetting($pdo, 'base_currency_symbol', $data['base_currency_symbol'] ?? 'Yu');
        setPaymentSetting($pdo, 'usd_to_yu_base_rate', $data['usd_to_yu_base_rate'] ?? '40.000000');
        setPaymentSetting($pdo, 'system_markup_percent', $data['system_markup_percent'] ?? '10.00');
        setPaymentSetting($pdo, 'info_instructions', sanitizeTrustedHtmlFragment((string)($data['info_instructions'] ?? '')));
        setPaymentSetting($pdo, 'payment_success_webhook_url', awesomeWebhookNormalizeUrl((string)($data['payment_success_webhook_url'] ?? '')));
        setPaymentSetting($pdo, 'payment_success_webhook_role_id', preg_replace('/\D+/', '', (string)($data['payment_success_webhook_role_id'] ?? '')));
        $hasAifoSettings = array_key_exists('aifo_enabled', $data)
            || array_key_exists('aifo_shop_id', $data)
            || array_key_exists('aifo_secret_key', $data)
            || array_key_exists('aifo_checkout_base', $data);
        if ($hasAifoSettings) {
            setPaymentSetting($pdo, 'aifo_enabled', !empty($data['aifo_enabled']) ? '1' : '0');
            setPaymentSetting($pdo, 'aifo_shop_id', trim((string)($data['aifo_shop_id'] ?? '')));
            setPaymentSetting($pdo, 'aifo_secret_key', trim((string)($data['aifo_secret_key'] ?? '')));
            setPaymentSetting($pdo, 'aifo_checkout_base', trim((string)($data['aifo_checkout_base'] ?? 'https://aifo.pro/pay')));
        }
        updateAutoRates($pdo, $_SESSION['steam_user']['personaname'] ?? 'admin');
        jsonResponse(['success' => true, 'message' => 'Settings saved!']);
    }

    if ($path === '/api/admin/payments/aifo/settings') {
        setPaymentSetting($pdo, 'aifo_enabled', !empty($data['aifo_enabled']) ? '1' : '0');
        setPaymentSetting($pdo, 'aifo_shop_id', trim((string)($data['aifo_shop_id'] ?? '')));
        setPaymentSetting($pdo, 'aifo_secret_key', trim((string)($data['aifo_secret_key'] ?? '')));
        setPaymentSetting($pdo, 'aifo_checkout_base', trim((string)($data['aifo_checkout_base'] ?? 'https://aifo.pro/pay')));
        jsonResponse(['success' => true, 'message' => 'AIFO settings saved!']);
    }

    if ($path === '/api/admin/payments/anypay/settings') {
        setPaymentSetting($pdo, 'anypay_enabled', !empty($data['anypay_enabled']) ? '1' : '0');
        setPaymentSetting($pdo, 'anypay_project_id', trim((string)($data['anypay_project_id'] ?? '')));
        setPaymentSetting($pdo, 'anypay_api_id', trim((string)($data['anypay_api_id'] ?? '')));
        setPaymentSetting($pdo, 'anypay_api_key', trim((string)($data['anypay_api_key'] ?? '')));
        setPaymentSetting($pdo, 'anypay_secret_key', trim((string)($data['anypay_secret_key'] ?? $data['anypay_api_key'] ?? '')));
        jsonResponse(['success' => true, 'message' => 'AnyPay settings saved!']);
    }

    if ($path === '/api/admin/payments/anypay/check') {
        enforceRateLimit('api_admin_anypay_check', 20, 60);
        $balance = anypayFetchBalance($pdo);
        $rates = anypayFetchRates($pdo);
        $commissions = anypayFetchCommissions($pdo);
        jsonResponse([
            'success' => !isset($balance['error']) && !isset($rates['error']),
            'balance' => $balance,
            'rates' => $rates,
            'commissions' => $commissions,
        ]);
    }

    if ($path === '/api/admin/payments/currencies') {
        $action = $_GET['action'] ?? 'list';
        if ($action === 'save') {
            $id = isset($data['id']) ? (int)$data['id'] : null;
            $name = trim($data['name'] ?? '');
            $code = trim(strtoupper($data['code'] ?? ''));
            $rate = (float)($data['rate_to_base'] ?? 1.0);
            $autoUpdate = !empty($data['auto_update']) ? 1 : 0;
            $markup = (float)($data['markup_percent'] ?? 0.0);
            if ($name === '' || $code === '') {
                jsonResponse(['success' => false, 'message' => 'Name and Code are required'], 400);
            }
            $oldRate = 0.0;
            if ($id) {
                $stmtOld = $pdo->prepare("SELECT rate_to_base FROM currencies WHERE id = :id");
                $stmtOld->execute(['id' => $id]);
                $oldRate = (float)($stmtOld->fetchColumn() ?: 0.0);
                $stmt = $pdo->prepare("UPDATE currencies SET name = :name, code = :code, rate_to_base = :rate, auto_update = :auto, markup_percent = :markup WHERE id = :id");
                $stmt->execute(['name' => $name, 'code' => $code, 'rate' => $rate, 'auto' => $autoUpdate, 'markup' => $markup, 'id' => $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO currencies (name, code, rate_to_base, auto_update, markup_percent) VALUES (:name, :code, :rate, :auto, :markup)");
                $stmt->execute(['name' => $name, 'code' => $code, 'rate' => $rate, 'auto' => $autoUpdate, 'markup' => $markup]);
            }
            $adminName = $_SESSION['steam_user']['personaname'] ?? 'admin';
            $stmtLog = $pdo->prepare("INSERT INTO currency_rate_history (currency_code, old_rate, new_rate, updated_by) VALUES (:code, :old, :new, :admin)");
            $stmtLog->execute(['code' => $code, 'old' => $oldRate, 'new' => $rate, 'admin' => $adminName]);
            jsonResponse(['success' => true]);
        } elseif ($action === 'delete') {
            $id = (int)($data['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM currencies WHERE id = :id");
            $stmt->execute(['id' => $id]);
            jsonResponse(['success' => true]);
        }
    }

    if ($path === '/api/admin/payments/methods') {
        $action = $_GET['action'] ?? 'list';
        if ($action === 'save') {
            $id = isset($data['id']) ? (int)$data['id'] : null;
            $name = trim($data['name'] ?? '');
            $icon = trim($data['icon'] ?? 'fa-solid fa-credit-card');
            $limitCurrencyLabel = strtoupper(trim((string)($data['limit_currency_label'] ?? '')));
            $limitCurrencyLabel = preg_replace('/[^A-Z0-9 _\\-]/', '', $limitCurrencyLabel ?? '');
            $limitCurrencyLabel = substr((string)$limitCurrencyLabel, 0, 24);
            $currencyId = (int)($data['currency_id'] ?? 0);
            $currencyIds = $data['currency_ids'] ?? [];
            if (!is_array($currencyIds)) {
                $currencyIds = array_filter(array_map('trim', explode(',', (string)$currencyIds)));
            }
            $currencyIds = array_values(array_unique(array_filter(array_map('intval', $currencyIds))));
            $fee = (float)($data['fee_percent'] ?? 0.0);
            $min = (float)($data['min_amount'] ?? 0.0);
            $max = (float)($data['max_amount'] ?? 0.0);
            $isActive = isset($data['is_active']) ? ((int)$data['is_active']) : 1;
            $provider = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($data['provider'] ?? 'manual')) ?: 'manual';
            $existingProvider = '';
            if ($id) {
                $stmtExistingProvider = $pdo->prepare("SELECT provider FROM payment_methods WHERE id = :id LIMIT 1");
                $stmtExistingProvider->execute(['id' => $id]);
                $existingProvider = (string)($stmtExistingProvider->fetchColumn() ?: '');
                if ($existingProvider === 'aifo') {
                    $provider = 'aifo';
                }
            }
            if ($currencyId > 0 && !in_array($currencyId, $currencyIds, true)) {
                array_unshift($currencyIds, $currencyId);
            }
            if ($name === '' || empty($currencyIds)) {
                jsonResponse(['success' => false, 'message' => 'Name and Currency are required'], 400);
            }
            $currencyId = (int)$currencyIds[0];
            if ($provider === 'aifo') {
                $name = 'AIFO.PRO';
                $icon = 'fa-solid fa-building-columns';
                $stmtUah = $pdo->prepare("SELECT id FROM currencies WHERE code = :code LIMIT 1");
                $stmtUah->execute(['code' => aifoSettlementCurrencyCode()]);
                $uahCurrencyId = (int)($stmtUah->fetchColumn() ?: 0);
                if ($uahCurrencyId <= 0) {
                    jsonResponse(['success' => false, 'message' => 'UAH currency is required for AIFO'], 400);
                }
                $currencyIds = [$uahCurrencyId];
                $currencyId = $uahCurrencyId;
                $stmtExisting = $pdo->prepare("SELECT id FROM payment_methods WHERE provider = 'aifo' OR name LIKE 'AIFO%' LIMIT 1");
                $stmtExisting->execute();
                $existingAifoId = (int)($stmtExisting->fetchColumn() ?: 0);
                if (!$id && $existingAifoId) {
                    $id = $existingAifoId;
                }
            } elseif ($provider === 'anypay') {
                $stmtRub = $pdo->prepare("SELECT id FROM currencies WHERE code = :code LIMIT 1");
                $stmtRub->execute(['code' => anypaySettlementCurrencyCode()]);
                $rubCurrencyId = (int)($stmtRub->fetchColumn() ?: 0);
                if ($rubCurrencyId <= 0) {
                    jsonResponse(['success' => false, 'message' => 'RUB currency is required for AnyPay'], 400);
                }
                $currencyIds = [$rubCurrencyId];
                $currencyId = $rubCurrencyId;
            }
            if ($id) {
                $stmt = $pdo->prepare("UPDATE payment_methods SET name = :name, icon = :icon, currency_id = :currency_id, fee_percent = :fee, min_amount = :min, max_amount = :max, is_active = :is_active, provider = :provider, limit_currency_label = :limit_currency_label WHERE id = :id");
                $stmt->execute(['name' => $name, 'icon' => $icon, 'currency_id' => $currencyId, 'fee' => $fee, 'min' => $min, 'max' => $max, 'is_active' => $isActive, 'provider' => $provider, 'limit_currency_label' => ($limitCurrencyLabel !== '' ? $limitCurrencyLabel : null), 'id' => $id]);
                syncPaymentMethodCurrencies($pdo, $id, $currencyIds);
            } else {
                $stmt = $pdo->prepare("INSERT INTO payment_methods (name, icon, currency_id, fee_percent, min_amount, max_amount, is_active, provider, limit_currency_label) VALUES (:name, :icon, :currency_id, :fee, :min, :max, :is_active, :provider, :limit_currency_label)");
                $stmt->execute(['name' => $name, 'icon' => $icon, 'currency_id' => $currencyId, 'fee' => $fee, 'min' => $min, 'max' => $max, 'is_active' => $isActive, 'provider' => $provider, 'limit_currency_label' => ($limitCurrencyLabel !== '' ? $limitCurrencyLabel : null)]);
                $id = (int)$pdo->lastInsertId();
                syncPaymentMethodCurrencies($pdo, $id, $currencyIds);
            }
            jsonResponse(['success' => true]);
        } elseif ($action === 'delete') {
            $id = (int)($data['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT provider FROM payment_methods WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            $provider = (string)$stmt->fetchColumn();
            if ($provider === 'aifo') {
                jsonResponse(['success' => false, 'message' => 'AIFO can be disabled, but cannot be deleted'], 400);
            }
            $pdo->prepare("DELETE FROM payment_method_currencies WHERE payment_method_id = :id")->execute(['id' => $id]);
            $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = :id");
            $stmt->execute(['id' => $id]);
            jsonResponse(['success' => true]);
        } elseif ($action === 'toggle-status') {
            $id = (int)($data['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT provider, is_active FROM payment_methods WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            $method = $stmt->fetch();
            if (!$method) {
                jsonResponse(['success' => false, 'message' => $currentLang === 'ru' ? 'Платёжный метод не найден' : 'Payment method not found'], 404);
            }
            $nextStatus = !empty($method['is_active']) ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = :is_active WHERE id = :id");
            $stmt->execute(['is_active' => $nextStatus, 'id' => $id]);
            if (($method['provider'] ?? '') === 'aifo') {
                setPaymentSetting($pdo, 'aifo_enabled', $nextStatus ? '1' : '0');
            }
            if (($method['provider'] ?? '') === 'anypay') {
                setPaymentSetting($pdo, 'anypay_enabled', $nextStatus ? '1' : '0');
            }
            jsonResponse(['success' => true, 'is_active' => $nextStatus]);
        }
    }

    if ($path === '/api/admin/payments/promocodes') {
        $action = $_GET['action'] ?? 'list';
        if ($action === 'save') {
            $id = isset($data['id']) ? (int)$data['id'] : null;
            $code = trim($data['code'] ?? '');
            $bonusPercent = (float)($data['bonus_percent'] ?? 0.0);
            $bonusFlat = (float)($data['bonus_flat'] ?? 0.0);
            $minAmount = (float)($data['min_amount'] ?? 0.0);
            $isPublic = !empty($data['is_public']) ? 1 : 0;
            $maxActs = (int)($data['max_activations'] ?? 0);
            $expires = !empty($data['expires_at']) ? $data['expires_at'] : null;
            if ($code === '') {
                jsonResponse(['success' => false, 'message' => 'Promo code is required'], 400);
            }
            if ($id) {
                $stmt = $pdo->prepare("UPDATE promocodes SET code = :code, bonus_percent = :bp, bonus_flat = :bf, min_amount = :min, is_public = :is_public, max_activations = :max, expires_at = :expires WHERE id = :id");
                $stmt->execute(['code' => $code, 'bp' => $bonusPercent, 'bf' => $bonusFlat, 'min' => $minAmount, 'is_public' => $isPublic, 'max' => $maxActs, 'expires' => $expires, 'id' => $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO promocodes (code, bonus_percent, bonus_flat, min_amount, is_public, max_activations, expires_at) VALUES (:code, :bp, :bf, :min, :is_public, :max, :expires)");
                $stmt->execute(['code' => $code, 'bp' => $bonusPercent, 'bf' => $bonusFlat, 'min' => $minAmount, 'is_public' => $isPublic, 'max' => $maxActs, 'expires' => $expires]);
            }
            jsonResponse(['success' => true]);
        } elseif ($action === 'delete') {
            $id = (int)($data['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM promocodes WHERE id = :id");
            $stmt->execute(['id' => $id]);
            jsonResponse(['success' => true]);
        }
    }

    if ($path === '/api/admin/payments/presets') {
        $action = $_GET['action'] ?? 'list';
        if ($action === 'save') {
            $id = isset($data['id']) ? (int)$data['id'] : null;
            $amount = (int)($data['amount'] ?? 0);
            $popular = !empty($data['is_popular']) ? 1 : 0;
            $sort = (int)($data['sort_order'] ?? 0);
            if ($amount <= 0) {
                jsonResponse(['success' => false, 'message' => 'Amount must be positive'], 400);
            }
            if ($id) {
                $stmt = $pdo->prepare("UPDATE ready_sums SET amount = :amount, is_popular = :pop, sort_order = :sort WHERE id = :id");
                $stmt->execute(['amount' => $amount, 'pop' => $popular, 'sort' => $sort, 'id' => $id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO ready_sums (amount, is_popular, sort_order) VALUES (:amount, :pop, :sort)");
                $stmt->execute(['amount' => $amount, 'pop' => $popular, 'sort' => $sort]);
            }
            jsonResponse(['success' => true]);
        } elseif ($action === 'delete') {
            $id = (int)($data['id'] ?? 0);
            $stmt = $pdo->prepare("DELETE FROM ready_sums WHERE id = :id");
            $stmt->execute(['id' => $id]);
            jsonResponse(['success' => true]);
        }
    }

    if ($path === '/api/admin/payments/transactions/complete') {
        $txId = trim($data['transaction_id'] ?? '');
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $txId]);
            $tx = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$tx) {
                $pdo->rollBack();
                jsonResponse(['success' => false, 'message' => 'Transaction not found'], 404);
            }
            if ((string)$tx['status'] === 'success') {
                $pdo->commit();
                jsonResponse(['success' => false, 'message' => 'Transaction already completed'], 409);
            }
            claimTransactionPromo($pdo, $tx);
            $stmt = $pdo->prepare("UPDATE transactions SET status = 'success' WHERE id = :id AND status <> 'success'");
            $stmt->execute(['id' => $txId]);
            updateUserBalance($pdo, $tx['user_id'], (float)$tx['final_yu']);
            createNotification(
                $pdo,
                (string)$tx['user_id'],
                'payments',
                'success',
                'Баланс пополнен',
                'Администратор зачислил ' . number_format((float)$tx['final_yu'], 2) . ' Yu',
                ['transaction_id' => $txId, 'amount' => (float)$tx['final_yu'], 'manual' => true, 'url' => '/' . $currentLang . '/shop']
            );
            $pdo->commit();
            try {
                awesomeSendPaymentSuccessWebhook($pdo, $tx, ['provider' => 'manual', 'provider_name' => 'Manual confirmation', 'manual' => true]);
            } catch (Throwable $webhookError) {
                awesomeLog('warning', 'Payment success webhook failed: ' . $webhookError->getMessage(), ['transaction_id' => $tx['id'], 'provider' => 'manual']);
            }
            jsonResponse(['success' => true, 'message' => 'Transaction completed!']);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            awesomeLog('error', 'Manual transaction completion failed', ['error' => $e->getMessage(), 'transaction_id' => $tx['id'] ?? '']);
            jsonResponse(['success' => false, 'message' => 'Internal server error'], 500);
        }
    }

    if ($path === '/api/admin/payments/transactions/delete') {
        $txId = trim($data['transaction_id'] ?? '');
        if ($txId === '') {
            jsonResponse(['success' => false, 'message' => 'Transaction id is required'], 400);
        }
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = :id");
        $stmt->execute(['id' => $txId]);
        jsonResponse(['success' => true, 'deleted' => $stmt->rowCount()]);
    }

    if ($path === '/api/admin/payments/transactions/delete-unsuccessful') {
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE status <> :success");
        $stmt->execute(['success' => 'success']);
        jsonResponse(['success' => true, 'deleted' => $stmt->rowCount()]);
    }
}

// ---- NOTIFICATIONS API ----
if (strpos($path, '/api/notifications') === 0) {
    header('Content-Type: application/json');
    $user = $_SESSION['steam_user'] ?? null;
    if (!$user) {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    try {
        $pdo = getPaymentsPdo($config);
        initNotificationsDatabase($pdo);
    } catch (Throwable $e) {
        jsonResponse(['success' => false, 'message' => 'Database connection failed'], 500);
    }

    $userId = (string)$user['steamid'];
    $data = getJsonBody();

    if ($path === '/api/notifications/list') {
        jsonResponse([
            'success' => true,
            'unread' => getUnreadNotificationsCount($pdo, $userId),
            'notifications' => getUserNotifications($pdo, $userId, 20),
        ]);
    }

    if ($path === '/api/notifications/read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        requireSameOriginRequest();
        markNotificationRead($pdo, $userId, (int)($data['id'] ?? 0));
        jsonResponse(['success' => true, 'unread' => getUnreadNotificationsCount($pdo, $userId)]);
    }

    if ($path === '/api/notifications/read-all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        requireSameOriginRequest();
        markAllNotificationsRead($pdo, $userId);
        jsonResponse(['success' => true, 'unread' => 0]);
    }
}

// ---- MAIN PAGE ----
require ROOT_DIR . '/src/db.php';

$pdo = null;
$paymentsPdo = null;
$dbUnavailable = false;
try {
    $pdo = getDb($config);
} catch (Throwable $e) {
    $dbUnavailable = true;
    error_log('Main database unavailable: ' . $e->getMessage());
}

try {
    $paymentsPdo = getPaymentsPdo($config);
    initPaymentsDatabase($paymentsPdo);
    initNotificationsDatabase($paymentsPdo);
} catch (Throwable $e) {
    error_log('Payments database unavailable: ' . $e->getMessage());
}

if (empty($config['siteDB']) && !empty($config['DB'])) {
    $config['siteDB'] = $config['DB'];
}

// Load site settings from database if available
$siteDbSettings = [];
if (!empty($config['siteDB'])) {
    try {
        require_once ROOT_DIR . '/src/site_db.php';
        $sitePdo = getSiteDb($config);
        initSiteDatabase($sitePdo);
        
        // Load navbar from database - database takes priority
        $navbarItems = getNavbarItems($sitePdo);
        if (!empty($navbarItems)) {
            // Remove duplicates by path
            $seenNavPaths = [];
            $navbarItems = array_filter($navbarItems, function($item) use (&$seenNavPaths) {
                $path = $item['path'] ?? '';
                if (isset($seenNavPaths[$path])) return false;
                $seenNavPaths[$path] = true;
                return true;
            });
            $config['navigation']['navbar'] = array_map(function($item) {
                return [
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'sort' => $item['sort'],
                    'icon' => $item['icon'],
                ];
            }, $navbarItems);
        } elseif (!empty($config['navigation']['navbar'])) {
            // Sync config to database if database is empty
            saveNavbarItems($sitePdo, $config['navigation']['navbar']);
        }
        
        // Footer data: prefer config when it has meaningful values, otherwise fallback to DB.
        $configFooterNav = array_values(array_filter((array)($config['navigation']['footer'] ?? []), static function ($item) {
            return is_array($item) && trim((string)($item['name'] ?? '')) !== '' && trim((string)($item['path'] ?? '')) !== '';
        }));
        $dbFooterItems = getFooterItems($sitePdo);
        $normalizedDbFooterNav = array_map(static function($item) {
            return [
                'name' => (string)($item['name'] ?? ''),
                'path' => (string)($item['path'] ?? ''),
                'sort' => (int)($item['sort'] ?? 0),
                'icon' => (string)($item['icon'] ?? ''),
            ];
        }, $dbFooterItems);

        if (!empty($configFooterNav)) {
            $config['navigation']['footer'] = $configFooterNav;
            if (json_encode(array_values($configFooterNav), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !== json_encode(array_values($normalizedDbFooterNav), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) {
                saveFooterItems($sitePdo, $configFooterNav);
            }
        } elseif (!empty($normalizedDbFooterNav)) {
            $seenFooterPaths = [];
            $normalizedDbFooterNav = array_values(array_filter($normalizedDbFooterNav, function($item) use (&$seenFooterPaths) {
                $path = $item['path'] ?? '';
                if (isset($seenFooterPaths[$path])) return false;
                $seenFooterPaths[$path] = true;
                return true;
            }));
            $config['navigation']['footer'] = $normalizedDbFooterNav;
        }

        $configFooterSettings = is_array($config['footer'] ?? null) ? $config['footer'] : [];
        $dbFooterSettings = getFooterSettings($sitePdo);
        $configFooterText = trim((string)($configFooterSettings['text'] ?? ''));
        $configFooterSocial = is_array($configFooterSettings['social'] ?? null) ? $configFooterSettings['social'] : [];
        $configFooterLinks = is_array($configFooterSettings['links'] ?? null) ? $configFooterSettings['links'] : [];
        $configFooterGroups = is_array($configFooterSettings['groups'] ?? null) ? $configFooterSettings['groups'] : [];
        $hasMeaningfulConfigFooter =
            $configFooterText !== '' ||
            !empty(array_filter($configFooterSocial, static fn($value) => trim((string)$value) !== '')) ||
            !empty($configFooterLinks) ||
            !empty($configFooterGroups);

        if ($hasMeaningfulConfigFooter) {
            $config['footer'] = array_merge($dbFooterSettings, $configFooterSettings);
            if (json_encode($dbFooterSettings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !== json_encode($config['footer'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) {
                saveFooterSettings($sitePdo, $config['footer']);
            }
        } elseif (!empty($dbFooterSettings)) {
            $config['footer'] = array_merge($config['footer'] ?? [], $dbFooterSettings);
        }

        $templateBlocks = getTemplateBlocks($sitePdo);
        if (!empty($templateBlocks)) {
            $config['template'] = [
                'blocks' => array_map(static function ($block) {
                    return [
                        'id' => $block['block_id'] ?? '',
                        'order' => (int)($block['block_order'] ?? 0),
                        'visible' => !empty($block['is_visible']),
                    ];
                }, $templateBlocks),
            ];
        }

        $informationBlocks = getInformationBlocks($sitePdo);
        if (!empty($informationBlocks)) {
            $config['information'] = [
                'blocks' => array_map(static function ($block) {
                    return [
                        'type' => $block['block_type'] ?? 'text',
                        'content' => $block['content'] ?? '',
                        'level' => $block['level'] ?? 'h2',
                        'url' => $block['url'] ?? '',
                        'style' => $block['style'] ?? '',
                        'sort' => (int)($block['sort'] ?? 0),
                    ];
                }, $informationBlocks),
            ];
        }
        
        // Load servers from database
        $dbServers = getServers($sitePdo);
        if (!empty($dbServers)) {
            $config['servers'] = array_map(function($server) {
                return [
                    'id' => $server['id'],
                    'name' => $server['name'],
                    'ip' => $server['ip'],
                    'port' => $server['port'],
                    'rcon' => $server['rcon'],
                    'mode' => $server['mode'] ?? 'PUBLIC',
                    'tag' => $server['tag'] ?? '',
                ];
            }, $dbServers);
        }
        
    } catch (Exception $e) {
        error_log('Failed to load site settings from database: ' . $e->getMessage());
    }
}
$lang = loadLang($currentLang);
$__lang = $lang; // Global for t() helper

$user = $_SESSION['steam_user'] ?? null;
awesomeBlockBannedVisitor($user, $currentLang);
awesomeTrackVisitor($user);
awesomeTrackTraffic($user);

// Admin page
if ($path === '/admin') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }
    
    require ROOT_DIR . '/modules/admin/views/settings.php';
    exit;
}

// Admin servers page
if ($path === '/admin/servers') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }
    
    require ROOT_DIR . '/modules/admin/views/servers.php';
    exit;
}

// Admin database page
if ($path === '/admin/database') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }
    
    require ROOT_DIR . '/modules/admin/views/database.php';
    exit;
}

// Admin navigation page
if ($path === '/admin/navigation') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }
    
    require ROOT_DIR . '/modules/admin/views/navigation.php';
    exit;
}

// Legacy admin template page
if ($path === '/admin/template') {
    header('Location: /' . $currentLang . '/admin/home', true, 302);
    exit;
}

// Admin home module page
if ($path === '/admin/home') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';
    
    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (!awesomeModuleInstalled('home')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    $adminActivePage = 'home_module';
    $templateModuleFocus = 'home';
    require ROOT_DIR . '/modules/admin/views/template.php';
    exit;
}

// Admin leaderboard module page
if ($path === '/admin/leaderboard') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (!awesomeModuleInstalled('leaderboard')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    $adminActivePage = 'leaderboard_module';
    $templateModuleFocus = 'leaderboard';
    require ROOT_DIR . '/modules/admin/views/template.php';
    exit;
}

// Admin about/system page
if ($path === '/admin/about') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/admin/views/about.php';
    exit;
}

// Admin information page
if ($path === '/admin/information') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/admin/views/information.php';
    exit;
}

// Admin payments page
if ($path === '/admin/payments') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (awesomeModuleFile('payments', 'providers.php') === null) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require ROOT_DIR . '/modules/admin/views/payments.php';
    exit;
}

// Admin shop page
if ($path === '/admin/shop') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (!awesomeModuleInstalled('shop')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require ROOT_DIR . '/modules/admin/views/shop.php';
    exit;
}

// Admin report page
if ($path === '/admin/report') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (!awesomeModuleInstalled('report')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require ROOT_DIR . '/modules/admin/views/report.php';
    exit;
}

// Admin support requests page
if ($path === '/admin/request') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (!awesomeModuleInstalled('request')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require ROOT_DIR . '/modules/admin/views/request.php';
    exit;
}

// Admin punishment page
if ($path === '/admin/punishment') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    if (!awesomeModuleInstalled('punishment')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require ROOT_DIR . '/modules/admin/views/punishment.php';
    exit;
}

// Admin users page
if ($path === '/admin/users') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/admin/views/users.php';
    exit;
}

// Admin logs page
if ($path === '/admin/logs') {
    $user = $_SESSION['steam_user'] ?? null;
    $adminSteamId = $config['steamId'] ?? '';

    if (!$user || $user['steamid'] !== $adminSteamId) {
        header('Location: /' . $currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/admin/views/logs.php';
    exit;
}

// Payment Gateway mock simulation page
if ($path === '/payment-gateway') {
    $gatewayFile = awesomeModuleFile('payments', 'gateway.php');
    if ($gatewayFile === null) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require $gatewayFile;
    exit;
}

// Friendly outbound link for AIFO registration.
if ($path === '/go/aifo') {
    header('Location: https://aifo.pro/account/register?ref=47', true, 302);
    exit;
}

// Friendly outbound link for AnyPay registration.
if ($path === '/go/anypay') {
    header('Location: https://anypay.io/panel/register?ref=R8vHue', true, 302);
    exit;
}

// Home page
if ($path === '/' || $path === '') {
    $moduleView = awesomeModuleFile('home');
    if ($moduleView === null) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require $moduleView;
    exit;
}

// Skins page
if ($path === '/skins') {
    $moduleView = awesomeModuleFile('skins');
    if ($moduleView === null) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require $moduleView;
    exit;
}

// Player profile page
if ($path === '/profile') {
    $moduleView = awesomeModuleFile('profile');
    if ($moduleView === null) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require $moduleView;
    exit;
}

if ($path === '/leaderboard') {
    if (!awesomeModuleInstalled('leaderboard')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/leaderboard/view.php';
    exit;
}

if ($path === '/punishment') {
    if (!awesomeModuleInstalled('punishment')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/punishment/view.php';
    exit;
}

if ($path === '/shop') {
    if (!awesomeModuleInstalled('shop')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/shop/view.php';
    exit;
}

if ($path === '/request') {
    if (!awesomeModuleInstalled('request')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/request/view.php';
    exit;
}

if ($path === '/report' || $path === '/reports') {
    if (!awesomeModuleInstalled('report')) {
        awesomeRenderNotFound($currentLang);
        exit;
    }

    require ROOT_DIR . '/modules/report/view.php';
    exit;
}

if ($path === '/legs') {
    header('Location: /' . $currentLang . '/legal', true, 302);
    exit;
}

if ($path === '/legal') {
    $moduleView = awesomeModuleFile('legal');
    if ($moduleView === null) {
        awesomeRenderNotFound($currentLang);
        exit;
    }
    require $moduleView;
    exit;
}

// 404
http_response_code(404);
$errorCode    = 404;
$errorTitle = match ($currentLang) {
    'ru' => 'Страница не найдена',
    'uk' => 'Сторінку не знайдено',
    'pl' => 'Nie znaleziono strony',
    default => 'Page Not Found',
};
$errorMessage = match ($currentLang) {
    'ru' => 'Страница, которую вы ищете, не существует или была перемещена.',
    'uk' => 'Сторінка, яку ви шукаєте, не існує або була переміщена.',
    'pl' => 'Strona, której szukasz, nie istnieje lub została przeniesiona.',
    default => 'The page you are looking for does not exist or has been moved.',
};
require ROOT_DIR . '/views/error.php';
