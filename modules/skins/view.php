<?php
/**
 * Main index view
 * PHP 8.1+
 * 
 * Author: untakebtw
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <?php
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = safeRequestAuthority('localhost');
    $requestPath = $_SERVER['REQUEST_URI'] ?? ('/' . $currentLang . '/skins');
    $canonicalUrl = $scheme . '://' . $host . strtok($requestPath, '?');
    ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <title><?= e($config['pageTitle'] ?? $config['name']) ?></title>
    <meta name="description" content="<?= e($config['metaDescription'] ?? '') ?>">
    <meta name="robots" content="index,follow,max-image-preview:large">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($config['name'] ?? 'Awesome') ?>">
    <meta property="og:title" content="<?= e($config['pageTitle'] ?? $config['name']) ?>">
    <meta property="og:description" content="<?= e($config['metaDescription'] ?? '') ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($scheme . '://' . $host) ?>/images/awesome/awesome_logo.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#000000">
    <link rel="manifest" href="/site.webmanifest">
    <?php foreach (($supportedLangs ?? []) as $alternateLang): ?>
        <link rel="alternate" hreflang="<?= e($alternateLang) ?>" href="<?= e($scheme . '://' . $host . '/' . $alternateLang . '/skins') ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($scheme . '://' . $host . '/' . ($config['lang'] ?? 'en') . '/skins') ?>">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260606c">
    <link rel="stylesheet" href="/css/styles/navbar.css?v=awesome-shell-20260617b">
    <link rel="stylesheet" href="/css/styles/footer.css?v=awesome-legal-20260617b">
    <link rel="stylesheet" href="/modules/skins/assets/css/skins.css?v=awesome-skins-sidebar-20260619c">
</head>
<body class="bg-color d-flex flex-column min-vh-100 skins-page">

    <?php require ROOT_DIR . '/views/partials/navbar.php'; ?>

    <div class="main-content flex-grow-1">
        <?php if (!$user): ?>
            <div class="flex-grow-1 d-flex align-items-center justify-content-center" style="min-height: 50vh;">
                <div class="text-center text-white">
                    <h5 class="mb-3"><?= e($lang['needLogin']) ?> <a class="text-warning" href="/api/auth/steam"><?= e($lang['viaSteam']) ?></a></h5>
                    <p class="text-secondary mb-0"><?= e($lang['authRequiredForSkins'] ?? 'Authorize first to manage skins, stickers and keychains.') ?></p>
                </div>
            </div>
        <?php else: ?>


    <div class="container-fluid text-light skins-page-shell">
        
        <!-- Mobile: Bottom Navigation (ChatGPT Style) -->
        <div class="skins-mobile-tools">
        <nav class="mobile-bottom-nav">
            <button id="mobileSideBtnKnives" class="mobile-nav-item" data-type="sideBtn" data-btn-type="knives">
                <img src="/public/icons/weapon_knife_karambit.svg" width="24">
                <span><?= e($lang['sideMenu']['knives']) ?></span>
            </button>
            <button id="mobileSideBtnGloves" class="mobile-nav-item" data-type="sideBtn" data-btn-type="gloves">
                <i class="fa-solid fa-hand"></i>
                <span><?= e($lang['sideMenu']['gloves']) ?></span>
            </button>
            <button id="mobileSideBtnRifles" class="mobile-nav-item" data-type="sideBtn" data-btn-type="rifles">
                <img src="/public/icons/weapon_ak47.svg" width="24">
                <span><?= e($lang['sideMenu']['rifles']) ?></span>
            </button>
            <button id="mobileSideBtnPistols" class="mobile-nav-item" data-type="sideBtn" data-btn-type="pistols">
                <img src="/public/icons/weapon_deagle.svg" width="24">
                <span><?= e($lang['sideMenu']['pistols']) ?></span>
            </button>
            <button id="mobileSideBtnSmgs" class="mobile-nav-item" data-type="sideBtn" data-btn-type="smgs">
                <img src="/public/icons/weapon_mac10.svg" width="24">
                <span><?= e($lang['sideMenu']['SMGs']) ?></span>
            </button>
            <button id="mobileSideBtnShotguns" class="mobile-nav-item" data-type="sideBtn" data-btn-type="shotguns">
                <img src="/public/icons/weapon_negev.svg" width="24">
                <span><?= e($lang['sideMenu']['heavy']) ?></span>
            </button>
        </nav>

            <div class="skins-mobile-shortcuts">
            <button id="mobileSideBtnCTAgents" class="btn btn-primary d-flex my-1 mx-1 align-items-center category-tab" data-type="sideBtn" data-btn-type="ctAgents">
                <i class="fa-solid fa-person-rifle"></i>
                <span><small><?= e($lang['sideMenu']['ctAgents']) ?></small></span>
            </button>
            <button id="mobileSideBtnTAgents" class="btn btn-primary d-flex my-1 mx-1 align-items-center category-tab" data-type="sideBtn" data-btn-type="tAgents">
                <i class="fa-solid fa-person-rifle"></i>
                <span><small><?= e($lang['sideMenu']['tAgents']) ?></small></span>
            </button>
            <button id="mobileSideBtnMusic" class="btn btn-primary d-flex my-1 mx-1 align-items-center category-tab" data-type="sideBtn" data-btn-type="music">
                <i class="fa-solid fa-music"></i>
                <span><small><?= e($lang['sideMenu']['musicKits'] ?? 'Music kits') ?></small></span>
            </button>
            </div>
        </div>
        </div>
        <!-- Desktop: Sidebar -->
    <div class="content-wrapper py-4 skins-page-wrapper">
        <div class="row skins-layout-row">
            <div class="col-auto p-0 pe-2 skins-sidebar-col skins-desktop-only">
                <div class="weapons-menu-container" id="weaponsMenu">
                    <button id="btnBackSidebar" onclick="goBackCategory()" class="btn-back-sidebar mb-3" style="display: none;">
                        <i class="fas fa-chevron-left"></i>
                        <span><?= e(($currentLang === 'ru') ? 'Назад' : 'Back') ?></span>
                    </button>
                    <div class="weapons-menu-title"><?= e(($currentLang === 'ru') ? 'Оружие' : 'Weapons') ?></div>
                    <button id="sideBtnKnives" class="sideBtn" data-type="sideBtn" data-btn-type="knives">
                        <img src="/public/icons/weapon_knife_karambit.svg" class="sideBtnImg">
                        <span><?= e($lang['sideMenu']['knives']) ?></span>
                    </button>
                    <button id="sideBtnGloves" class="sideBtn" data-type="sideBtn" data-btn-type="gloves">
                        <i class="fa-solid fa-mitten sideBtnI"></i>
                        <span><?= e($lang['sideMenu']['gloves']) ?></span>
                    </button>
                    <button id="sideBtnRifles" class="sideBtn" data-type="sideBtn" data-btn-type="rifles">
                        <img src="/public/icons/weapon_ak47.svg" class="sideBtnImg">
                        <span><?= e($lang['sideMenu']['rifles']) ?></span>
                    </button>
                    <button id="sideBtnPistols" class="sideBtn" data-type="sideBtn" data-btn-type="pistols">
                        <img src="/public/icons/weapon_deagle.svg" class="sideBtnImg">
                        <span><?= e($lang['sideMenu']['pistols']) ?></span>
                    </button>
                    <button id="sideBtnSmgs" class="sideBtn" data-type="sideBtn" data-btn-type="smgs">
                        <img src="/public/icons/weapon_mac10.svg" class="sideBtnImg">
                        <span><?= e($lang['sideMenu']['SMGs']) ?></span>
                    </button>
                    <button id="sideBtnShotguns" class="sideBtn" data-type="sideBtn" data-btn-type="shotguns">
                        <img src="/public/icons/weapon_negev.svg" class="sideBtnImg">
                        <span><?= e($lang['sideMenu']['heavy']) ?></span>
                    </button>
                    <div class="menu-divider"></div>
                    <div class="weapons-menu-title"><?= e(($currentLang === 'ru') ? 'Агенты' : 'Agents') ?></div>
                    <button id="sideBtnCTAgents" class="sideBtn" data-type="sideBtn" data-btn-type="ctAgents">
                        <i class="fa-solid fa-user-shield sideBtnI"></i>
                        <span><?= e($lang['sideMenu']['ctAgents']) ?></span>
                    </button>
                    <button id="sideBtnTAgents" class="sideBtn" data-type="sideBtn" data-btn-type="tAgents">
                        <i class="fa-solid fa-user-secret sideBtnI"></i>
                        <span><?= e($lang['sideMenu']['tAgents']) ?></span>
                    </button>
                    <div class="menu-divider"></div>
                    <button id="sideBtnMusic" class="sideBtn" data-type="sideBtn" data-btn-type="music">
                        <i class="fa-solid fa-music sideBtnI"></i>
                        <span><?= e($lang['sideMenu']['musicKits'] ?? 'Music kits') ?></span>
                    </button>
                </div>
            </div>
            <div class="col mb-5 skins-content-col">
                <div class="container-fluid px-4 skins-content-shell">
                    <div id="mobileBackContainer" class="w-100 mb-3 skins-mobile-only" style="display: none;">
                        <button onclick="goBackCategory()" class="btn-back-sidebar w-100">
                             <i class="fas fa-chevron-left"></i> <?= e(($currentLang === 'ru') ? 'Назад' : 'Back') ?>
                        </button>
                    </div>
                    <div class="skins-grid-full" id="skinsContainer"></div>
            </div>
        </div>
    </div>
        </div>
    </div>
    <?php endif; ?>
    </div>
    <?php require ROOT_DIR . '/views/partials/footer.php'; ?>

    <!-- Pattern/Float Modal 2026 -->
    <div class="modal fade" id="patternFloat" tabindex="-1" aria-labelledby="patternFloatLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="background: var(--bg-surface); backdrop-filter: blur(var(--glass-blur)) saturate(1.8); border: 0.5px solid var(--border-main); border-radius: var(--radius-lg); box-shadow: var(--shadow-premium);">
                    <div class="modal-header border-0 pb-0 px-4 pt-4 d-flex justify-content-between align-items-center">
                        <h5 class="modal-title m-0" id="patternFloatLabel" style="color: var(--text-primary); font-weight:700;"><?= e($lang['modal']['title']) ?></h5>
                        <button type="button" class="btn-close-custom" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body text-light px-4">
                        <div class="modal-loadout-layout">
                            <aside class="modal-attachment-sidebar">
                                <div class="modal-sidebar-copy">
                                    <div class="modal-attachments-eyebrow"><?= e(($currentLang === 'ru') ? 'Дополнения' : 'Add-ons') ?></div>
                                    <div class="modal-attachments-title" id="modalAttachmentSidebarTitle"><?= e(($currentLang === 'ru') ? 'Брелки и стикеры' : 'Keychains & stickers') ?></div>
                                    <p class="modal-sidebar-note" id="modalAttachmentSidebarHint"><?= e(($currentLang === 'ru') ? 'Выбери раздел для этого скина' : 'Pick a category for this skin') ?></p>
                                </div>
                                <div class="modal-sidebar-actions">
                                    <button type="button" id="modalAttachmentBtnKeychains" class="modal-sidebar-category active" data-attachment-category="keychains" onclick="switchAttachmentCategory('keychains')">
                                        <?= e(($currentLang === 'ru') ? 'Брелки' : 'Keychains') ?>
                                    </button>
                                    <button type="button" id="modalAttachmentBtnStickers" class="modal-sidebar-category" data-attachment-category="stickers" onclick="switchAttachmentCategory('stickers')">
                                        <?= e(($currentLang === 'ru') ? 'Стикеры' : 'Stickers') ?>
                                    </button>
                                </div>
                                <div id="modalAccessoryUnsupported" class="modal-empty-state" style="display:none;">
                                    <?= e(($currentLang === 'ru') ? 'Брелки и стикеры доступны только для обычного оружия.' : 'Keychains and stickers are available only for regular weapons.') ?>
                                </div>
                                <div id="modalAttachmentWorkspace" class="modal-sidebar-workspace"></div>
                            </aside>

                            <section class="modal-main-panel">
                                <div class="modal-skin-preview text-center">
                                    <img id="modalImg" class="mx-auto contrast-reset" src="" style="width: 52%; filter: drop-shadow(0 10px 30px rgba(0,0,0,0.3));">
                                </div>
                                <div class="text-center mb-4">
                                    <h4 style="font-weight: 700; margin: 0; color: var(--text-primary);"><span id="modalWeapon"></span></h4>
                                    <p style="color: var(--accent-primary); font-weight: 600; font-size: 1rem; margin: 0;"><span id="modalPaint"></span></p>
                                </div>

                                <div class="modal-team-switch" id="modalTeamSwitch">
                                    <button type="button" class="modal-team-btn active" data-modal-team="0" onclick="setModalTeam(0)"><?= e(($currentLang === 'ru') ? 'Все' : 'All') ?></button>
                                    <button type="button" class="modal-team-btn" data-modal-team="2" onclick="setModalTeam(2)">T</button>
                                    <button type="button" class="modal-team-btn" data-modal-team="3" onclick="setModalTeam(3)">CT</button>
                                </div>

                                <div class="modal-finish-card">
                                    <div class="form-outline mb-4">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <label class="form-label m-0" style="font-weight:600; color: var(--text-secondary);"><?= e($lang['modal']['float']) ?></label>
                                            <span id="floatText" class="badge" style="background: var(--accent-primary); font-weight:600; border-radius: 8px;"><?= e($lang['modal']['patternButtons'][0]['longName']) ?></span>
                                        </div>
                                        <input type="range" id="floatSlider" class="slider mb-3" min="0" max="1" step="0.000001" value="0.000001">
                                        <input type="number" id="float" class="form-control" style="background: rgba(120, 120, 128, 0.12); color: var(--text-primary); border-radius: var(--radius-sm); padding: 12px;" min="0" max="1" step="0.000001" value="0.000001">
                                    </div>

                                    <div class="btn-group w-100 mb-4 modal-float-presets" style="gap: 8px;">
                                        <button onclick="setFloat(0.0001)" class="btn btn-outline-light flex-fill" style="border-radius: 10px; font-weight: 600; font-size: 0.8rem; border-color: rgba(255,255,255,0.1);"><?= e($lang['modal']['patternButtons'][0]['shortName']) ?></button>
                                        <button onclick="setFloat(0.07)" class="btn btn-outline-light flex-fill" style="border-radius: 10px; font-weight: 600; font-size: 0.8rem; border-color: rgba(255,255,255,0.1);"><?= e($lang['modal']['patternButtons'][1]['shortName']) ?></button>
                                        <button onclick="setFloat(0.15)" class="btn btn-outline-light flex-fill" style="border-radius: 10px; font-weight: 600; font-size: 0.8rem; border-color: rgba(255,255,255,0.1);"><?= e($lang['modal']['patternButtons'][2]['shortName']) ?></button>
                                        <button onclick="setFloat(0.38)" class="btn btn-outline-light flex-fill" style="border-radius: 10px; font-weight: 600; font-size: 0.8rem; border-color: rgba(255,255,255,0.1);"><?= e($lang['modal']['patternButtons'][3]['shortName']) ?></button>
                                        <button onclick="setFloat(0.45)" class="btn btn-outline-light flex-fill" style="border-radius: 10px; font-weight: 600; font-size: 0.8rem; border-color: rgba(255,255,255,0.1);"><?= e($lang['modal']['patternButtons'][4]['shortName']) ?></button>
                                    </div>

                                    <div class="form-outline mb-0">
                                        <label class="form-label mb-2" style="font-weight:600; color: var(--text-secondary);" for="pattern"><?= e($lang['modal']['pattern']) ?></label>
                                        <input type="number" id="pattern" class="form-control" style="background: rgba(120, 120, 128, 0.12); color: var(--text-primary); border-radius: var(--radius-sm); padding: 12px;" placeholder="0" value="0">
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4">
                        <button type="button" class="btn btn-primary w-100 py-3" style="font-size: 1.1rem;" onclick="changeParams()" id="modalButton"><?= e($lang['change']) ?></button>
                    </div>
            </div>
        </div>
    </div>

<script defer src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<?php if ($user): ?>
<script defer src="/modules/skins/assets/js/index.js?v=skins-encoding-20260620b"></script>
<script defer src="/modules/skins/assets/js/loadoutModuleRegistry.js?v=skins-team-colors-20260615b"></script>

<script>
    window.lang = "<?= e($currentLang ?? ($config['lang'] ?? 'en')) ?>";
    window.langObject = <?= jsonForHtml($lang, JSON_UNESCAPED_UNICODE) ?>;
    window.selectedSkins = <?= jsonForHtml($skins ?? [], JSON_UNESCAPED_UNICODE) ?>;
    window.selectedAgents = <?= jsonForHtml($agents ?? ['agent_ct' => null, 'agent_t' => null, 'steamid' => null], JSON_UNESCAPED_UNICODE) ?>;
    window.selectedMusicKit = <?= jsonForHtml($music ?? ['music_id' => null, 'steamid' => null], JSON_UNESCAPED_UNICODE) ?>;
    window.selectedKeychains = <?= jsonForHtml($keychains ?? [], JSON_UNESCAPED_UNICODE) ?>;
    window.selectedStickers = <?= jsonForHtml($stickers ?? [], JSON_UNESCAPED_UNICODE) ?>;
    window.user = <?= jsonForHtml($user) ?>;
</script>

<script defer src="/modules/skins/assets/js/templates.js?v=skins-performance-20260619a"></script>
<script defer src="/modules/skins/assets/js/sideBtns.js?v=skins-encoding-20260620a"></script>

<script>
function updateFloatText(value) {
    let text;
    if (value >= 0 && value < 0.07) {
        text = langObject.modal.patternButtons[0].longName;
    } else if (value >= 0.07 && value < 0.15) {
        text = langObject.modal.patternButtons[1].longName;
    } else if (value >= 0.15 && value < 0.38) {
        text = langObject.modal.patternButtons[2].longName;
    } else if (value >= 0.38 && value < 0.45) {
        text = langObject.modal.patternButtons[3].longName;
    } else if (value >= 0.45 && value <= 1) {
        text = langObject.modal.patternButtons[4].longName;
    }
    document.getElementById('floatText').textContent = text;
}
</script>

<script>
    document.getElementById('floatSlider').oninput = function() {
        document.getElementById('float').value = this.value;
        updateFloatText(parseFloat(this.value));
    }

    document.getElementById('float').oninput = function() {
        document.getElementById('floatSlider').value = this.value;
        updateFloatText(parseFloat(this.value));
    }
</script>

<script>
    function setFloat(value) {
        value = Math.round(value * 10000) / 10000;
        document.getElementById('floatSlider').value = value;
        document.getElementById('float').value = value;
        updateFloatText(value);
    }
</script>
<?php endif; ?>

</body>
</html>
