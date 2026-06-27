<?php
/**
 * Install wizard router (PHP 8.1+)
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */

// Disable caching
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once ROOT_DIR . '/src/helpers.php';
require_once ROOT_DIR . '/src/db.php';

// Get path from global scope (set by index.php)
$path = $path ?? '/';

// Installer language strings
$installerLangs = [
    'en' => [
        'title' => 'Installation Wizard',
        'step' => 'Step',
        'next' => 'Next',
        'back' => 'Back',
        'finish' => 'Finish',
        'selectLanguage' => 'Select Language',
        'languageDesc' => 'Choose your preferred language for the installer',
        'projectSettings' => 'Project Settings',
        'projectName' => 'Project Name',
        'projectNamePlaceholder' => 'My Skin Changer',
        'projectNameDesc' => 'The name of your website',
        'lang' => 'Website Language',
        'langDesc' => 'Default language for your website',
        'host' => 'Host / Domain',
        'hostPlaceholder' => 'localhost or yourdomain.com',
        'hostDesc' => 'Your website hostname (without http://)',
        'protocol' => 'Protocol',
        'protocolDesc' => 'Use HTTPS for production',
        'port' => 'Port',
        'portDesc' => 'Port for the server to run on',
        'steamSettings' => 'Steam Settings',
        'steamApiKey' => 'Steam Web API Key',
        'steamApiKeyPlaceholder' => 'Your Steam Web API Key',
        'steamApiKeyDesc' => 'Get it from <a href="https://steamcommunity.com/dev/apikey" target="_blank">steamcommunity.com/dev/apikey</a>',
        'steamId' => 'Your Steam ID',
        'steamIdPlaceholder' => 'STEAM_1:0:12345678',
        'steamIdDesc' => 'Enter your Steam ID to verify ownership',
        'verifySteam' => 'Verify Steam ID',
        'verifying' => 'Verifying...',
        'verified' => 'Verified! This is your account',
        'notVerified' => "This doesn't appear to be your account",
        'databaseSettings' => 'Database Settings',
        'dbHost' => 'Database Host',
        'dbHostPlaceholder' => 'localhost',
        'dbUser' => 'Database Username',
        'dbUserPlaceholder' => 'root',
        'dbPassword' => 'Database Password',
        'dbPasswordPlaceholder' => 'Your database password',
        'dbName' => 'Database Name',
        'dbNamePlaceholder' => 'weaponpaints',
        'siteDbNamePlaceholder' => 'awesome_site',
        'dbPort' => 'Database Port',
        'dbPortPlaceholder' => '3306',
        'siteDbName' => 'Site Database Name',
        'siteDbNameDesc' => 'Database for site settings (navbar, footer, etc.)',
        'sessionSecret' => 'Session Secret',
        'sessionSecretDesc' => 'Random string for session security (min 32 chars)',
        'sessionSecretPlaceholder' => 'Generate or enter a random string',
        'generateSecret' => 'Generate Random',
        'serverSettings' => 'Server Settings (Optional)',
        'showConnect' => 'Show Connect Button',
        'serverIp' => 'CS2 Server IP',
        'serverIpPlaceholder' => '192.168.1.100',
        'serverPort' => 'CS2 Server Port',
        'serverPortPlaceholder' => '27015',
        'serverPassword' => 'Server Password (RCON)',
        'serverPasswordPlaceholder' => 'Your server RCON password',
        'fieldsRequired' => 'Please fill in all required fields',
        'connectionFailed' => 'Failed to connect to database',
        'invalidSteamId' => 'Invalid Steam ID format',
    ],
    'uk' => [
        'title' => 'Майстер встановлення',
        'step' => 'Крок',
        'next' => 'Далі',
        'back' => 'Назад',
        'finish' => 'Завершити',
        'selectLanguage' => 'Оберіть мову',
        'languageDesc' => 'Оберіть мову для інсталятора',
        'projectSettings' => 'Налаштування проєкту',
        'steamSettings' => 'Налаштування Steam',
        'databaseSettings' => 'Налаштування бази даних',
        'steamApiKey' => 'Steam Web API Key',
        'steamApiKeyPlaceholder' => 'Ваш Steam Web API Key',
        'steamApiKeyDesc' => 'Отримайте його на <a href="https://steamcommunity.com/dev/apikey" target="_blank">steamcommunity.com/dev/apikey</a>',
        'verifySteam' => 'Перевірити Steam ID',
        'verifying' => 'Перевірка...',
        'verified' => 'Підтверджено! Це ваш акаунт',
        'notVerified' => 'Це схоже не ваш акаунт',
        'dbHost' => 'Хост бази даних',
        'dbHostPlaceholder' => 'localhost',
        'dbUser' => 'Користувач бази даних',
        'dbUserPlaceholder' => 'root',
        'dbPassword' => 'Пароль бази даних',
        'dbPasswordPlaceholder' => 'Ваш пароль від бази даних',
        'dbPort' => 'Порт бази даних',
        'dbPortPlaceholder' => '3306',
        'siteDbName' => 'Назва бази сайту',
        'siteDbNamePlaceholder' => 'awesome_site',
        'siteDbNameDesc' => 'База для налаштувань сайту',
        'fieldsRequired' => "Будь ласка, заповніть усі обов'язкові поля",
        'finishInstall' => 'Встановлення завершено',
        'siteDbSettings' => 'База даних сайту',
        'sessionSecret' => 'Секретний ключ сесії',
        'sessionSecretDesc' => 'Випадковий рядок для безпеки сесій',
        'sessionSecretPlaceholder' => 'Згенеруйте або введіть випадковий рядок',
        'generateSecret' => 'Згенерувати',
        'serverSettings' => "Налаштування сервера (Необов'язково)",
        'showConnect' => 'Показати кнопку підключення',
        'serverIp' => 'IP CS2 сервера',
        'serverIpPlaceholder' => '192.168.1.100',
        'serverPort' => 'Порт CS2 сервера',
        'serverPortPlaceholder' => '27015',
        'serverPassword' => 'Пароль сервера (RCON)',
        'serverPasswordPlaceholder' => 'Ваш RCON пароль',
        'connectionFailed' => 'Не вдалося підключитися до бази даних',
        'invalidSteamId' => 'Невірний формат Steam ID',
        'skinsDbSettings' => 'Налаштування бази даних скинів (SkinChanger)',
        'siteDbSettings' => 'Налаштування бази даних сайту',
    ],
    'pl' => [
        'title' => 'Kreator instalacji',
        'step' => 'Krok',
        'next' => 'Dalej',
        'back' => 'Wstecz',
        'finish' => 'Zakoncz',
        'selectLanguage' => 'Wybierz jezyk',
        'languageDesc' => 'Wybierz jezyk instalatora',
        'projectSettings' => 'Ustawienia projektu',
        'steamSettings' => 'Ustawienia Steam',
        'databaseSettings' => 'Ustawienia bazy danych',
        'steamApiKey' => 'Steam Web API Key',
        'steamApiKeyPlaceholder' => 'Twoj Steam Web API Key',
        'steamApiKeyDesc' => 'Pobierz na <a href="https://steamcommunity.com/dev/apikey" target="_blank">steamcommunity.com/dev/apikey</a>',
        'verifySteam' => 'Zweryfikuj Steam ID',
        'verifying' => 'Weryfikacja...',
        'verified' => 'Potwierdzono! To twoje konto',
        'notVerified' => 'To nie wyglada na twoje konto',
        'dbHost' => 'Host bazy danych',
        'dbHostPlaceholder' => 'localhost',
        'dbUser' => 'Uzytkownik bazy danych',
        'dbUserPlaceholder' => 'root',
        'dbPassword' => 'Haslo bazy danych',
        'dbPasswordPlaceholder' => 'Twoje haslo do bazy danych',
        'dbPort' => 'Port bazy danych',
        'dbPortPlaceholder' => '3306',
        'siteDbName' => 'Nazwa bazy strony',
        'siteDbNamePlaceholder' => 'awesome_site',
        'siteDbNameDesc' => 'Baza dla ustawien strony',
        'finishInstall' => 'Instalacja zakonczona',
        'siteDbSettings' => 'Baza danych strony',
        'sessionSecret' => 'Tajny klucz sesji',
        'sessionSecretDesc' => 'Losowy ciag dla bezpieczenstwa sesji',
        'sessionSecretPlaceholder' => 'Wygeneruj lub wpisz losowy ciag',
        'generateSecret' => 'Generuj',
        'serverSettings' => 'Ustawienia serwera (Opcjonalne)',
        'showConnect' => 'Pokaz przycisk polaczenia',
        'serverIp' => 'IP serwera CS2',
        'serverIpPlaceholder' => '192.168.1.100',
        'serverPort' => 'Port serwera CS2',
        'serverPortPlaceholder' => '27015',
        'serverPassword' => 'Haslo serwera (RCON)',
        'serverPasswordPlaceholder' => 'Twoje haslo RCON',
    ],
    'ru' => [
        'title' => 'Мастер установки',
        'step' => 'Шаг',
        'next' => 'Далее',
        'back' => 'Назад',
        'finish' => 'Завершить',
        'selectLanguage' => 'Выберите язык',
        'languageDesc' => 'Выберите предпочитаемый язык для установщика',
        'projectSettings' => 'Настройки проекта',
        'projectName' => 'Название проекта',
        'projectNamePlaceholder' => 'Мой Skin Changer',
        'projectNameDesc' => 'Название вашего сайта',
        'lang' => 'Язык сайта',
        'langDesc' => 'Язык по умолчанию для вашего сайта',
        'host' => 'Хост / Домен',
        'hostPlaceholder' => 'localhost или ваш-домен.рф',
        'hostDesc' => 'Хостнейм вашего сайта (без http://)',
        'protocol' => 'Протокол',
        'protocolDesc' => 'Используйте HTTPS для продакшена',
        'port' => 'Порт',
        'portDesc' => 'Порт для запуска сервера',
        'steamSettings' => 'Настройки Steam',
        'steamApiKey' => 'Steam Web API ключ',
        'steamApiKeyPlaceholder' => 'Ваш Steam Web API ключ',
        'steamApiKeyDesc' => 'Получите на <a href="https://steamcommunity.com/dev/apikey" target="_blank">steamcommunity.com/dev/apikey</a>',
        'steamId' => 'Ваш Steam ID',
        'steamIdPlaceholder' => 'STEAM_1:0:12345678',
        'steamIdDesc' => 'Введите ваш Steam ID для подтверждения владения',
        'verifySteam' => 'Подтвердить Steam ID',
        'verifying' => 'Проверка...',
        'verified' => 'Подтверждено! Это ваш аккаунт',
        'notVerified' => 'Это похоже не ваш аккаунт',
        'databaseSettings' => 'Настройки базы данных',
        'dbHost' => 'Хост базы данных',
        'dbHostPlaceholder' => 'localhost',
        'dbUser' => 'Имя пользователя БД',
        'dbUserPlaceholder' => 'root',
        'dbPassword' => 'Пароль базы данных',
        'dbPasswordPlaceholder' => '',
        'dbName' => 'Имя базы данных',
        'dbNamePlaceholder' => 'weaponpaints',
        'siteDbNamePlaceholder' => 'awesome_site',
        'dbPort' => 'Порт базы данных',
        'dbPortPlaceholder' => '3306',
        'siteDbName' => 'Название базы сайта',
        'siteDbNameDesc' => 'База для настроек сайта (navbar, footer, etc.)',
        'connectionFailed' => 'Не удалось подключиться к базе данных',
        'invalidSteamId' => 'Неверный формат Steam ID',
        'skinsDbSettings' => 'Настройки базы данных скинов (SkinChanger)',
        'siteDbSettings' => 'Настройки базы данных сайта',
        'sessionSecret' => 'Секретный ключ сессии',
        'sessionSecretDesc' => 'Случайная строка для безопасности сессий (мин 32 символа)',
        'sessionSecretPlaceholder' => 'Сгенерируйте или введите случайную строку',
        'generateSecret' => 'Сгенерировать',
        'serverSettings' => 'Настройки сервера (Необязательно)',
        'showConnect' => 'Показать кнопку подключения',
        'serverIp' => 'IP CS2 сервера',
        'serverIpPlaceholder' => '192.168.1.100',
        'serverPort' => 'Порт CS2 сервера',
        'serverPortPlaceholder' => '27015',
        'serverPassword' => 'Пароль сервера (RCON)',
        'serverPasswordPlaceholder' => 'Ваш RCON пароль',
    ],
];

$currentLang = $currentLang ?? 'en';
$il = $installerLangs[$currentLang] ?? $installerLangs['en'];

// Get path from global scope (set by index.php)
$path = $path ?? '/';

// Debug: log the path

// Determine install sub-path (remove /install prefix, keep language if present)
$installPath = preg_replace('#^/install(/.*)?$#', '$1', $path);
if ($installPath === null || $installPath === '') {
    $installPath = '/';
}
// Remove leading slash for comparison
$installPath = ltrim($installPath, '/');


// The first installer screen must always be neutral and readable.
// After the user chooses RU/EN, the selected language is used from step 2 onward.
if ($installPath === '') {
    $currentLang = 'en';
    $il = $installerLangs['en'];
}

// Handle Steam ID verification via server-side proxy
if (strpos($installPath, 'verify-steam') !== false && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireSameOriginRequest();
    $verifyInput = getJsonBody();
    $apiKey = trim((string)($verifyInput['apikey'] ?? ''));
    $steamId = preg_replace('/[^0-9]/', '', (string)($verifyInput['steamid'] ?? ''));

    $verifyErrors = [
        'en' => [
            'missingApiKey' => 'Missing Steam API key',
            'missingSteamId' => 'Missing SteamID',
            'invalidSteamId' => 'Invalid SteamID64 format. Must be 17 digits starting with 7656119',
            'contactFailed' => 'Failed to contact Steam API',
            'apiRejected' => 'Steam rejected the API key. Check that the key is active and was created for this domain.',
            'playerNotFound' => 'Player not found',
        ],
        'ru' => [
            'missingApiKey' => 'Отсутствует Steam API ключ',
            'missingSteamId' => 'Отсутствует SteamID',
            'invalidSteamId' => 'Неверный формат SteamID64. Должен быть 17 цифр и начинаться с 7656119',
            'contactFailed' => 'Не удалось связаться со Steam API',
            'apiRejected' => 'Steam отклонил API-ключ. Проверьте, что ключ активен и создан для этого домена.',
            'playerNotFound' => 'Игрок не найден',
        ],
        'uk' => [
            'missingApiKey' => 'Відсутній Steam API ключ',
            'missingSteamId' => 'Відсутній SteamID',
            'invalidSteamId' => 'Невірний формат SteamID64. Має бути 17 цифр і починатися з 7656119',
            'contactFailed' => "Не вдалося зв'язатися зі Steam API",
            'apiRejected' => 'Steam відхилив API-ключ. Перевірте, що ключ активний і створений для цього домену.',
            'playerNotFound' => 'Гравця не знайдено',
        ],
        'pl' => [
            'missingApiKey' => 'Brak klucza Steam API',
            'missingSteamId' => 'Brak SteamID',
            'invalidSteamId' => 'Nieprawidlowy format SteamID64. Musi miec 17 cyfr i zaczynac sie od 7656119',
            'contactFailed' => 'Nie udalo sie polaczyc ze Steam API',
            'apiRejected' => 'Steam odrzucil klucz API. Sprawdz, czy klucz jest aktywny i utworzony dla tej domeny.',
            'playerNotFound' => 'Nie znaleziono gracza',
        ],
    ];
    $verifyText = $verifyErrors[$currentLang] ?? $verifyErrors['en'];

    // Validate parameters
    if (empty($apiKey)) {
        jsonResponse(['success' => false, 'error' => $verifyText['missingApiKey']], 422);
    }
    if (empty($steamId)) {
        jsonResponse(['success' => false, 'error' => $verifyText['missingSteamId']]);
    }
    if (!preg_match('/^7656119\d{10}$/D', $steamId)) {
        jsonResponse(['success' => false, 'error' => $verifyText['invalidSteamId']]);
    }

    $url = 'https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?key=' . urlencode($apiKey) . '&steamids=' . urlencode($steamId);

    $json = false;
    $httpStatus = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'AwesomeCMS-Installer/1.0',
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if (defined('CURLOPT_PROTOCOLS') && defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        $json = curl_exec($ch);
        $httpStatus = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "User-Agent: AwesomeCMS-Installer/1.0\r\n",
            ],
        ]);
        $json = @file_get_contents($url, false, $ctx);
        foreach ((array)($http_response_header ?? []) as $responseHeader) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', (string)$responseHeader, $statusMatch)) {
                $httpStatus = (int)$statusMatch[1];
                break;
            }
        }
    }

    if (!is_string($json) || trim($json) === '') {
        jsonResponse(['success' => false, 'error' => $verifyText['contactFailed']], 502);
    }

    if ($httpStatus >= 500) {
        jsonResponse(['success' => false, 'error' => $verifyText['contactFailed']], 502);
    }
    $data = json_decode($json, true);
    if ($httpStatus === 401 || $httpStatus === 403 || !is_array($data)) {
        jsonResponse(['success' => false, 'error' => $verifyText['apiRejected']], 422);
    }
    if (!isset($data['response']['players']) || !is_array($data['response']['players'])) {
        jsonResponse(['success' => false, 'error' => $verifyText['apiRejected']], 422);
    }
    $players = $data['response']['players'];

    if (!empty($players)) {
        jsonResponse([
            'success' => true,
            'player' => [
                'steamid' => $steamId,
                'personaname' => sanitizePlayerDisplayText((string)($players[0]['personaname'] ?? 'Steam user'), 128),
                'avatarfull' => sanitizeHttpImageUrl((string)($players[0]['avatarfull'] ?? $players[0]['avatarmedium'] ?? $players[0]['avatar'] ?? '')),
            ]
        ]);
    } else {
        jsonResponse([
            'success' => false,
            'error' => $verifyText['playerNotFound']
        ]);
    }
}

// Handle save-config POST
if ($installPath === 'save-config' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireSameOriginRequest();
        $data = getJsonBody();

    if (
        empty($data['navbarName']) && empty($data['projectName']) ||
        empty($data['steamApiKey']) || empty($data['steamId']) ||
        empty($data['siteDbHost']) || empty($data['siteDbUser']) || empty($data['siteDbName']) ||
        empty($data['siteDbPort'])
    ) {
        jsonResponse(['success' => false, 'message' => 'Missing required fields'], 400);
    }

    $ownerSteamId = preg_replace('/[^0-9]/', '', (string)($data['steamId'] ?? ''));
    $steamApiKey = trim((string)($data['steamApiKey'] ?? ''));
    $siteName = sanitizeUserText((string)($data['navbarName'] ?? $data['projectName'] ?? ''), 100, false);
    $pageTitle = sanitizeUserText((string)($data['pageTitle'] ?? $siteName), 160, false);
    $metaDescription = sanitizeUserText((string)($data['metaDescription'] ?? ''), 320, false);
    $websiteLang = in_array((string)($data['websiteLang'] ?? 'en'), ['ru', 'en', 'uk', 'pl'], true)
        ? (string)$data['websiteLang']
        : 'en';
    if (!preg_match('/^7656119\d{10}$/D', $ownerSteamId) || strlen($steamApiKey) < 20 || strlen($steamApiKey) > 128 || $siteName === '') {
        jsonResponse(['success' => false, 'message' => 'Invalid project or Steam credentials'], 422);
    }
    if (!awesomePdoDriverAvailable('mysql')) {
        jsonResponse([
            'success' => false,
            'message' => 'PHP extension pdo_mysql is not installed or enabled on the server.',
        ], 503);
    }

    // Create site database and initialize tables
    try {
        $siteDbHost = normalizeNetworkHost((string)($data['siteDbHost'] ?? 'localhost'));
        $siteDbPort = max(1, min(65535, (int)($data['siteDbPort'] ?? 3306)));
        $siteDbUser = sanitizeUserText((string)($data['siteDbUser'] ?? 'root'), 128, false);
        $siteDbPassword = (string)($data['siteDbPassword'] ?? '');
        $siteDbName = normalizeDatabaseName((string)($data['siteDbName'] ?? 'awesome_site'));
        if ($siteDbHost === '' || $siteDbUser === '' || $siteDbName === '') {
            jsonResponse(['success' => false, 'message' => 'Invalid database connection settings'], 422);
        }

        // Hosting panels usually create databases and grant access beforehand.
        // Connect directly so installation does not require the global CREATE DATABASE privilege.
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $siteDbHost, $siteDbPort, $siteDbName);
        $pdo = new PDO($dsn, $siteDbUser, $siteDbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        
        // Create tables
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
                `ip` VARCHAR(45) NOT NULL,
                `port` INT DEFAULT 27015,
                `rcon` VARCHAR(255) DEFAULT '',
                `is_active` TINYINT(1) DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Seed only empty tables. Retrying installation must never erase existing settings.
        if ((int)$pdo->query("SELECT COUNT(*) FROM navbar_items")->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO navbar_items (name, path, sort, icon) VALUES (:name, :path, :sort, :icon)");
            $stmt->execute(['name' => 'Home', 'path' => '/', 'sort' => 0, 'icon' => 'fa-home']);
            $stmt->execute(['name' => 'Skins', 'path' => '/skins', 'sort' => 1, 'icon' => 'fa-paint-brush']);
            $stmt->execute(['name' => 'Request', 'path' => '/request', 'sort' => 2, 'icon' => 'fa-envelope-open-text']);
            $stmt->execute(['name' => 'Report', 'path' => '/report', 'sort' => 3, 'icon' => 'fa-triangle-exclamation']);
        }
        if ((int)$pdo->query("SELECT COUNT(*) FROM footer_items")->fetchColumn() === 0) {
            $stmtF = $pdo->prepare("INSERT INTO footer_items (name, path, sort) VALUES (:name, :path, :sort)");
            $stmtF->execute(['name' => 'Home', 'path' => '/', 'sort' => 0]);
            $stmtF->execute(['name' => 'Skins', 'path' => '/skins', 'sort' => 1]);
            $stmtF->execute(['name' => 'Request', 'path' => '/request', 'sort' => 2]);
            $stmtF->execute(['name' => 'Report', 'path' => '/report', 'sort' => 3]);
        }
        $stmt = $pdo->prepare("INSERT INTO footer_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = setting_value");
        $stmt->execute(['key' => 'text', 'value' => 'Your custom footer text here']);
        $stmt = $pdo->prepare("INSERT INTO template_blocks (block_id, block_order, is_visible) VALUES (:id, :order, :visible) ON DUPLICATE KEY UPDATE block_id = block_id");
        $stmt->execute(['id' => 'servers', 'order' => 0, 'visible' => 1]);
        $stmt->execute(['id' => 'stats', 'order' => 1, 'visible' => 0]);
        $stmt->execute(['id' => 'info', 'order' => 2, 'visible' => 0]);
        
    } catch (PDOException $e) {
        if (function_exists('awesomeLog')) {
            awesomeLog('error', 'Install site database creation failed', ['error' => $e->getMessage()]);
        }
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        if ($driverCode === 1049) {
            $message = 'Database does not exist. Create it in the hosting panel first, then repeat installation.';
        } elseif (in_array($driverCode, [1044, 1045], true)) {
            $message = 'Database access denied. Check database name, username, password and user permissions.';
        } elseif (in_array($driverCode, [2002, 2003, 2005], true)) {
            $message = 'Cannot connect to MySQL. Check the database host and port.';
        } else {
            $message = 'Failed to initialize the site database. Check MySQL permissions and server logs.';
        }
        jsonResponse(['success' => false, 'message' => $message], 422);
    }

    $configData = [
        'base_url' => trustedBaseUrl([]),
        'name' => $siteName,
        'pageTitle' => $pageTitle,
        'metaDescription' => $metaDescription,
        'lang' => $websiteLang,
        'enabled_languages' => ['ru', 'en', 'uk', 'pl'],
        'siteDB' => [
            'host'     => $siteDbHost,
            'user'     => $siteDbUser,
            'password' => $siteDbPassword,
            'database' => $siteDbName,
            'port'     => $siteDbPort,
        ],
        'DB' => [
            'host'     => 'localhost',
            'user'     => 'root',
            'password' => '',
            'database' => '',
            'port'     => 3306,
            'label'    => 'Skins Main',
            'tag'      => 'main',
            'active_profile_id' => 'primary',
            'profiles' => [[
                'id' => 'primary',
                'label' => 'Skins Main',
                'tag' => 'main',
                'host' => 'localhost',
                'user' => 'root',
                'password' => '',
                'database' => '',
                'port' => 3306,
            ]],
        ],
        'levelranks' => [
            'enabled' => false,
            'host' => 'localhost',
            'port' => 3306,
            'database' => '',
            'table' => 'lvl_base',
            'user' => '',
            'password' => '',
            'label' => 'LevelRanks Main',
            'tag' => 'main',
            'active_profile_id' => 'primary',
            'profiles' => [[
                'id' => 'primary',
                'label' => 'LevelRanks Main',
                'tag' => 'main',
                'enabled' => false,
                'host' => 'localhost',
                'port' => 3306,
                'database' => '',
                'table' => 'lvl_base',
                'user' => '',
                'password' => '',
            ]],
        ],
        'adminsystem' => [
            'enabled' => false,
            'host' => 'localhost',
            'port' => 3306,
            'database' => '',
            'user' => '',
            'password' => '',
            'prefix' => 'as_',
            'label' => 'Admin System Main',
            'tag' => 'main',
            'active_profile_id' => 'primary',
            'profiles' => [[
                'id' => 'primary',
                'label' => 'Admin System Main',
                'tag' => 'main',
                'enabled' => false,
                'host' => 'localhost',
                'port' => 3306,
                'database' => '',
                'user' => '',
                'password' => '',
                'prefix' => 'as_',
            ]],
        ],
        'leaderboard' => [
            'enabled' => true,
            'title' => 'CS2 Leaderboard',
            'subtitle' => 'Compare your stats and rank among the strongest players on the server.',
            'hide_modes' => false,
            'default_period' => 'month',
            'rank_icon_pack' => 'classic',
            'custom_rank_folder' => '',
            'rows_limit' => 25,
        ],
        'HOST'           => safeRequestAuthority('localhost'),
        'PROTOCOL'       => parse_url(trustedBaseUrl([]), PHP_URL_SCHEME) ?: 'http',
        'PORT'           => (int)($_SERVER['SERVER_PORT'] ?? 80),
        'INTERNAL_HOST'  => '0.0.0.0',
        'STEAMAPIKEY'    => $steamApiKey,
        'steamId'        => $ownerSteamId,
        'LOG_LEVEL'      => 'INFO',
    ];

    $configPath = ROOT_DIR . '/config.json';
    $result = writeJsonFileAtomic($configPath, $configData);

    if ($result === false) {
        $err = error_get_last();
        $errMsg = $err ? $err['message'] : 'No error reported by PHP';
        jsonResponse([
            'success' => false,
            'message' => 'Cannot write config.json. PHP says: ' . $errMsg,
        ], 200);
    }

    jsonResponse(['success' => true]);
    } catch (Throwable $e) {
        jsonResponse([
            'success' => false,
            'message' => 'CRASH: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine()
        ], 200);
    }
}

// Render install step pages
$step = 1;
if ($installPath === 'step2') {
    $step = 2;
} elseif ($installPath === 'step3') {
    $step = 3;
} elseif ($installPath === 'step4') {
    $step = 4;
} elseif ($installPath === 'step5') {
    $step = 5;
}

require ROOT_DIR . '/views/install/step' . $step . '.php';
