<?php

function fallbackStorePath(): string
{
    $dir = ROOT_DIR . '/storage';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    return $dir . '/loadout-fallback.json';
}

function fallbackStoreRead(): array
{
    $path = fallbackStorePath();
    if (!is_file($path)) {
        return ['users' => []];
    }

    $decoded = json_decode((string)file_get_contents($path), true);
    if (!is_array($decoded)) {
        return ['users' => []];
    }

    if (!isset($decoded['users']) || !is_array($decoded['users'])) {
        $decoded['users'] = [];
    }

    return $decoded;
}

function fallbackStoreWrite(array $store): void
{
    file_put_contents(
        fallbackStorePath(),
        json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}

function fallbackDefaultUserState(string $steamid): array
{
    return [
        'skins' => [],
        'knives' => [
            ['steamid' => $steamid, 'weapon_team' => 2, 'knife' => 'weapon_knife'],
            ['steamid' => $steamid, 'weapon_team' => 3, 'knife' => 'weapon_knife'],
        ],
        'gloves' => [
            ['steamid' => $steamid, 'weapon_team' => 2, 'weapon_defindex' => 0],
            ['steamid' => $steamid, 'weapon_team' => 3, 'weapon_defindex' => 0],
        ],
        'agents' => ['steamid' => $steamid, 'agent_ct' => null, 'agent_t' => null],
        'music' => ['steamid' => $steamid, 'weapon_team' => 0, 'music_id' => null],
        'keychains' => [],
        'stickers' => [],
    ];
}

function &fallbackUserState(array &$store, string $steamid): array
{
    if (!isset($store['users'][$steamid]) || !is_array($store['users'][$steamid])) {
        $store['users'][$steamid] = fallbackDefaultUserState($steamid);
    }

    foreach (fallbackDefaultUserState($steamid) as $key => $defaultValue) {
        if (!array_key_exists($key, $store['users'][$steamid])) {
            $store['users'][$steamid][$key] = $defaultValue;
        }
    }

    return $store['users'][$steamid];
}

function fallbackFindTeamIndex(array $items, int $teamid, string $teamKey = 'weapon_team'): int
{
    foreach ($items as $index => $item) {
        if ((int)($item[$teamKey] ?? 0) === $teamid) {
            return $index;
        }
    }

    return -1;
}

function fallbackFindSkinIndex(array $items, int $weaponid, int $teamid): int
{
    foreach ($items as $index => $item) {
        if ((int)($item['weapon_defindex'] ?? 0) === $weaponid && (int)($item['weapon_team'] ?? 0) === $teamid) {
            return $index;
        }
    }

    return -1;
}

function fallbackUpsertSkin(array &$user, string $steamid, int $weaponid, int $paintid, int $teamid): void
{
    $skinIndex = fallbackFindSkinIndex($user['skins'], $weaponid, $teamid);
    if ($skinIndex >= 0) {
        $user['skins'][$skinIndex]['weapon_paint_id'] = $paintid;
        return;
    }

    $user['skins'][] = [
        'steamid' => $steamid,
        'weapon_defindex' => $weaponid,
        'weapon_team' => $teamid,
        'weapon_paint_id' => $paintid,
        'weapon_wear' => 0.000001,
        'weapon_seed' => 1,
    ];
}

function fallbackWeaponSkins(array $user, int $weaponid): array
{
    return array_values(array_filter($user['skins'], static function ($item) use ($weaponid) {
        return (int)($item['weapon_defindex'] ?? 0) === $weaponid;
    }));
}

function dispatchWeaponApiFallback(string $action, array $data): void
{
    $steamid = (string)($data['steamid'] ?? '');
    $store = fallbackStoreRead();
    $user = &fallbackUserState($store, $steamid);

    switch ($action) {
        case 'get-weapon-skins':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $skins = array_map(static function ($item) {
                return [
                    'weapon_team' => (int)($item['weapon_team'] ?? 0),
                    'weapon_paint_id' => (int)($item['weapon_paint_id'] ?? 0),
                ];
            }, fallbackWeaponSkins($user, $weaponid));
            jsonResponse([
                'weaponid' => $weaponid,
                'type' => (string)($data['type'] ?? ''),
                'weaponSkins' => array_values($skins),
                'fallback' => true,
            ]);
            break;

        case 'get-team-knives':
            jsonResponse(['knives' => array_values($user['knives']), 'fallback' => true]);
            break;

        case 'get-team-gloves':
            jsonResponse(['gloves' => array_values($user['gloves']), 'fallback' => true]);
            break;

        case 'get-loadout-accessories':
            jsonResponse([
                'keychains' => array_values($user['keychains']),
                'stickers' => array_values($user['stickers']),
                'fallback' => true,
            ]);
            break;

        case 'change-knife':
            $knifename = (string)($data['knifename'] ?? 'weapon_knife');
            $teamid = (int)($data['teamid'] ?? 0);
            $isunequip = !empty($data['isunequip']);
            $oldKnivesWithTeamId = [];

            if ($teamid === 2 || $teamid === 3) {
                $teamIndex = fallbackFindTeamIndex($user['knives'], $teamid);
                if ($teamIndex >= 0) {
                    $oldKnivesWithTeamId[] = $user['knives'][$teamIndex];
                }
                if (!$isunequip && $teamIndex >= 0) {
                    $user['knives'][$teamIndex]['knife'] = $knifename;
                }
            } else {
                $oldKnivesWithTeamId = array_values(array_filter($user['knives'], static function ($item) use ($knifename) {
                    return (string)($item['knife'] ?? 'weapon_knife') !== $knifename;
                }));
                if (!$isunequip) {
                    foreach ($user['knives'] as &$knife) {
                        $knife['knife'] = $knifename;
                    }
                    unset($knife);
                }
            }

            fallbackStoreWrite($store);
            jsonResponse([
                'oldKnivesWithTeamId' => array_values($oldKnivesWithTeamId),
                'newKnifeName' => $knifename,
                'fallback' => true,
            ]);
            break;

        case 'change-gloves':
            $glovesid = (int)($data['glovesid'] ?? 0);
            $teamid = (int)($data['teamid'] ?? 0);
            $isunequip = !empty($data['isunequip']);
            $oldGlovesWithTeamId = [];

            if ($teamid === 2 || $teamid === 3) {
                $teamIndex = fallbackFindTeamIndex($user['gloves'], $teamid);
                if ($teamIndex >= 0) {
                    $oldGlovesWithTeamId[] = $user['gloves'][$teamIndex];
                }
                if (!$isunequip && $teamIndex >= 0) {
                    $user['gloves'][$teamIndex]['weapon_defindex'] = $glovesid;
                }
            } else {
                $oldGlovesWithTeamId = array_values(array_filter($user['gloves'], static function ($item) use ($glovesid) {
                    return (int)($item['weapon_defindex'] ?? 0) !== $glovesid;
                }));
                if (!$isunequip) {
                    foreach ($user['gloves'] as &$glove) {
                        $glove['weapon_defindex'] = $glovesid;
                    }
                    unset($glove);
                }
            }

            fallbackStoreWrite($store);
            jsonResponse([
                'oldGlovesWithTeamId' => array_values($oldGlovesWithTeamId),
                'newGlovesId' => $glovesid,
                'fallback' => true,
            ]);
            break;

        case 'revert-equipped-gloves':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $teamid = (int)($data['teamid'] ?? 0);
            $oppositeTeamId = $teamid === 2 ? 3 : 2;
            $oppositeIndex = fallbackFindTeamIndex($user['gloves'], $oppositeTeamId);
            $currentIndex = fallbackFindTeamIndex($user['gloves'], $teamid);
            $oppositeGlovesId = -1;

            if ($currentIndex >= 0 && $oppositeIndex >= 0) {
                $oppositeGlovesId = (int)($user['gloves'][$oppositeIndex]['weapon_defindex'] ?? 0);
                $user['gloves'][$currentIndex]['weapon_defindex'] = $oppositeGlovesId;
            } elseif ($currentIndex >= 0) {
                $user['gloves'][$currentIndex]['weapon_defindex'] = $weaponid;
                $oppositeGlovesId = $weaponid;
            }

            fallbackStoreWrite($store);
            jsonResponse([
                'teamid' => $teamid,
                'oppositeGlovesId' => $oppositeGlovesId,
                'fallback' => true,
            ]);
            break;

        case 'change-skin':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $paintid = (int)($data['paintid'] ?? 0);
            $teamid = (int)($data['teamid'] ?? 0);

            if ($teamid === 2 || $teamid === 3) {
                fallbackUpsertSkin($user, $steamid, $weaponid, $paintid, $teamid);
            } else {
                fallbackUpsertSkin($user, $steamid, $weaponid, $paintid, 2);
                fallbackUpsertSkin($user, $steamid, $weaponid, $paintid, 3);
            }

            fallbackStoreWrite($store);
            jsonResponse([
                'weaponid' => $weaponid,
                'paintid' => $paintid,
                'playerSkins' => array_values($user['skins']),
                'fallback' => true,
            ]);
            break;

        case 'change-agent':
            $model = (string)($data['model'] ?? '');
            $team = (string)($data['team'] ?? '');
            $modelForStore = in_array(strtolower(trim($model)), ['null', 'default', ''], true) ? null : $model;
            $currentAgent = $modelForStore === null ? 'null' : $modelForStore;
            if ($team === 'ct' || $team === 't') {
                $user['agents']['agent_' . $team] = $modelForStore;
            }

            fallbackStoreWrite($store);
            jsonResponse([
                'agents' => [$user['agents']],
                'currentAgent' => $currentAgent,
                'fallback' => true,
            ]);
            break;

        case 'change-music':
            $musicId = (int)($data['id'] ?? 0);
            $user['music']['music_id'] = $musicId;
            fallbackStoreWrite($store);
            jsonResponse([
                'currentMusic' => $musicId,
                'music' => [$user['music']],
                'fallback' => true,
            ]);
            break;

        case 'change-keychain':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $keychainid = trim((string)($data['keychainid'] ?? ''));
            $updated = false;
            foreach ($user['keychains'] as &$item) {
                if ((int)($item['weapon_defindex'] ?? 0) === $weaponid) {
                    $item['keychain_id'] = $keychainid;
                    $updated = true;
                    break;
                }
            }
            unset($item);
            if (!$updated) {
                $user['keychains'][] = ['weapon_defindex' => $weaponid, 'keychain_id' => $keychainid];
            }
            fallbackStoreWrite($store);
            jsonResponse([
                'weaponid' => $weaponid,
                'keychainid' => $keychainid,
                'keychains' => array_values($user['keychains']),
                'fallback' => true,
            ]);
            break;

        case 'change-sticker':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $slot = (int)($data['slot'] ?? 0);
            $stickerid = trim((string)($data['stickerid'] ?? ''));
            $updated = false;
            foreach ($user['stickers'] as &$item) {
                if ((int)($item['weapon_defindex'] ?? 0) === $weaponid && (int)($item['slot'] ?? 0) === $slot) {
                    $item['sticker_id'] = $stickerid;
                    $updated = true;
                    break;
                }
            }
            unset($item);
            if (!$updated) {
                $user['stickers'][] = ['weapon_defindex' => $weaponid, 'slot' => $slot, 'sticker_id' => $stickerid];
            }
            fallbackStoreWrite($store);
            jsonResponse([
                'weaponid' => $weaponid,
                'slot' => $slot,
                'stickerid' => $stickerid,
                'stickers' => array_values($user['stickers']),
                'fallback' => true,
            ]);
            break;

        case 'reset-sticker':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $slot = (int)($data['slot'] ?? 0);
            $user['stickers'] = array_values(array_filter($user['stickers'], static function ($item) use ($weaponid, $slot) {
                return !((int)($item['weapon_defindex'] ?? 0) === $weaponid && (int)($item['slot'] ?? 0) === $slot);
            }));
            fallbackStoreWrite($store);
            jsonResponse([
                'weaponid' => $weaponid,
                'slot' => $slot,
                'stickers' => array_values($user['stickers']),
                'fallback' => true,
            ]);
            break;

        case 'unequip-knife':
            $teamid = (int)($data['teamid'] ?? 0);
            $knifeid = (string)($data['knifeid'] ?? 'weapon_knife');
            $teamIndex = fallbackFindTeamIndex($user['knives'], $teamid);
            if ($teamIndex >= 0) {
                $user['knives'][$teamIndex]['knife'] = 'weapon_knife';
            }
            $knivesLeft = array_filter($user['knives'], static function ($item) {
                return (string)($item['knife'] ?? 'weapon_knife') !== 'weapon_knife';
            });
            fallbackStoreWrite($store);
            jsonResponse([
                'knifeid' => $knifeid,
                'teamid' => $teamid,
                'knivesLeft' => count($knivesLeft),
                'fallback' => true,
            ]);
            break;

        case 'unequip-gloves':
            $teamid = (int)($data['teamid'] ?? 0);
            $glovesid = (int)($data['glovesid'] ?? 0);
            $teamIndex = fallbackFindTeamIndex($user['gloves'], $teamid);
            if ($teamIndex >= 0) {
                $user['gloves'][$teamIndex]['weapon_defindex'] = 0;
            }
            fallbackStoreWrite($store);
            jsonResponse([
                'glovesid' => $glovesid,
                'teamid' => $teamid,
                'fallback' => true,
            ]);
            break;

        case 'reset-skin':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $teamid = (int)($data['teamid'] ?? 0);
            $user['skins'] = array_values(array_filter($user['skins'], static function ($item) use ($weaponid, $teamid) {
                if ((int)($item['weapon_defindex'] ?? 0) !== $weaponid) {
                    return true;
                }

                if ($teamid === 2 || $teamid === 3) {
                    return (int)($item['weapon_team'] ?? 0) !== $teamid;
                }

                return false;
            }));
            $weaponSkinsLeft = fallbackWeaponSkins($user, $weaponid);
            fallbackStoreWrite($store);
            jsonResponse([
                'weaponid' => $weaponid,
                'teamid' => $teamid,
                'weaponSkinsLeft' => count($weaponSkinsLeft),
                'fallback' => true,
            ]);
            break;

        case 'change-params':
            $weaponid = (int)($data['weaponid'] ?? 0);
            $paintid = (int)($data['paintid'] ?? 0);
            $teamid = (int)($data['teamid'] ?? 0);
            $float = (string)($data['float'] ?? '0.000001');
            $seed = (string)($data['seed'] ?? '1');

            $teams = ($teamid === 2 || $teamid === 3) ? [$teamid] : [2, 3];
            foreach ($teams as $targetTeam) {
                $updated = false;
                foreach ($user['skins'] as &$skin) {
                    $matchesWeapon = (int)($skin['weapon_defindex'] ?? 0) === $weaponid;
                    $matchesTeam = (int)($skin['weapon_team'] ?? 0) === $targetTeam;
                    if ($matchesWeapon && $matchesTeam) {
                        $skin['weapon_paint_id'] = $paintid;
                        $skin['weapon_wear'] = (float)$float;
                        $skin['weapon_seed'] = (int)$seed;
                        $updated = true;
                        break;
                    }
                }
                unset($skin);

                if (!$updated) {
                    $user['skins'][] = [
                        'steamid' => $steamid,
                        'weapon_defindex' => $weaponid,
                        'weapon_team' => $targetTeam,
                        'weapon_paint_id' => $paintid,
                        'weapon_wear' => (float)$float,
                        'weapon_seed' => (int)$seed,
                    ];
                }
            }

            fallbackStoreWrite($store);
            jsonResponse([
                'steamid' => $steamid,
                'weaponid' => $weaponid,
                'paintid' => $paintid,
                'teamid' => $teamid,
                'float' => (float)$float,
                'seed' => (int)$seed,
                'playerSkins' => array_values($user['skins']),
                'fallback' => true,
            ]);
            break;

        default:
            jsonResponse(['error' => 'Unknown action'], 404);
    }
}
