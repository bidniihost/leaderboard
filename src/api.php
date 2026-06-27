<?php
/**
 * Weapon API - AJAX replacement for Socket.IO
 * PHP 8.1+
 * 
 * Author: untake
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */

require_once ROOT_DIR . '/src/db.php';
require_once ROOT_DIR . '/src/helpers.php';
require_once ROOT_DIR . '/src/fallback_store.php';

function handleWeaponApi(string $path, array $config): void
{
    header('Content-Type: application/json');
    requireSameOriginRequest();

    if (empty($_SESSION['steam_user']['steamid'])) {
        jsonResponse(['error' => 'Unauthorized. Please login via Steam.'], 401);
    }

    // Extract action from path: /api/weapon/{action}
    $action = str_replace('/api/weapon/', '', $path);
    $action = rtrim($action, '/');

    $data = getJsonBody();
    $rawSize = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($rawSize > 1024 * 1024) {
        jsonResponse(['error' => 'Payload too large'], 413);
    }
    $sessionSteamId = (string)$_SESSION['steam_user']['steamid'];
    $steamid = (string)($data['steamid'] ?? '');
    if ($steamid !== '' && $steamid !== $sessionSteamId) {
        jsonResponse(['error' => 'SteamID mismatch'], 403);
    }
    $data['steamid'] = $sessionSteamId;

    try {
        $pdo = getDb($config);
    } catch (Throwable $e) {
        error_log('API database init failed: ' . $e->getMessage());
        dispatchWeaponApiFallback($action, $data);
    }

    try {
        switch ($action) {
            case 'get-weapon-skins':
                getWeaponSkins($pdo, $data);
                break;
            case 'get-team-knives':
                getTeamKnives($pdo, $data);
                break;
            case 'get-team-gloves':
                getTeamGloves($pdo, $data);
                break;
            case 'get-loadout-accessories':
                getLoadoutAccessories($pdo, $data);
                break;
            case 'change-knife':
                changeKnife($pdo, $data);
                break;
            case 'change-gloves':
                changeGloves($pdo, $data);
                break;
            case 'revert-equipped-gloves':
                revertEquippedGloves($pdo, $data);
                break;
            case 'change-skin':
                changeSkin($pdo, $data);
                break;
            case 'change-agent':
                changeAgent($pdo, $data);
                break;
            case 'change-music':
                changeMusic($pdo, $data);
                break;
            case 'change-keychain':
                changeKeychain($pdo, $data);
                break;
            case 'change-sticker':
                changeSticker($pdo, $data);
                break;
            case 'reset-sticker':
                resetSticker($pdo, $data);
                break;
            case 'unequip-knife':
                unequipKnife($pdo, $data);
                break;
            case 'unequip-gloves':
                unequipGloves($pdo, $data);
                break;
            case 'reset-skin':
                resetSkin($pdo, $data);
                break;
            case 'change-params':
                changeParams($pdo, $data);
                break;
            default:
                jsonResponse(['error' => 'Unknown action'], 404);
        }
    } catch (PDOException $e) {
        error_log('API Database Error: ' . $e->getMessage());
        dispatchWeaponApiFallback($action, $data);
    } catch (Exception $e) {
        error_log('API Error: ' . $e->getMessage());
        jsonResponse(['error' => 'Internal server error'], 500);
    }
}

function getWeaponSkins(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $type = $data['type'] ?? '';

    $stmt = $pdo->prepare("SELECT weapon_team, weapon_paint_id FROM wp_player_skins WHERE steamid = :sid AND weapon_defindex = :wid");
    $stmt->execute(['sid' => $steamid, 'wid' => $weaponid]);
    $weaponSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonResponse([
        'weaponid'    => $weaponid,
        'type'        => $type,
        'weaponSkins' => $weaponSkins,
    ]);
}

function getTeamKnives(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT weapon_team, knife FROM wp_player_knife WHERE steamid = :sid");
        $stmt->execute(['sid' => $steamid]);
        $knives = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse(['knives' => $knives]);
    } catch (PDOException $e) {
        jsonResponse(['knives' => [], 'error' => 'Database not ready']);
    }
}

function getTeamGloves(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT weapon_team, weapon_defindex FROM wp_player_gloves WHERE steamid = :sid");
        $stmt->execute(['sid' => $steamid]);
        $gloves = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse(['gloves' => $gloves]);
    } catch (PDOException $e) {
        jsonResponse(['gloves' => [], 'error' => 'Database not ready']);
    }
}

function ensureAccessoryTables(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `wp_player_keychains` (
            `steamid` varchar(32) NOT NULL,
            `weapon_defindex` int NOT NULL,
            `weapon_team` tinyint NOT NULL DEFAULT 0,
            `keychain_id` varchar(64) NOT NULL,
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`steamid`, `weapon_defindex`, `weapon_team`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `wp_player_stickers` (
            `steamid` varchar(32) NOT NULL,
            `weapon_defindex` int NOT NULL,
            `weapon_team` tinyint NOT NULL DEFAULT 0,
            `slot` tinyint NOT NULL,
            `sticker_id` varchar(64) NOT NULL,
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`steamid`, `weapon_defindex`, `weapon_team`, `slot`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $keychainColumns = $pdo->query("SHOW COLUMNS FROM `wp_player_keychains`")->fetchAll(PDO::FETCH_ASSOC);
    $keychainColumnNames = array_map(static fn($row) => (string)($row['Field'] ?? ''), $keychainColumns);
    if (!in_array('weapon_team', $keychainColumnNames, true)) {
        $pdo->exec("ALTER TABLE `wp_player_keychains` ADD COLUMN `weapon_team` tinyint NOT NULL DEFAULT 0 AFTER `weapon_defindex`");
    }

    $stickerColumns = $pdo->query("SHOW COLUMNS FROM `wp_player_stickers`")->fetchAll(PDO::FETCH_ASSOC);
    $stickerColumnNames = array_map(static fn($row) => (string)($row['Field'] ?? ''), $stickerColumns);
    if (!in_array('weapon_team', $stickerColumnNames, true)) {
        $pdo->exec("ALTER TABLE `wp_player_stickers` ADD COLUMN `weapon_team` tinyint NOT NULL DEFAULT 0 AFTER `weapon_defindex`");
    }

    $keychainPk = array_values(array_filter($pdo->query("SHOW INDEX FROM `wp_player_keychains` WHERE Key_name = 'PRIMARY'")->fetchAll(PDO::FETCH_ASSOC), static fn($row) => !empty($row['Column_name'])));
    $keychainPkNames = array_map(static fn($row) => (string)$row['Column_name'], $keychainPk);
    if ($keychainPkNames !== ['steamid', 'weapon_defindex', 'weapon_team']) {
        $pdo->exec("ALTER TABLE `wp_player_keychains` DROP PRIMARY KEY, ADD PRIMARY KEY (`steamid`, `weapon_defindex`, `weapon_team`)");
    }

    $stickerPk = array_values(array_filter($pdo->query("SHOW INDEX FROM `wp_player_stickers` WHERE Key_name = 'PRIMARY'")->fetchAll(PDO::FETCH_ASSOC), static fn($row) => !empty($row['Column_name'])));
    $stickerPkNames = array_map(static fn($row) => (string)$row['Column_name'], $stickerPk);
    if ($stickerPkNames !== ['steamid', 'weapon_defindex', 'weapon_team', 'slot']) {
        $pdo->exec("ALTER TABLE `wp_player_stickers` DROP PRIMARY KEY, ADD PRIMARY KEY (`steamid`, `weapon_defindex`, `weapon_team`, `slot`)");
    }
}

function accessoryResolveTeamId(array $data): int
{
    $teamId = (int)($data['teamid'] ?? $data['weapon_team'] ?? 0);
    if (!in_array($teamId, [0, 2, 3], true)) {
        return 0;
    }
    return $teamId;
}

function accessoryKeychainPositions(): array
{
    return [
        1 => [8.0, 0.0, 3.0],
        2 => [10.0, 0.0, 9.2],
        3 => [8.0, 0.0, 1.0],
        4 => [5.7, 0.0, 2.2],
        7 => [6.0, 0.0, 2.0],
        8 => [6.7, 5.0, 3.2],
        9 => [10.0, 0.0, 8.0],
        10 => [7.0, 0.0, 3.0],
        11 => [20.0, 0.0, 5.6],
        13 => [8.5, 1.0, 3.0],
        14 => [4.2, 0.0, 4.8],
        16 => [18.6, 7.0, 12.4],
        17 => [9.0, 0.0, 5.6],
        19 => [8.7, 0.0, 5.9],
        23 => [5.5, 0.0, 3.7],
        24 => [9.0, 0.0, 3.8],
        25 => [4.5, 0.0, 3.7],
        26 => [2.4, 0.0, 2.7],
        27 => [3.8, 0.0, 8.7],
        28 => [1.2, 0.0, 3.8],
        29 => [5.2, 0.0, 0.8],
        30 => [10.1, 5.0, 7.0],
        31 => [5.9, 5.0, 5.1],
        32 => [9.0, 0.0, 2.5],
        33 => [-3.0, 0.0, 2.5],
        34 => [9.0, 0.0, 5.6],
        35 => [6.5, 0.0, 3.7],
        36 => [8.0, 0.0, 1.0],
        38 => [20.0, 0.0, 12.2],
        39 => [7.5, 0.0, 4.0],
        40 => [10.0, 5.0, 3.8],
        60 => [6.0, 0.0, 4.5],
        61 => [7.0, 0.0, 4.0],
        63 => [6.8, 0.0, 4.7],
        64 => [9.0, 0.0, 4.0],
    ];
}

function stickerSlotToColumnMap(): array
{
    return [
        4 => ['column' => 'weapon_sticker_0', 'schema' => 1],
        3 => ['column' => 'weapon_sticker_1', 'schema' => 2],
        2 => ['column' => 'weapon_sticker_2', 'schema' => 3],
        1 => ['column' => 'weapon_sticker_3', 'schema' => 4],
    ];
}

function parseWpPlayerSkinAccessories(array $row): array
{
    $weaponDefindex = (int)($row['weapon_defindex'] ?? 0);
    $weaponTeam = (int)($row['weapon_team'] ?? 0);
    $keychains = [];
    $stickers = [];

    $keychainParts = explode(';', (string)($row['weapon_keychain'] ?? '0;0;0;0;0'));
    $keychainId = trim((string)($keychainParts[0] ?? '0'));
    if ($keychainId !== '' && $keychainId !== '0') {
        $keychains[] = [
            'weapon_defindex' => $weaponDefindex,
            'weapon_team' => $weaponTeam,
            'keychain_id' => $keychainId,
        ];
    }

    foreach (stickerSlotToColumnMap() as $slot => $meta) {
        $parts = explode(';', (string)($row[$meta['column']] ?? '0;0;0;0;0;0;0'));
        $stickerId = trim((string)($parts[0] ?? '0'));
        if ($stickerId === '' || $stickerId === '0') {
            continue;
        }
        $stickers[] = [
            'weapon_defindex' => $weaponDefindex,
            'weapon_team' => $weaponTeam,
            'slot' => $slot,
            'sticker_id' => $stickerId,
        ];
    }

    return ['keychains' => $keychains, 'stickers' => $stickers];
}

function getPlayerSkinRow(PDO $pdo, string $steamid, int $weaponid, int $teamid): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM wp_player_skins WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid LIMIT 1");
    $stmt->execute(['sid' => $steamid, 'wid' => $weaponid, 'tid' => $teamid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function upsertPlayerSkinPaint(PDO $pdo, string $steamid, int $weaponid, int $teamid, int $paintid): void
{
    $skinRow = getPlayerSkinRow($pdo, $steamid, $weaponid, $teamid);
    $weaponWear = (string)($skinRow['weapon_wear'] ?? '0');
    $weaponSeed = (string)($skinRow['weapon_seed'] ?? '0');

    if ($skinRow) {
        $stmt = $pdo->prepare("
            UPDATE wp_player_skins
            SET weapon_paint_id = :pid
            WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid
            LIMIT 1
        ");
        $stmt->execute(['pid' => $paintid, 'sid' => $steamid, 'wid' => $weaponid, 'tid' => $teamid]);
        return;
    }

    $stmt = $pdo->prepare("
        INSERT INTO wp_player_skins (steamid, weapon_team, weapon_defindex, weapon_paint_id, weapon_wear, weapon_seed)
        VALUES (:sid, :tid, :wid, :pid, :wear, :seed)
    ");
    $stmt->execute([
        'sid' => $steamid,
        'tid' => $teamid,
        'wid' => $weaponid,
        'pid' => $paintid,
        'wear' => $weaponWear,
        'seed' => $weaponSeed,
    ]);
}

function getLoadoutAccessoryRows(PDO $pdo, string $steamid): array
{
    $stmt = $pdo->prepare("
        SELECT weapon_defindex, weapon_team, weapon_keychain, weapon_sticker_0, weapon_sticker_1, weapon_sticker_2, weapon_sticker_3, weapon_sticker_4
        FROM wp_player_skins
        WHERE steamid = :sid
    ");
    $stmt->execute(['sid' => $steamid]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $keychains = [];
    $stickers = [];

    foreach ($rows as $row) {
        $parsed = parseWpPlayerSkinAccessories($row);
        $keychains = array_merge($keychains, $parsed['keychains']);
        $stickers = array_merge($stickers, $parsed['stickers']);
    }

    return [
        'keychains' => $keychains,
        'stickers' => $stickers,
    ];
}

function getLoadoutAccessories(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';

    $rows = getLoadoutAccessoryRows($pdo, $steamid);

    jsonResponse([
        'keychains' => $rows['keychains'],
        'stickers' => $rows['stickers']
    ]);
}

function getAccessoryTargetTeams(PDO $pdo, string $steamid, int $weaponid, int $teamid): array
{
    if ($weaponid <= 0) {
        return [];
    }

    if (in_array($teamid, [2, 3], true)) {
        $skinRow = getPlayerSkinRow($pdo, $steamid, $weaponid, $teamid);
        if ($skinRow && (int)($skinRow['weapon_paint_id'] ?? 0) > 0) {
            return [$teamid];
        }
        return [];
    }

    $stmt = $pdo->prepare("
        SELECT weapon_team
        FROM wp_player_skins
        WHERE steamid = :sid
          AND weapon_defindex = :wid
          AND weapon_team IN (2, 3)
          AND weapon_paint_id > 0
    ");
    $stmt->execute([
        'sid' => $steamid,
        'wid' => $weaponid,
    ]);

    $teams = array_map(static fn($row) => (int)($row['weapon_team'] ?? 0), $stmt->fetchAll(PDO::FETCH_ASSOC));
    $teams = array_values(array_unique(array_filter($teams, static fn($value) => in_array($value, [2, 3], true))));
    sort($teams);

    return $teams;
}

function changeKeychain(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $teamid = accessoryResolveTeamId($data);
    $keychainid = trim((string)($data['keychainid'] ?? ''));

    if ($weaponid <= 0 || $keychainid === '' || !in_array($teamid, [0, 2, 3], true)) {
        jsonResponse(['error' => 'Invalid keychain payload'], 400);
    }

    $targetTeams = getAccessoryTargetTeams($pdo, $steamid, $weaponid, $teamid);
    if (empty($targetTeams)) {
        jsonResponse(['error' => 'Equip a skin first before adding a keychain'], 400);
    }

    $positions = accessoryKeychainPositions();
    $coords = $positions[$weaponid] ?? [0.0, 0.0, 0.0];
    $value = $keychainid . ';' . $coords[0] . ';' . $coords[1] . ';' . $coords[2] . ';0';

    $stmt = $pdo->prepare("
        UPDATE wp_player_skins
        SET weapon_keychain = :weapon_keychain
        WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid
        LIMIT 1
    ");
    foreach ($targetTeams as $targetTeamId) {
        $stmt->execute([
            'weapon_keychain' => $value,
            'sid' => $steamid,
            'wid' => $weaponid,
            'tid' => $targetTeamId,
        ]);
    }
    $rows = getLoadoutAccessoryRows($pdo, $steamid);

    jsonResponse([
        'weaponid' => $weaponid,
        'teamid' => $teamid,
        'keychainid' => $keychainid,
        'keychains' => $rows['keychains']
    ]);
}

function changeSticker(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $teamid = accessoryResolveTeamId($data);
    $slot = (int)($data['slot'] ?? 0);
    $stickerid = trim((string)($data['stickerid'] ?? ''));

    if ($weaponid <= 0 || $slot < 1 || $slot > 4 || $stickerid === '' || !in_array($teamid, [0, 2, 3], true)) {
        jsonResponse(['error' => 'Invalid sticker payload'], 400);
    }

    $targetTeams = getAccessoryTargetTeams($pdo, $steamid, $weaponid, $teamid);
    if (empty($targetTeams)) {
        jsonResponse(['error' => 'Equip a skin first before adding stickers'], 400);
    }

    $slotMap = stickerSlotToColumnMap();
    $columnMeta = $slotMap[$slot] ?? null;
    if (!$columnMeta) {
        jsonResponse(['error' => 'Invalid sticker slot'], 400);
    }

    $column = $columnMeta['column'];
    $value = $stickerid . ';' . $columnMeta['schema'] . ';0;0;0;1;0';

    $stmt = $pdo->prepare("
        UPDATE wp_player_skins
        SET `$column` = :sticker_value
        WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid
        LIMIT 1
    ");
    foreach ($targetTeams as $targetTeamId) {
        $stmt->execute([
            'sticker_value' => $value,
            'sid' => $steamid,
            'wid' => $weaponid,
            'tid' => $targetTeamId,
        ]);
    }
    $rows = getLoadoutAccessoryRows($pdo, $steamid);

    jsonResponse([
        'weaponid' => $weaponid,
        'teamid' => $teamid,
        'slot' => $slot,
        'stickerid' => $stickerid,
        'stickers' => $rows['stickers']
    ]);
}

function resetSticker(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $teamid = accessoryResolveTeamId($data);
    $slot = (int)($data['slot'] ?? 0);

    if ($weaponid <= 0 || $slot < 1 || $slot > 4 || !in_array($teamid, [0, 2, 3], true)) {
        jsonResponse(['error' => 'Invalid sticker reset payload'], 400);
    }

    $targetTeams = getAccessoryTargetTeams($pdo, $steamid, $weaponid, $teamid);
    if (empty($targetTeams)) {
        jsonResponse(['error' => 'Equip a skin first before changing stickers'], 400);
    }

    $slotMap = stickerSlotToColumnMap();
    $columnMeta = $slotMap[$slot] ?? null;
    if (!$columnMeta) {
        jsonResponse(['error' => 'Invalid sticker slot'], 400);
    }

    $column = $columnMeta['column'];
    $stmt = $pdo->prepare("
        UPDATE wp_player_skins
        SET `$column` = '0;0;0;0;0;0;0'
        WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid
        LIMIT 1
    ");
    foreach ($targetTeams as $targetTeamId) {
        $stmt->execute([
            'sid' => $steamid,
            'wid' => $weaponid,
            'tid' => $targetTeamId,
        ]);
    }
    $rows = getLoadoutAccessoryRows($pdo, $steamid);

    jsonResponse([
        'weaponid' => $weaponid,
        'teamid' => $teamid,
        'slot' => $slot,
        'stickers' => $rows['stickers']
    ]);
}

function changeKnife(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $knifename = $data['knifename'] ?? '';
    $knifeid = (int)($data['knifeid'] ?? 0);
    $teamid = (int)($data['teamid'] ?? 0);
    $isunequip = !empty($data['isunequip']);

    $oldKnivesWithTeamId = [];

    try {
        if ($teamid === 0) {
            $stmt = $pdo->prepare("SELECT weapon_team, knife FROM wp_player_knife WHERE steamid = :sid");
            $stmt->execute(['sid' => $steamid]);
            $getOldKnives = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($getOldKnives) >= 2) {
                if ($getOldKnives[0]['knife'] === $knifename) {
                    $oldKnivesWithTeamId[] = $getOldKnives[1];
                } elseif ($getOldKnives[1]['knife'] === $knifename) {
                    $oldKnivesWithTeamId[] = $getOldKnives[0];
                } else {
                    $oldKnivesWithTeamId = $getOldKnives;
                }
            }
        } else {
            $stmt = $pdo->prepare("SELECT weapon_team, knife FROM wp_player_knife WHERE steamid = :sid AND weapon_team = :tid");
            $stmt->execute(['sid' => $steamid, 'tid' => $teamid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $oldKnivesWithTeamId[] = $row;
            }
        }

        $stmt = $pdo->prepare("SELECT * FROM wp_player_knife WHERE steamid = :sid");
        $stmt->execute(['sid' => $steamid]);
        $getKnives = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($getKnives) === 2) {
            if ($teamid === 2 || $teamid === 3) {
                $stmt = $pdo->prepare("UPDATE wp_player_knife SET knife = :kn WHERE steamid = :sid AND weapon_team = :tid");
                $stmt->execute(['kn' => $knifename, 'sid' => $steamid, 'tid' => $teamid]);
            } else {
                $stmt = $pdo->prepare("UPDATE wp_player_knife SET knife = :kn WHERE steamid = :sid");
                $stmt->execute(['kn' => $knifename, 'sid' => $steamid]);

                // Sync existing knife skins
                $stmt = $pdo->prepare("SELECT weapon_team, weapon_paint_id, weapon_wear, weapon_seed FROM wp_player_skins WHERE steamid = :sid AND weapon_defindex = :kid");
                $stmt->execute(['sid' => $steamid, 'kid' => $knifeid]);
                $knifeSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($knifeSkins) === 1) {
                    $oppositeTeamId = ($knifeSkins[0]['weapon_team'] == 2) ? 3 : 2;
                    $stmt = $pdo->prepare("INSERT INTO wp_player_skins (steamid, weapon_defindex, weapon_team, weapon_paint_id, weapon_wear, weapon_seed) VALUES (:sid, :kid, :tid, :pid, :wear, :seed)");
                    $stmt->execute([
                        'sid'  => $steamid,
                        'kid'  => $knifeid,
                        'tid'  => $oppositeTeamId,
                        'pid'  => $knifeSkins[0]['weapon_paint_id'],
                        'wear' => $knifeSkins[0]['weapon_wear'],
                        'seed' => $knifeSkins[0]['weapon_seed'],
                    ]);
                }
            }
        } else {
            if (!$isunequip) {
                if ($teamid === 2 || $teamid === 3) {
                    $stmt = $pdo->prepare("INSERT INTO wp_player_knife (steamid, weapon_team, knife) VALUES (:sid, :tid, :kn)");
                    $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'kn' => $knifename]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO wp_player_knife (steamid, weapon_team, knife) VALUES (:sid, :tid, :kn)");
                    $stmt->execute(['sid' => $steamid, 'tid' => 2, 'kn' => $knifename]);
                    $stmt->execute(['sid' => $steamid, 'tid' => 3, 'kn' => $knifename]);
                }
            }
        }

        jsonResponse([
            'oldKnivesWithTeamId' => $oldKnivesWithTeamId,
            'newKnifeName'        => $knifename,
        ]);
    } catch (PDOException $e) {
        error_log('changeKnife error: ' . $e->getMessage());
        jsonResponse([
            'oldKnivesWithTeamId' => [],
            'newKnifeName'        => $knifename,
            'error'               => 'Database not ready'
        ]);
    }
}

function changeGloves(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $glovesid = (int)($data['glovesid'] ?? 0);
    $teamid = (int)($data['teamid'] ?? 0);
    $isunequip = !empty($data['isunequip']);

    $oldGlovesWithTeamId = [];

    if ($teamid === 0) {
        $stmt = $pdo->prepare("SELECT weapon_team, weapon_defindex FROM wp_player_gloves WHERE steamid = :sid");
        $stmt->execute(['sid' => $steamid]);
        $getOldGlovesAll = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($getOldGlovesAll) >= 2) {
            if ((int)$getOldGlovesAll[0]['weapon_defindex'] === $glovesid) {
                $oldGlovesWithTeamId[] = $getOldGlovesAll[1];
            } elseif ((int)$getOldGlovesAll[1]['weapon_defindex'] === $glovesid) {
                $oldGlovesWithTeamId[] = $getOldGlovesAll[0];
            } else {
                $oldGlovesWithTeamId = $getOldGlovesAll;
            }
        }
    } else {
        $stmt = $pdo->prepare("SELECT weapon_team, weapon_defindex FROM wp_player_gloves WHERE steamid = :sid AND weapon_team = :tid");
        $stmt->execute(['sid' => $steamid, 'tid' => $teamid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $oldGlovesWithTeamId[] = $row;
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM wp_player_gloves WHERE steamid = :sid");
    $stmt->execute(['sid' => $steamid]);
    $getGloves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($getGloves) === 2) {
        if ($teamid === 2 || $teamid === 3) {
            $stmt = $pdo->prepare("UPDATE wp_player_gloves SET weapon_defindex = :gid WHERE steamid = :sid AND weapon_team = :tid");
            $stmt->execute(['gid' => $glovesid, 'sid' => $steamid, 'tid' => $teamid]);
        } else {
            $stmt = $pdo->prepare("UPDATE wp_player_gloves SET weapon_defindex = :gid WHERE steamid = :sid");
            $stmt->execute(['gid' => $glovesid, 'sid' => $steamid]);

            // Sync gloves skins
            $stmt = $pdo->prepare("SELECT weapon_team, weapon_paint_id, weapon_wear, weapon_seed FROM wp_player_skins WHERE steamid = :sid AND weapon_defindex = :gid");
            $stmt->execute(['sid' => $steamid, 'gid' => $glovesid]);
            $glovesSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($glovesSkins) === 1) {
                $oppositeTeamId = ($glovesSkins[0]['weapon_team'] == 2) ? 3 : 2;
                $stmt = $pdo->prepare("INSERT INTO wp_player_skins (steamid, weapon_defindex, weapon_team, weapon_paint_id, weapon_wear, weapon_seed) VALUES (:sid, :gid, :tid, :pid, :wear, :seed)");
                $stmt->execute([
                    'sid'  => $steamid,
                    'gid'  => $glovesid,
                    'tid'  => $oppositeTeamId,
                    'pid'  => $glovesSkins[0]['weapon_paint_id'],
                    'wear' => $glovesSkins[0]['weapon_wear'],
                    'seed' => $glovesSkins[0]['weapon_seed'],
                ]);
            }
        }
    } else {
        if (!$isunequip) {
            if ($teamid === 2 || $teamid === 3) {
                $stmt = $pdo->prepare("INSERT INTO wp_player_gloves (steamid, weapon_team, weapon_defindex) VALUES (:sid, :tid, :gid)");
                $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'gid' => $glovesid]);
            } else {
                if (count($getGloves) === 1) {
                    $oppTeam = ($getGloves[0]['weapon_team'] == 2) ? 3 : 2;
                    $stmt = $pdo->prepare("INSERT INTO wp_player_gloves (steamid, weapon_team, weapon_defindex) VALUES (:sid, :tid, :gid)");
                    $stmt->execute(['sid' => $steamid, 'tid' => $oppTeam, 'gid' => $glovesid]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO wp_player_gloves (steamid, weapon_team, weapon_defindex) VALUES (:sid, :tid, :gid)");
                    $stmt->execute(['sid' => $steamid, 'tid' => 2, 'gid' => $glovesid]);
                    $stmt->execute(['sid' => $steamid, 'tid' => 3, 'gid' => $glovesid]);
                }
            }
        }
    }

    jsonResponse([
        'oldGlovesWithTeamId' => $oldGlovesWithTeamId,
        'newGlovesId'         => $glovesid,
    ]);
}

function revertEquippedGloves(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $teamid = (int)($data['teamid'] ?? 0);

    if ($teamid === 2 || $teamid === 3) {
        $stmt = $pdo->prepare("DELETE FROM wp_player_gloves WHERE steamid = :sid AND weapon_team = :tid AND weapon_defindex = :wid");
        $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'wid' => $weaponid]);
    } elseif ($teamid === 0) {
        $stmt = $pdo->prepare("DELETE FROM wp_player_gloves WHERE steamid = :sid AND weapon_defindex = :wid");
        $stmt->execute(['sid' => $steamid, 'wid' => $weaponid]);
    }

    $oppositeTeamId = ($teamid === 2) ? 3 : 2;
    $stmt = $pdo->prepare("SELECT weapon_defindex FROM wp_player_gloves WHERE steamid = :sid AND weapon_team = :tid");
    $stmt->execute(['sid' => $steamid, 'tid' => $oppositeTeamId]);
    $oppositeTeamEquippedGloves = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($teamid !== 0 && count($oppositeTeamEquippedGloves) === 1) {
        $stmt = $pdo->prepare("INSERT INTO wp_player_gloves (steamid, weapon_team, weapon_defindex) VALUES (:sid, :tid, :gid)");
        $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'gid' => $oppositeTeamEquippedGloves[0]['weapon_defindex']]);
    }

    $oppositeGlovesId = ($teamid !== 0 && count($oppositeTeamEquippedGloves) === 1)
        ? (int)$oppositeTeamEquippedGloves[0]['weapon_defindex']
        : -1;

    jsonResponse([
        'teamid'           => $teamid,
        'oppositeGlovesId' => $oppositeGlovesId,
    ]);
}

function changeSkin(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $paintid = (int)($data['paintid'] ?? 0);
    $teamid = (int)($data['teamid'] ?? 0);
    $isreset = !empty($data['isreset']);

    try {
        if (!$isreset) {
            if ($teamid === 2 || $teamid === 3) {
                upsertPlayerSkinPaint($pdo, $steamid, $weaponid, $teamid, $paintid);
            } else {
                upsertPlayerSkinPaint($pdo, $steamid, $weaponid, 2, $paintid);
                upsertPlayerSkinPaint($pdo, $steamid, $weaponid, 3, $paintid);
            }
        }

        $stmt = $pdo->prepare("SELECT * FROM wp_player_skins WHERE steamid = :sid");
        $stmt->execute(['sid' => $steamid]);
        $playerSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse([
            'weaponid'    => $weaponid,
            'paintid'     => $paintid,
            'playerSkins' => $playerSkins,
        ]);
    } catch (PDOException $e) {
        error_log('changeSkin error: ' . $e->getMessage());
        jsonResponse([
            'weaponid'    => $weaponid,
            'paintid'     => $paintid,
            'playerSkins' => [],
            'error'       => 'Database not ready'
        ]);
    }
}

function changeAgent(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $model   = $data['model']   ?? '';
    $team    = $data['team']    ?? '';
    $modelForDb = (in_array(strtolower(trim((string)$model)), ['null', 'default', ''], true)) ? null : $model;
    $currentAgent = $modelForDb === null ? 'null' : $modelForDb;

    // Strict validation for team to prevent SQL injection
    if ($team !== 'ct' && $team !== 't') {
        jsonResponse(['error' => 'Invalid team'], 400);
        return;
    }

    $stmt = $pdo->prepare("SELECT * FROM wp_player_agents WHERE steamid = :sid");
    $stmt->execute(['sid' => $steamid]);
    $getAgent = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($getAgent) >= 1) {
        $stmt = $pdo->prepare("UPDATE wp_player_agents SET agent_{$team} = :model WHERE steamid = :sid");
        $stmt->execute(['model' => $modelForDb, 'sid' => $steamid]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO wp_player_agents (steamid, agent_{$team}) VALUES (:sid, :model)");
        $stmt->execute(['sid' => $steamid, 'model' => $modelForDb]);
    }

    $stmt = $pdo->prepare("SELECT * FROM wp_player_agents WHERE steamid = :sid");
    $stmt->execute(['sid' => $steamid]);
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonResponse([
        'agents'       => $agents,
        'currentAgent' => $currentAgent,
    ]);
}

function changeMusic(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $id = (int)($data['id'] ?? 0);
    $teamid = accessoryResolveTeamId($data);

    if ($teamid === 2 || $teamid === 3) {
        $stmt = $pdo->prepare("SELECT 1 FROM wp_player_music WHERE steamid = :sid AND weapon_team = :tid LIMIT 1");
        $stmt->execute(['sid' => $steamid, 'tid' => $teamid]);
        if ($stmt->fetchColumn() !== false) {
            $stmt = $pdo->prepare("UPDATE wp_player_music SET music_id = :mid WHERE steamid = :sid AND weapon_team = :tid LIMIT 1");
            $stmt->execute(['mid' => $id, 'sid' => $steamid, 'tid' => $teamid]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO wp_player_music (steamid, weapon_team, music_id) VALUES (:sid, :tid, :mid)");
            $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'mid' => $id]);
        }
    } else {
        foreach ([2, 3] as $loopTeamId) {
            $stmt = $pdo->prepare("SELECT 1 FROM wp_player_music WHERE steamid = :sid AND weapon_team = :tid LIMIT 1");
            $stmt->execute(['sid' => $steamid, 'tid' => $loopTeamId]);
            if ($stmt->fetchColumn() !== false) {
                $stmt = $pdo->prepare("UPDATE wp_player_music SET music_id = :mid WHERE steamid = :sid AND weapon_team = :tid LIMIT 1");
                $stmt->execute(['mid' => $id, 'sid' => $steamid, 'tid' => $loopTeamId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO wp_player_music (steamid, weapon_team, music_id) VALUES (:sid, :tid, :mid)");
                $stmt->execute(['sid' => $steamid, 'tid' => $loopTeamId, 'mid' => $id]);
            }
        }
    }

    $stmt = $pdo->prepare("SELECT * FROM wp_player_music WHERE steamid = :sid");
    $stmt->execute(['sid' => $steamid]);
    $newMusic = $stmt->fetchAll(PDO::FETCH_ASSOC);

    jsonResponse([
        'currentMusic' => $id,
        'music'        => $newMusic,
    ]);
}

function unequipKnife(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $teamid = (int)($data['teamid'] ?? 0);
    $knifeid = $data['knifeid'] ?? '';

    $stmt = $pdo->prepare("DELETE FROM wp_player_knife WHERE steamid = :sid AND weapon_team = :tid AND knife = :kid");
    $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'kid' => $knifeid]);

    $stmt = $pdo->prepare("SELECT * FROM wp_player_knife WHERE steamid = :sid AND knife != 'weapon_knife'");
    $stmt->execute(['sid' => $steamid]);
    $knivesLeft = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("INSERT INTO wp_player_knife (steamid, weapon_team, knife) VALUES (:sid, :tid, 'weapon_knife')");
    $stmt->execute(['sid' => $steamid, 'tid' => $teamid]);

    jsonResponse([
        'knifeid'    => $knifeid,
        'teamid'     => $teamid,
        'knivesLeft' => count($knivesLeft),
    ]);
}

function unequipGloves(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $teamid = (int)($data['teamid'] ?? 0);
    $glovesid = (int)($data['glovesid'] ?? 0);

    $stmt = $pdo->prepare("DELETE FROM wp_player_gloves WHERE steamid = :sid AND weapon_team = :tid AND weapon_defindex = :gid");
    $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'gid' => $glovesid]);

    $stmt = $pdo->prepare("INSERT INTO wp_player_gloves (steamid, weapon_team, weapon_defindex) VALUES (:sid, :tid, 0)");
    $stmt->execute(['sid' => $steamid, 'tid' => $teamid]);

    jsonResponse([
        'glovesid' => $glovesid,
        'teamid'   => $teamid,
    ]);
}

function resetSkin(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $teamid = (int)($data['teamid'] ?? 0);

    if ($teamid === 2 || $teamid === 3) {
        $stmt = $pdo->prepare("
            UPDATE wp_player_skins
            SET weapon_paint_id = 0,
                weapon_sticker_0 = '0;0;0;0;0;0;0',
                weapon_sticker_1 = '0;0;0;0;0;0;0',
                weapon_sticker_2 = '0;0;0;0;0;0;0',
                weapon_sticker_3 = '0;0;0;0;0;0;0',
                weapon_sticker_4 = '0;0;0;0;0;0;0',
                weapon_keychain = '0;0;0;0;0'
            WHERE steamid = :sid AND weapon_team = :tid AND weapon_defindex = :wid
        ");
        $stmt->execute(['sid' => $steamid, 'tid' => $teamid, 'wid' => $weaponid]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE wp_player_skins
            SET weapon_paint_id = 0,
                weapon_sticker_0 = '0;0;0;0;0;0;0',
                weapon_sticker_1 = '0;0;0;0;0;0;0',
                weapon_sticker_2 = '0;0;0;0;0;0;0',
                weapon_sticker_3 = '0;0;0;0;0;0;0',
                weapon_sticker_4 = '0;0;0;0;0;0;0',
                weapon_keychain = '0;0;0;0;0'
            WHERE steamid = :sid AND weapon_defindex = :wid
        ");
        $stmt->execute(['sid' => $steamid, 'wid' => $weaponid]);
    }

    $stmt = $pdo->prepare("SELECT * FROM wp_player_skins WHERE steamid = :sid");
    $stmt->execute(['sid' => $steamid]);
    $playerSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $weaponSkinsLeft = array_values(array_filter(
        $playerSkins,
        static fn(array $row): bool =>
            (int)($row['weapon_defindex'] ?? 0) === $weaponid &&
            (int)($row['weapon_paint_id'] ?? 0) !== 0
    ));

    $accessories = getLoadoutAccessoryRows($pdo, $steamid);

    $stmt = $pdo->prepare("SELECT * FROM wp_player_skins WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_paint_id != 0");
    $stmt->execute(['sid' => $steamid, 'wid' => $weaponid]);

    jsonResponse([
        'weaponid'        => $weaponid,
        'teamid'          => $teamid,
        'weaponSkinsLeft' => count($weaponSkinsLeft),
        'playerSkins'     => $playerSkins,
        'keychains'       => $accessories['keychains'],
        'stickers'        => $accessories['stickers'],
    ]);
}

function changeParams(PDO $pdo, array $data): void
{
    $steamid = $data['steamid'] ?? '';
    $weaponid = (int)($data['weaponid'] ?? 0);
    $paintid = (int)($data['paintid'] ?? 0);
    $teamid = (int)($data['teamid'] ?? 0);
    $float = $data['float'] ?? '0.000001';
    $seed = $data['seed'] ?? '1';

    if ($float === '') {
        $float = '0.000001';
    }
    if ($seed === '') {
        $seed = '1';
    }

    try {
        $upsertSkin = static function (PDO $pdo, string $steamid, int $weaponid, int $paintid, int $teamid, string $float, string $seed): void {
            $stmt = $pdo->prepare("SELECT 1 FROM wp_player_skins WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid LIMIT 1");
            $stmt->execute(['sid' => $steamid, 'wid' => $weaponid, 'tid' => $teamid]);
            $exists = $stmt->fetchColumn();

            if ($exists !== false) {
                $stmt = $pdo->prepare("UPDATE wp_player_skins SET weapon_paint_id = :pid, weapon_wear = :f, weapon_seed = :s WHERE steamid = :sid AND weapon_defindex = :wid AND weapon_team = :tid");
                $stmt->execute(['pid' => $paintid, 'f' => $float, 's' => $seed, 'sid' => $steamid, 'wid' => $weaponid, 'tid' => $teamid]);
                return;
            }

            $stmt = $pdo->prepare("INSERT INTO wp_player_skins (steamid, weapon_defindex, weapon_team, weapon_paint_id, weapon_wear, weapon_seed) VALUES (:sid, :wid, :tid, :pid, :f, :s)");
            $stmt->execute(['sid' => $steamid, 'wid' => $weaponid, 'tid' => $teamid, 'pid' => $paintid, 'f' => $float, 's' => $seed]);
        };

        if ($teamid === 2 || $teamid === 3) {
            $upsertSkin($pdo, $steamid, $weaponid, $paintid, $teamid, (string)$float, (string)$seed);
        } else {
            $upsertSkin($pdo, $steamid, $weaponid, $paintid, 2, (string)$float, (string)$seed);
            $upsertSkin($pdo, $steamid, $weaponid, $paintid, 3, (string)$float, (string)$seed);
        }

        $stmt = $pdo->prepare("SELECT * FROM wp_player_skins WHERE steamid = :sid");
        $stmt->execute(['sid' => $steamid]);
        $playerSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse([
            'steamid'  => $steamid,
            'weaponid' => $weaponid,
            'paintid'  => $paintid,
            'teamid'   => $teamid,
            'float'    => $float,
            'seed'     => $seed,
            'playerSkins' => $playerSkins,
        ]);
    } catch (PDOException $e) {
        error_log('changeParams error: ' . $e->getMessage());
        jsonResponse([
            'steamid'  => $steamid,
            'weaponid' => $weaponid,
            'paintid'  => $paintid,
            'teamid'   => null,
            'float'    => $float,
            'seed'     => $seed,
            'error'    => 'Database not ready'
        ]);
    }
}
