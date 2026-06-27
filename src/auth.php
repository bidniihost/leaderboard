<?php
/**
 * Steam OpenID Authentication (PHP 8.1+)
 * Lightweight implementation without external libraries
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */

function getSteamLoginUrl(array $config): string
{
    $baseUrl = trustedBaseUrl($config);

    $state = (string)($_SESSION['steam_openid_state'] ?? '');
    $returnUrl = "{$baseUrl}/api/auth/steam/return" . ($state !== '' ? ('?state=' . rawurlencode($state)) : '');
    $realm = "{$baseUrl}/";

    $params = [
        'openid.ns'         => 'http://specs.openid.net/auth/2.0',
        'openid.mode'       => 'checkid_setup',
        'openid.return_to'  => $returnUrl,
        'openid.realm'      => $realm,
        'openid.identity'   => 'http://specs.openid.net/auth/2.0/identifier_select',
        'openid.claimed_id' => 'http://specs.openid.net/auth/2.0/identifier_select',
    ];

    return 'https://steamcommunity.com/openid/login?' . http_build_query($params);
}

function getSteamReturnFallback(array $config): string
{
    $lang = trim((string)($config['lang'] ?? 'en'));
    if ($lang === '') {
        $lang = 'en';
    }

    return '/' . $lang;
}

function sanitizeSteamReturnPath(string $value, array $config): string
{
    $value = trim($value);
    if ($value === '') {
        return getSteamReturnFallback($config);
    }

    if (preg_match('~^https?://~i', $value)) {
        $parts = parse_url($value);
        $trustedParts = parse_url(trustedBaseUrl($config));
        if (!is_array($parts) || !is_array($trustedParts)) {
            return getSteamReturnFallback($config);
        }
        $targetScheme = strtolower((string)($parts['scheme'] ?? ''));
        $targetHost = strtolower((string)($parts['host'] ?? ''));
        $targetPort = (int)($parts['port'] ?? ($targetScheme === 'https' ? 443 : 80));
        $trustedScheme = strtolower((string)($trustedParts['scheme'] ?? ''));
        $trustedHost = strtolower((string)($trustedParts['host'] ?? ''));
        $trustedPort = (int)($trustedParts['port'] ?? ($trustedScheme === 'https' ? 443 : 80));
        if (isset($parts['user'])
            || isset($parts['pass'])
            || $targetScheme !== $trustedScheme
            || $targetHost === ''
            || !hash_equals($trustedHost, $targetHost)
            || $targetPort !== $trustedPort
        ) {
            return getSteamReturnFallback($config);
        }
        $path = (string)($parts['path'] ?? '/');
        $query = isset($parts['query']) ? ('?' . $parts['query']) : '';
        $value = $path . $query;
    }

    $value = sanitizeLocalRedirectPath($value, getSteamReturnFallback($config));

    if ($value === '' || strpos($value, '/api/auth/steam') === 0) {
        return getSteamReturnFallback($config);
    }

    return $value;
}

function steamLogin(array $config): void
{
    $returnTo = (string)($_GET['return'] ?? '');
    if ($returnTo === '' && !empty($_SERVER['HTTP_REFERER'])) {
        $returnTo = (string)$_SERVER['HTTP_REFERER'];
    }
    $_SESSION['steam_return_to'] = sanitizeSteamReturnPath($returnTo, $config);
    $_SESSION['steam_openid_state'] = bin2hex(random_bytes(24));
    $_SESSION['steam_openid_started_at'] = time();

    $url = getSteamLoginUrl($config);
    header('Location: ' . $url);
    exit;
}

function steamReturn(array $config): void
{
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
    
    // Merge all sources
    $openidData = array_merge($parsedQuery, $parsedPost, $_GET, $_POST);

    $expectedState = (string)($_SESSION['steam_openid_state'] ?? '');
    $providedState = (string)($openidData['state'] ?? '');
    $startedAt = (int)($_SESSION['steam_openid_started_at'] ?? 0);
    unset($_SESSION['steam_openid_state'], $_SESSION['steam_openid_started_at']);
    if ($expectedState === '' || $providedState === '' || !hash_equals($expectedState, $providedState) || $startedAt < (time() - 900)) {
        header('Location: ' . getSteamReturnFallback($config));
        exit;
    }
    
    // Verify the OpenID response
    if (!isset($openidData['openid_claimed_id'])) {
        error_log("No openid_claimed_id in response, redirecting back");
        header('Location: ' . sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config));
        exit;
    }

    $signedFields = array_filter(array_map('trim', explode(',', (string)($openidData['openid_signed'] ?? ''))));
    foreach (['op_endpoint', 'claimed_id', 'identity', 'return_to', 'response_nonce', 'assoc_handle'] as $requiredField) {
        if (!in_array($requiredField, $signedFields, true)) {
            header('Location: ' . getSteamReturnFallback($config));
            exit;
        }
    }

    if ((string)($openidData['openid_op_endpoint'] ?? '') !== 'https://steamcommunity.com/openid/login') {
        header('Location: ' . getSteamReturnFallback($config));
        exit;
    }

    // Validate with Steam
    $params = [
        'openid.assoc_handle' => $openidData['openid_assoc_handle'] ?? '',
        'openid.signed'       => $openidData['openid_signed'] ?? '',
        'openid.sig'          => $openidData['openid_sig'] ?? '',
        'openid.ns'           => 'http://specs.openid.net/auth/2.0',
        'openid.mode'         => 'check_authentication',
    ];

    foreach ($signedFields as $item) {
        $key = 'openid_' . str_replace('.', '_', $item);
        if (isset($openidData[$key])) {
            $params['openid.' . $item] = $openidData[$key];
        }
    }

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($params),
            'timeout' => 10,
        ],
    ]);

    $response = @file_get_contents('https://steamcommunity.com/openid/login', false, $ctx);

    if ($response === false || strpos($response, 'is_valid:true') === false) {
        header('Location: ' . sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config));
        exit;
    }

    // Extract Steam ID from claimed_id
    $claimedId = (string)($openidData['openid_claimed_id'] ?? '');
    if (!preg_match('#^https://steamcommunity\.com/openid/id/(7656119\d{10})$#D', $claimedId, $matches)) {
        header('Location: ' . sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config));
        exit;
    }

    $steamId64 = $matches[1];

    // Fetch player info from Steam API
    $apiKey = trim((string)(getenv('AWESOME_STEAM_API_KEY') ?: ($config['STEAMAPIKEY'] ?? '')));
    if ($apiKey === '') {
        header('Location: ' . sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config));
        exit;
    }

    $apiUrl = "https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v0002/?key={$apiKey}&steamids={$steamId64}";
    $steamCtx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'header' => "User-Agent: AwesomeAuth/1.0\r\n"
        ]
    ]);
    $playerData = @file_get_contents($apiUrl, false, $steamCtx);

    if ($playerData === false) {
        header('Location: ' . sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config));
        exit;
    }

    $playerJson = json_decode($playerData, true);
    $players = $playerJson['response']['players'] ?? [];

    if (empty($players)) {
        header('Location: ' . sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config));
        exit;
    }

    $player = $players[0];

    // Store user in session
    $_SESSION['steam_user'] = [
        'steamid'     => $steamId64,
        'displayName' => sanitizePlayerDisplayText((string)($player['personaname'] ?? 'Unknown'), 128),
        'avatar'      => sanitizeHttpImageUrl((string)($player['avatar'] ?? '')),
        'avatarmedium'=> sanitizeHttpImageUrl((string)($player['avatarmedium'] ?? '')),
        'avatarfull'  => sanitizeHttpImageUrl((string)($player['avatarfull'] ?? '')),
        'profileurl'  => sanitizeSteamCommunityUrl((string)($player['profileurl'] ?? '')),
        'id'          => $steamId64,
        'photos'      => [
            ['value' => sanitizeHttpImageUrl((string)($player['avatar'] ?? ''))],
            ['value' => sanitizeHttpImageUrl((string)($player['avatarmedium'] ?? ''))],
            ['value' => sanitizeHttpImageUrl((string)($player['avatarfull'] ?? ''))],
        ],
    ];

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    if (function_exists('awesomeTrackVisitor')) {
        awesomeTrackVisitor($_SESSION['steam_user']);
    }

    $returnTo = sanitizeSteamReturnPath((string)($_SESSION['steam_return_to'] ?? ''), $config);
    unset($_SESSION['steam_return_to']);
    header('Location: ' . $returnTo);
    exit;
}
