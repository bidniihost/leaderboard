// Initialize global objects to prevent errors before fetch completes
window.skinsObject = []
window.glovesObject = []
window.defaultsObject = []
window.agentsObject = []
window.musicObject = []
window.keychainsObject = []
window.stickersObject = []
window.selectedKeychains = window.selectedKeychains || []
window.selectedStickers = window.selectedStickers || []
window.selectedAccessoryWeapon = window.selectedAccessoryWeapon || null
window.selectedStickerSlot = window.selectedStickerSlot || 0
window.stickersObjectLoaded = window.stickersObjectLoaded || false
window.user = window.user || {}

const stripMojibakeStar = (value = "") => String(value || "")
    .replace(/^(?:(?:★)+|(?:\?+\s*))+\s*/u, "")
    .trim()

const repairSkinText = (value = "") => {
    const repaired = (typeof window.repairMojibakeText === "function")
        ? window.repairMojibakeText(value)
        : value
    return stripMojibakeStar(repaired)
        .replace(/^(?:\u0432\u0098\u2026)+\s*/u, "")
        .trim()
}

const activeTeamClasses = ["active-team-all", "active-team-t", "active-team-ct"]

const clearActiveTeamClasses = (element) => {
    if (!element || !element.classList) return
    element.classList.remove("active-card", ...activeTeamClasses)
}

const getActiveTeamClassFromMatches = (matches = [], weaponSelections = [], currentPaintId = null) => {
    let hasAll = false
    let hasT = false
    let hasCT = false

    matches.forEach(item => {
        const team = Number(item?.weapon_team || item?.teamid || 0)
        if (team === 2) hasT = true
        else if (team === 3) hasCT = true
        else hasAll = true
    })

    const normalizedPaintId = currentPaintId === null ? null : Number(currentPaintId)
    const hasOtherTeamOverride = Array.isArray(weaponSelections) && weaponSelections.some(item => {
        const team = Number(item?.weapon_team || item?.teamid || 0)
        if (team !== 2 && team !== 3) return false

        if (normalizedPaintId === null) return true

        const paintId = Number(item?.weapon_paint_id || item?.paint_index || item?.paint || 0)
        return paintId !== normalizedPaintId
    })

    if (hasT && hasCT) return "active-team-all"
    if (hasT) return "active-team-t"
    if (hasCT) return "active-team-ct"
    if (hasAll) return hasOtherTeamOverride ? "" : "active-team-all"
    return ""
}

const getWeaponLabelFromPaintName = (paintName = "") => {
    const [weaponPart] = String(paintName).split("|")
    return stripMojibakeStar(weaponPart || "")
}

const getPatternLabelFromPaintName = (paintName = "") => {
    const parts = String(paintName).split("|")
    if (parts.length < 2) {
        return stripMojibakeStar(String(paintName || "Default")) || "Default"
    }
    return stripMojibakeStar(parts.slice(1).join("|")) || "Default"
}

const getWeaponTypeByName = (weaponName) => {
    const match = (window.defaultsObject || []).find(defaultWeapon => defaultWeapon.weapon_name === weaponName)
    return match ? match.weapon_type : "csgo_inventory_weapon_category_rifles"
}

const getWeaponNameByDefindex = (weaponDefindex) => {
    const targetId = Number(weaponDefindex || 0)
    return Object.keys(weaponIds).find(key => Number(weaponIds[key]) === targetId) || ""
}

const getSkinSelectionsForWeapon = (weaponDefindex, skins = window.selectedSkins || []) => {
    const normalizedWeaponDefindex = Number(weaponDefindex || 0)
    return (Array.isArray(skins) ? skins : []).filter(item =>
        Number(item?.weapon_defindex || item?.model_idx || 0) === normalizedWeaponDefindex
    )
}

const getPreferredSkinSelectionForWeapon = (weaponDefindex, skins = window.selectedSkins || []) => {
    const selections = getSkinSelectionsForWeapon(weaponDefindex, skins)
    return (
        selections.find(item => Number(item?.weapon_team || item?.teamid || 0) === 3) ||
        selections.find(item => Number(item?.weapon_team || item?.teamid || 0) === 2) ||
        selections.find(item => Number(item?.weapon_team || item?.teamid || 0) === 0) ||
        selections[0] ||
        null
    )
}

window.getSkinSelectionsForWeapon = getSkinSelectionsForWeapon
window.getPreferredSkinSelectionForWeapon = getPreferredSkinSelectionForWeapon

const sanitizeExclusiveLoadoutSkins = (skins = [], changedWeaponName = "", changedTeamId = 0, changedPaintId = 0) => {
    const weaponType = getWeaponTypeByName(changedWeaponName)
    const exclusiveTypes = new Set(["sfui_invpanel_filter_melee", "sfui_invpanel_filter_gloves"])
    if (!exclusiveTypes.has(weaponType)) {
        return Array.isArray(skins) ? skins : []
    }

    const normalizedTeamId = Number(changedTeamId || 0)
    const normalizedPaintId = Number(changedPaintId || 0)
    const changedWeaponDefindex = Number(weaponIds[changedWeaponName] || 0)
    const source = Array.isArray(skins) ? skins : []
    const keep = []
    const replacement = []

    source.forEach((skin) => {
        const skinWeaponName = getWeaponNameByDefindex(skin?.weapon_defindex || skin?.model_idx || 0)
        const skinWeaponType = getWeaponTypeByName(skinWeaponName)
        const skinTeamId = Number(skin?.weapon_team || 0)
        const skinPaintId = Number(skin?.weapon_paint_id || skin?.paint_index || skin?.paint || 0)
        const isSameExclusiveType = skinWeaponType === weaponType
        const sameTeamBucket = normalizedTeamId === 0 || skinTeamId === 0 || skinTeamId === normalizedTeamId
        const isCurrentSelection = Number(skin?.weapon_defindex || skin?.model_idx || 0) === changedWeaponDefindex && skinPaintId === normalizedPaintId

        if (isCurrentSelection) {
            replacement.push(skin)
            return
        }

        if (isSameExclusiveType && sameTeamBucket) {
            return
        }

        keep.push(skin)
    })

    return keep.concat(replacement)
}

const collapseExclusiveLoadoutSkins = (skins = []) => {
    const source = Array.isArray(skins) ? skins : []
    const exclusiveTypes = new Set(["sfui_invpanel_filter_melee", "sfui_invpanel_filter_gloves"])
    const keep = []
    const latestByBucket = new Map()

    source.forEach((skin) => {
        const skinWeaponName = getWeaponNameByDefindex(skin?.weapon_defindex || skin?.model_idx || 0)
        const skinWeaponType = getWeaponTypeByName(skinWeaponName)
        if (!exclusiveTypes.has(skinWeaponType)) {
            keep.push(skin)
            return
        }

        const teamId = Number(skin?.weapon_team || 0)
        const bucket = `${skinWeaponType}:${teamId}`
        latestByBucket.set(bucket, skin)
    })

    return keep.concat([...latestByBucket.values()])
}

const normalizeSkinRecord = (skin) => {
    if (!skin || (!skin.weapon_name && !skin.weapon?.id)) {
        return null
    }

    const weaponId = skin.weapon?.id || skin.weapon_name
    const weaponDisplayName = repairSkinText(skin.weapon?.name || getWeaponLabelFromPaintName(skin.paint_name) || weaponId)
    const patternName = repairSkinText(skin.pattern?.name || getPatternLabelFromPaintName(skin.paint_name))
    const categoryId = skin.category?.id || getWeaponTypeByName(weaponId)
    const rarityColor = skin.rarity?.color ? String(skin.rarity.color).toLowerCase() : null

    return {
        ...skin,
        weapon: { id: weaponId, name: weaponDisplayName },
        pattern: { name: patternName },
        category: { id: categoryId },
        rarity: { color: rarityColor },
        paint_index: Number(skin.paint_index ?? skin.paint ?? 0)
    }
}

const normalizeGloveRecord = (skin) => {
    if (!skin || Number(skin.weapon_defindex || 0) <= 0) {
        return null
    }

    const weaponId = getWeaponNameByDefindex(skin.weapon_defindex)
    if (!weaponId) {
        return null
    }

    const weaponDisplayName = repairSkinText(getWeaponLabelFromPaintName(skin.paint_name)) || weaponId
    const patternName = repairSkinText(getPatternLabelFromPaintName(skin.paint_name)) || "Default"

    return {
        ...skin,
        weapon_name: weaponId,
        weapon: { id: weaponId, name: weaponDisplayName },
        pattern: { name: patternName },
        category: { id: "sfui_invpanel_filter_gloves" },
        rarity: { color: skin.rarity?.color ? String(skin.rarity.color).toLowerCase() : null },
        paint_index: Number(skin.paint_index ?? skin.paint ?? 0)
    }
}

const hasOnlyDefaultAgents = (agents = []) => {
    if (!Array.isArray(agents) || agents.length === 0) return true
    return agents.every(agent => {
        const model = String(agent?.model || "").trim().toLowerCase()
        return model === "" || model === "null"
    })
}

const getCurrentUserId = () => {
    if (!window.user) return null
    return window.user.id || window.user.steamid || null
}

const initData = async () => {
    let lang = window.lang || 'en';
    const cacheVersion = 'v13-skins-encoding-fix';
    const assetVersion = '20260620-skins-encoding-fix';
    const cacheMemory = new Map()
    const localStorageSizeLimit = 180000
    const localStorageDenyList = ["-stickers-", "-skins-"]

    const clearStaleJsonCache = () => {
        try {
            const staleKeys = []
            for (let i = 0; i < localStorage.length; i++) {
                const key = localStorage.key(i)
                if (!key || !/^(v\d+|v\d+-)/.test(key)) continue
                if (key.startsWith(cacheVersion)) continue
                staleKeys.push(key)
            }
            staleKeys.forEach(key => localStorage.removeItem(key))
        } catch (e) {
            console.warn("Cache cleanup failed:", e)
        }
    }

    clearStaleJsonCache()

    const withAssetVersion = (url) => {
        const separator = url.includes('?') ? '&' : '?'
        return `${url}${separator}v=${assetVersion}`
    }

    const fetchJson = async (url) => {
        try {
            const res = await fetch(withAssetVersion(url), { cache: 'reload' });
            return res.ok ? await res.json() : null;
        } catch (e) { return null; }
    };

    const fetchJsonWithCache = async (cacheKey, url, fallbackUrl = null, ttlMs = 1000 * 60 * 60 * 6) => {
        if (cacheMemory.has(cacheKey)) {
            return cacheMemory.get(cacheKey)
        }

        try {
            const fromStorage = localStorage.getItem(cacheKey)
            if (fromStorage) {
                const parsed = JSON.parse(fromStorage)
                if (parsed && parsed.expiresAt > Date.now() && Array.isArray(parsed.data)) {
                    cacheMemory.set(cacheKey, parsed.data)
                    return parsed.data
                }
            }
        } catch (e) {
            console.warn("Cache read failed:", cacheKey, e)
        }

        const primary = await fetchJson(url)
        let data = primary
        if ((!data || (Array.isArray(data) && data.length === 0)) && fallbackUrl) {
            data = await fetchJson(fallbackUrl)
        }

        if (Array.isArray(data)) {
            cacheMemory.set(cacheKey, data)
            try {
                const payload = JSON.stringify({
                    expiresAt: Date.now() + ttlMs,
                    data: data
                })
                const shouldPersist = payload.length <= localStorageSizeLimit && !localStorageDenyList.some(flag => cacheKey.includes(flag))
                if (shouldPersist) {
                    localStorage.setItem(cacheKey, payload)
                }
            } catch (e) {
                console.warn("Cache write failed:", cacheKey, e)
            }
        }

        return data
    }

    window.ensureStickerData = async () => {
        if (window.stickersObjectLoaded && Array.isArray(window.stickersObject) && window.stickersObject.length > 0) {
            return window.stickersObject
        }

        const stickers = await fetchJsonWithCache(
            `${cacheVersion}-stickers-${lang}`,
            `/js/json/skins/stickers_${lang}.json`,
            `/js/json/skins/stickers_en.json`
        )

        window.stickersObject = stickers || []
        window.stickersObjectLoaded = Array.isArray(window.stickersObject) && window.stickersObject.length > 0
        return window.stickersObject
    }

    // Initial critical data only
    const [defaults, skins, gloves, agents, music, keychains] = await Promise.all([
        fetchJsonWithCache(`${cacheVersion}-defaults-${lang}`, `/js/json/defaults/${lang}-defaults.json`, `/js/json/defaults/en-defaults.json`),
        fetchJsonWithCache(`${cacheVersion}-skins-${lang}`, `/js/json/skins/skins_${lang}.json`, `/js/json/skins/skins_en.json`),
        fetchJsonWithCache(`${cacheVersion}-gloves-${lang}`, `/js/json/skins/gloves_${lang}.json`, `/js/json/skins/gloves_en.json`),
        fetchJsonWithCache(`${cacheVersion}-agents-${lang}`, `/js/json/skins/agents_${lang}.json`, `/js/json/skins/agents_en.json`),
        fetchJsonWithCache(`${cacheVersion}-music-${lang}`, `/js/json/skins/music_${lang}.json`, `/js/json/skins/music_en.json`),
        fetchJsonWithCache(`${cacheVersion}-keychains-${lang}`, `/js/json/skins/keychains_${lang}.json`, `/js/json/skins/keychains_en.json`)
    ]);

    const resolvedAgents = hasOnlyDefaultAgents(agents)
        ? await fetchJsonWithCache(`${cacheVersion}-agents-en`, `/js/json/skins/agents_en.json`)
        : agents

    window.defaultsObject = defaults || [];
    window.skinsObject = (skins || []).map(normalizeSkinRecord).filter(Boolean);
    window.glovesObject = gloves || [];
    window.agentsObject = resolvedAgents || [];
    window.musicObject = music || [];
    window.keychainsObject = keychains || [];
    window.stickersObject = [];
    window.stickersObjectLoaded = false;

    // Create high-performance index for skins by weapon ID
    window.skinsByWeapon = {};
    window.skinsObject.forEach(skin => {
        if (!skin.weapon || !skin.weapon.id) return
        const wId = skin.weapon.id;
        if (!window.skinsByWeapon[wId]) window.skinsByWeapon[wId] = [];
        window.skinsByWeapon[wId].push(skin);
    });

    window.glovesByWeapon = {};
    window.normalizedGlovesObject = (window.glovesObject || []).map(normalizeGloveRecord).filter(Boolean)
    window.normalizedGlovesObject.forEach(gloveSkin => {
        const wId = gloveSkin.weapon?.id
        if (!wId) return
        if (!window.glovesByWeapon[wId]) window.glovesByWeapon[wId] = []
        window.glovesByWeapon[wId].push(gloveSkin)
    })

    // Weapons available for both teams (T and CT)
    const bothTeamsWeapons = [
        'weapon_deagle', 'weapon_elite', 'weapon_p250', 'weapon_cz75a', 'weapon_revolver',
        'weapon_bizon', 'weapon_p90', 'weapon_ump45', 'weapon_mp5sd', 'weapon_mp7',
        'weapon_nova', 'weapon_xm1014', 'weapon_m249', 'weapon_negev',
        'weapon_awp', 'weapon_ssg08',
        'weapon_mag7', 'weapon_sawedoff', 'weapon_taser'
    ]
    window.defaultsObject.forEach(w => {
        if (bothTeamsWeapons.includes(w.weapon_name)) {
            w.both_teams = true
        }
        // Move Zeus to Pistols
        if (w.weapon_name === 'weapon_taser') {
            w.weapon_type = 'csgo_inventory_weapon_category_pistols'
        }
    })

    const steamid = getCurrentUserId()
    if (steamid) {
        socket.emit("get-loadout-accessories", { steamid })
    }
};

const renderInitialSkinsCategory = () => {
    const currentActive = document.querySelector(".sideBtn.active-side, .mobile-nav-item.active-side")
    if (currentActive?.id && typeof window[currentActive.id] === "function") {
        window[currentActive.id]()
        return
    }

    const hasSkinCards = document.querySelector("#skinsContainer .weapon-card, #skinsContainer .default-box")
    if (hasSkinCards) {
        document.querySelectorAll('[data-type="sideBtn"]').forEach((button) => {
            button.classList.toggle("active-side", button.dataset.btnType === "rifles")
        })
        return
    }

    showRifles()
}

initData().then(() => {
    renderInitialSkinsCategory()
}).catch((error) => {
    console.error("Skins data init failed", error)
    renderInitialSkinsCategory()
});

const sideBtnHandler = (activeBtn) => {
    const typeById = {
        sideBtnKnives: "knives", sideBtnGloves: "gloves", sideBtnRifles: "rifles",
        sideBtnPistols: "pistols", sideBtnSmgs: "smgs", sideBtnShotguns: "shotguns",
        sideBtnUtility: "utility", sideBtnCTAgents: "ctAgents", sideBtnTAgents: "tAgents",
        sideBtnMusic: "music", sideBtnKeychains: "keychains", sideBtnStickers: "stickers"
    }
    const activeType = typeById[activeBtn] || activeBtn
    document.querySelectorAll('[data-type="sideBtn"]').forEach(button => {
        button.classList.toggle("active-side", button.dataset.btnType === activeType)
    })

    // Hide Back buttons when switching main categories
    const backBtn = document.getElementById("btnBackSidebar");
    const backBtnMobile = document.getElementById("mobileBackContainer");
    if (backBtn) backBtn.style.display = "none";
    if (backBtnMobile) backBtnMobile.style.display = "none";

    window.scrollTo(0, 0)
}

window.goBackCategory = () => {
    const activeSide = document.querySelector(".sideBtn.active-side, .mobile-nav-item.active-side");
    if (activeSide) {
        const btnType = activeSide.dataset.btnType;
        switch (btnType) {
            case "knives": showKnives(); break;
            case "gloves": showGloves(); break;
            case "rifles": showRifles(); break;
            case "pistols": showPistols(); break;
            case "smgs": showSmgs(); break;
            case "shotguns": showShotguns(); break;
            case "utility": showUtility(); break;
            case "keychains": showKeychainsCategory(); break;
            case "stickers": showStickersCategory(); break;
            default: activeSide.click();
        }
    } else {
        window.location.href = '/';
    }
};

const showDefaults = (type) => {
    document.getElementById("skinsContainer").innerHTML = ""

    if (type == "sfui_invpanel_filter_melee") {
        defaultsObject.forEach(knife => {
            if (knife.weapon_type == "sfui_invpanel_filter_melee") {
                const skinWeapon = getPreferredSkinSelectionForWeapon(weaponIds[knife.weapon_name], selectedSkins)

                if (skinWeapon) {
                    changeKnifeSkinTemplate(knife, langObject)
                    changeSkinCard(knife, skinWeapon)
                } else {
                    knivesTemplate(knife, langObject)
                }

            }
        })
    } else if (type == "sfui_invpanel_filter_gloves") {
        defaultsObject.forEach(glove => {
            if (glove.weapon_type == "sfui_invpanel_filter_gloves") {
                const skinWeapon = getPreferredSkinSelectionForWeapon(weaponIds[glove.weapon_name], selectedSkins)

                if (skinWeapon) {
                    changeGlovesSkinTemplate(glove, langObject)
                    changeSkinCard(glove, skinWeapon)
                } else {
                    glovesTemplate(glove, langObject)
                }
            }
        })
    } else {
        defaultsObject.forEach(weapon => {
            if (weapon.weapon_type == type) {
                const skinWeapon = getPreferredSkinSelectionForWeapon(weaponIds[weapon.weapon_name], selectedSkins)

                if (skinWeapon) {
                    changeSkinTemplate(weapon, langObject)
                    changeSkinCard(weapon, skinWeapon)
                } else {
                    defaultsTemplate(weapon, langObject, lang)
                }
            }
        })
    }

    if (typeof window.refreshAllWeaponCardAccessories === "function") {
        setTimeout(() => window.refreshAllWeaponCardAccessories(), 0)
    }
}

const showKnives = () => {
    sideBtnHandler("sideBtnKnives")
    showDefaults("sfui_invpanel_filter_melee")
    getTeamKnives()
}

const showGloves = () => {
    sideBtnHandler("sideBtnGloves")
    showDefaults("sfui_invpanel_filter_gloves")
    getTeamGloves()
}

const showRifles = () => {
    sideBtnHandler("sideBtnRifles")
    showDefaults("csgo_inventory_weapon_category_rifles")
}

const showPistols = () => {
    sideBtnHandler("sideBtnPistols")
    showDefaults("csgo_inventory_weapon_category_pistols")
}

const showSmgs = () => {
    sideBtnHandler("sideBtnSmgs")
    showDefaults("csgo_inventory_weapon_category_smgs")
}

const showShotguns = () => {
    sideBtnHandler("sideBtnShotguns")
    showDefaults("csgo_inventory_weapon_category_heavy")
}

const showUtility = () => {
    sideBtnHandler("sideBtnUtility")
    showDefaults("csgo_inventory_weapon_category_utility")
}

const showCTAgents = () => {
    sideBtnHandler("sideBtnCTAgents")
    showAgents("ct")
}

const showTAgents = () => {
    sideBtnHandler("sideBtnTAgents")
    showAgents("t")
}

window.showKnives = showKnives
window.showGloves = showGloves
window.showRifles = showRifles
window.showPistols = showPistols
window.showSmgs = showSmgs
window.showShotguns = showShotguns
window.showUtility = showUtility
window.showCTAgents = showCTAgents
window.showTAgents = showTAgents

const showMusic = () => {
    sideBtnHandler("sideBtnMusic")
    showMusicKits()
}

const showKeychainsCategory = () => {
    sideBtnHandler("sideBtnKeychains")
    if (window.loadoutModuleRegistry && window.loadoutModuleRegistry.open("keychains")) {
        return
    }
    displayAccessoryCategoryInModal("keychains")
}

const showStickersCategory = () => {
    sideBtnHandler("sideBtnStickers")
    if (window.loadoutModuleRegistry && window.loadoutModuleRegistry.open("stickers")) {
        return
    }
    displayAccessoryCategoryInModal("stickers")
}

// Add a new function to handle opening the accessory modal with the sidebar layout
const displayAccessoryCategoryInModal = (type) => {
    // This function is a placeholder. In a real application, it would:
    // 1. Ensure a modal element (e.g., <div id="accessoryModal" class="modal fade">) exists in the HTML.
    // Set the overall modal width in CSS on #accessoryModal (or its .modal-dialog).
    // 2. Populate the modal's content with the structure defined by .modal-loadout-layout.
    // Set layout sizing and display rules in CSS for .modal-loadout-layout.
    // 3. Include an <aside class="modal-attachment-sidebar"> for navigation.
    // Set sidebar sizing in CSS for .modal-attachment-sidebar (for example, flex-basis or width).
    // 4. Render the actual keychains or stickers into the main content area of this modal (.modal-main-panel).
    //    Это потребует вызова модифицированной версии showKeychains() или showStickers(),
    // Render their content into the modal's #accessoryContentGrid element
    //    вместо основного 'skinsContainer'. Класс .skins-grid-full должен быть адаптивным к более широкой .modal-main-panel.
    // 5. Open the modal (e.g., using `new bootstrap.Modal(document.getElementById('accessoryModal')).show();`).

    console.warn(`[sideBtns.js] loadoutModuleRegistry did not handle '${type}'. Falling back to generic modal display (implementation needed).`);

    // Example of how the modal structure might be injected or updated:
    // Assume 'accessoryModalContent' is the ID of a div within your modal's body.
    const modalContentElement = document.getElementById('accessoryModalContent');
    if (modalContentElement) {
        const accessoryLangIsRu = String(window.lang || "en").toLowerCase().startsWith("ru")
        const accessoryLabel = type === 'keychains'
            ? (accessoryLangIsRu ? "Брелки" : (langObject.sideMenu?.keychains || 'Keychains'))
            : (accessoryLangIsRu ? "Стикеры" : (langObject.sideMenu?.stickers || 'Stickers'))
        const accessoryNote = type === 'keychains'
            ? (accessoryLangIsRu ? "Выбери брелок" : (langObject.selectKeychainNote || 'Select a keychain'))
            : (accessoryLangIsRu ? "Выбери стикер" : (langObject.selectStickerNote || 'Select a sticker'))
        const accessorySearchPlaceholder = accessoryLangIsRu
            ? "Поиск аксессуара..."
            : (langObject.home?.searchPlaceholder || 'Search...')
        const accessoryLoadingLabel = accessoryLangIsRu ? "Загрузка..." : `Loading ${type}...`
        const accessoryCategoryLabel = accessoryLangIsRu ? "Все" : `All ${type}`

        modalContentElement.innerHTML = `
            <div class="modal-loadout-layout accessory-v2-layout">
                 <aside class="modal-attachment-sidebar">
                    <div class="modal-sidebar-copy">
                        <h4 class="modal-attachments-title mb-2">${accessoryLabel}</h4>
                        <small class="modal-sidebar-note opacity-50 d-block mb-3">${accessoryNote}</small>
                    </div>
                    <div class="modal-sidebar-actions">
                        <button class="modal-sidebar-category active">${accessoryCategoryLabel}</button>
                    </div>
                </aside>
                <div class="modal-main-panel wide-panel">
                    <div class="skins-toolbar grid-span-all mb-4">
                        <div class="skins-toolbar-copy">
                            <h3 class="skins-toolbar-title mb-1">${accessoryLabel}</h3>
                            <small class="skins-toolbar-subtitle" id="accessoryCountLabel">Loading...</small>
                        </div>
                        <div class="skins-toolbar-search">
                            <input type="search" id="accessorySearchInput" class="form-control" placeholder="${accessorySearchPlaceholder}" value="">
                        </div>
                    </div>
                    
                    <!-- Content for keychains/stickers will be rendered here -->
                    <div id="accessoryContentGrid" class="modal-attachment-grid">
                        <div class="p-5 text-center w-100 opacity-50">${accessoryLoadingLabel}</div>
                    </div>
                </div>
            </div>
        `;
        // You would then call your actual rendering functions, targeting '#accessoryContentGrid'.
        // For now, we'll call the original functions, but they would need to be updated
        // to render into the specific modal content area.
        if (type === 'keychains') { // Эти функции (showKeychains, showStickers) должны быть обновлены
            showKeychains();        // Render keychains in #accessoryContentGrid.
        } else if (type === 'stickers') { // вместо основного 'skinsContainer'.
            showStickers();
        }
    } else {
        console.error(`[sideBtns.js] Could not find 'accessoryModalContent' element. Ensure your modal HTML is set up correctly.`);
        // Fallback to original behavior if modal content element is not found
        if (type === 'keychains') showKeychains();
        else if (type === 'stickers') showStickers();
    }
    // Example: Show the modal (assuming 'accessoryModal' is the ID of your modal)
    // const accessoryModal = new bootstrap.Modal(document.getElementById('accessoryModal'));
    // accessoryModal.show();
};

window.showKnives = showKnives
window.showGloves = showGloves
window.showRifles = showRifles
window.showPistols = showPistols
window.showSmgs = showSmgs
window.showShotguns = showShotguns
window.showUtility = showUtility
window.showCTAgents = showCTAgents
window.showTAgents = showTAgents
window.showMusic = showMusic
window.showKeychainsCategory = showKeychainsCategory
window.showStickersCategory = showStickersCategory

const sideBtns = document.querySelectorAll("[data-type='sideBtn']")
sideBtns.forEach(btn => {
    let attribute = btn.getAttribute("data-btn-type")
    switch (attribute) {
        case "knives":
            btn.addEventListener("click", showKnives) // No change for knives
            break;
        case "gloves":
            btn.addEventListener("click", showGloves)
            break;
        case "rifles":
            btn.addEventListener("click", showRifles)
            break;
        case "pistols":
            btn.addEventListener("click", showPistols)
            break;
        case "smgs":
            btn.addEventListener("click", showSmgs)
            break;
        case "shotguns":
            btn.addEventListener("click", showShotguns)
            break;
        case "utility":
            btn.addEventListener("click", showUtility)
            break;
        case "ctAgents":
            btn.addEventListener("click", showCTAgents)
            break;
        case "tAgents":
            btn.addEventListener("click", showTAgents)
            break;
        case "music":
            btn.addEventListener("click", showMusic)
            break;
        case "keychains":
            btn.addEventListener("click", showKeychainsCategory)
            break;
        case "stickers":
            btn.addEventListener("click", showStickersCategory)
            break;
        default:
            break;
    }
})

// NOTE: Calls to this function from 'templates.js' doesn't happen sometimes? (if ran without timeouts, see other NOTE below)
window.getWeaponSkins = (type, weaponid) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("get-weapon-skins", { steamid: steamid, weaponid: weaponid, type: type })
}

window.getTeamKnives = () => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("get-team-knives", { steamid: steamid })
}

window.changeKnife = (weaponid, teamid = 0) => {
    let isUnequipAction = false

    if (teamid != 0) {
        const teamKey = (teamid == 2) ? 't' : 'ct'
        const equipToTeam = document.getElementById(`equip-${teamKey}-${weaponid}`)
        if (equipToTeam && !equipToTeam.checked) {
            unequipKnife(weaponid, teamid)
            isUnequipAction = true
        }
    }

    const loadingEl = document.getElementById(`loading-${weaponid}`)
    if (loadingEl) {
        loadingEl.classList.add("show")
    }

    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("change-knife", { knifename: weaponid, knifeid: weaponIds[weaponid], steamid: steamid, teamid: teamid, isunequip: isUnequipAction })
}

window.getTeamGloves = () => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("get-team-gloves", { steamid: steamid })
}

window.changeGloves = (weaponid, teamid = 0) => {
    let isUnequipAction = false

    if (teamid != 0) {
        const teamKey = (teamid == 2) ? 't' : 'ct'
        const equipToTeam = document.getElementById(`equip-${teamKey}-${weaponIds[weaponid]}`)
        if (equipToTeam && !equipToTeam.checked) {
            unequipGloves(weaponIds[weaponid], teamid)
            isUnequipAction = true
        }
    }

    const loadingEl = document.getElementById(`loading-${weaponid}`)
    if (loadingEl) {
        loadingEl.classList.add("show")
    }

    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("change-gloves", { glovesid: weaponIds[weaponid], steamid: steamid, teamid: teamid, isunequip: isUnequipAction })
}

window.revertEquippedGloves = (weaponid, steamid, teamid = 0) => {
    socket.emit("revert-equipped-gloves", { weaponid: weaponid, steamid: steamid, teamid: teamid })
}

window.changeSkin = (weaponid, paintid, teamid = 0) => {
    // Disable tooltip on click
    const tooltipTriggerList = [].slice.call(
        document.querySelectorAll('[data-bs-toggle="tooltip"]'))

    tooltipTriggerList.map(function (tooltipTriggerEl) {
        bootstrap.Tooltip.getOrCreateInstance(tooltipTriggerEl).dispose()
    })

    let equipIndex = paintid
    let isResetAction = false

    if (teamid != 0) {
        // Skin selection menu for weapon
        const teamKey = (teamid == 2) ? 't' : 'ct'
        let equipToTeam = document.getElementById(`equip-${teamKey}-${equipIndex}`)

        // Adjust element id if inside main weapons menu
        if (equipToTeam == null) {
            equipIndex = getKeyByValue(weaponIds, Number(weaponid))
            equipToTeam = document.getElementById(`equip-${teamKey}-${equipIndex}`)
        }

        if (equipToTeam && !equipToTeam.checked) {
            resetSkin(weaponid, teamid)
            isResetAction = true
        }
    }

    let spinner = (equipIndex != paintid) ? document.getElementById(`loading-${equipIndex}`) : document.getElementById(`loading-${weaponid}`)

    if (spinner) {
        spinner.classList.add("show")
    }

    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("change-skin", { steamid: steamid, weaponid: weaponid, paintid: paintid, teamid: teamid, isreset: isResetAction })
}

window.changeAgent = (steamid, model, team) => {
    if (!steamid) return
    socket.emit("change-agent", { steamid: steamid, model: model, team: team })

    const loadingEl = document.getElementById(`loading-${model}`)
    if (loadingEl) {
        loadingEl.classList.add("show")
    }
}

window.changeMusic = (steamid, id) => {
    socket.emit("change-music", { steamid: steamid, id: Number(id) })

    const loadingEl = document.getElementById(`loading-${id}`)
    if (loadingEl) {
        loadingEl.classList.add("show")
    }
}

window.unequipKnife = (knifeid, teamid) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("unequip-knife", { steamid: steamid, teamid: teamid, knifeid: knifeid })
}

window.unequipGloves = (glovesid, teamid) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("unequip-gloves", { steamid: steamid, teamid: teamid, glovesid: glovesid })
}

window.resetSkin = (weaponid, teamid = 0) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("reset-skin", { steamid: steamid, weaponid: weaponid, teamid: teamid })
}

let secondarySkinElement = null
socket.on("weapon-skins-retrieved", data => {
    const weaponName = getKeyByValue(weaponIds, Number(data.weaponid))
    const weaponCard = document.getElementById(weaponName);
    if (!weaponCard) return;

    // Reset layout for possible dual-skin scenario
    weaponCard.classList.remove("dual-skin");
    const existingSecondary = document.getElementById(`${weaponName}-secondary-skin`);
    if (existingSecondary) existingSecondary.remove();
    weaponCard.parentElement && weaponCard.parentElement.classList.replace("col-md-5", "col-sm-4");


    data.weaponSkins.forEach(function (skin) {
        const weaponSkinTeam = (skin.weapon_team == 2) ? "t" : "ct";

        if (data.type == "guns") {
            const equipToTeam = document.getElementById(`equip-${weaponSkinTeam}-${weaponName}`);

            if (equipToTeam) {
                equipToTeam.checked = true;
                if (equipToTeam.labels && equipToTeam.labels[0]) {
                    equipToTeam.labels[0].classList.remove("unchecked-hover-effect");
                    equipToTeam.labels[0].title = (skin.weapon_team == 2) ? "Unequip from T loadout" : "Unequip from CT loadout";
                }
                equipToTeam.onclick = function () { changeSkin(data.weaponid, skin.weapon_paint_id, skin.weapon_team); }
            }

            if (data.weaponSkins.length == 1) {
                const oppositeTeam = (skin.weapon_team == 2) ? "ct" : "t";
                const equipToOppositeTeam = document.getElementById(`equip-${oppositeTeam}-${weaponName}`);
                if (equipToOppositeTeam) {
                    equipToOppositeTeam.onclick = function () { changeSkin(data.weaponid, skin.weapon_paint_id, (oppositeTeam == "t" ? 2 : 3)); }
                }
            }
        }
    });

    const gunElement = document.getElementById(weaponName);
    if (gunElement) {
        const button = gunElement.querySelectorAll("button");
        if (data.type == "guns" && button.length > 0) {
            button[button.length - 1].onclick = function () { showSkins(`${weaponName}`, true); }
        }
    }
});

socket.on("team-knives-retrieved", data => {
    const knives = Array.isArray(data?.knives) ? data.knives : []
    knives.forEach(function (knife, index) {
        if (knife.knife != "weapon_knife") {
            // T
            if (knife.weapon_team == 2) {
                const equipToT = document.getElementById(`equip-t-${knife.knife}`)

                if (equipToT) {
                    equipToT.checked = true
                    if (equipToT.labels && equipToT.labels[0]) {
                        equipToT.labels[0].classList.remove("unchecked-hover-effect")
                        equipToT.labels[0].title = "Unequip from T loadout"
                    }
                }
                // CT
            } else if (knife.weapon_team == 3) {
                const equipToCT = document.getElementById(`equip-ct-${knife.knife}`)

                if (equipToCT) {
                    equipToCT.checked = true
                    if (equipToCT.labels && equipToCT.labels[0]) {
                        equipToCT.labels[0].classList.remove("unchecked-hover-effect")
                        equipToCT.labels[0].title = "Unequip from CT loadout"
                    }
                }
            }
        }
    });

    if (knives.length == 2) {
        if (knives[0].knife == knives[1].knife) {
            const knifeId = knives[0].knife

            if (knifeId != "weapon_knife") {
                const knifeElement = document.getElementById(knifeId)
                if (knifeElement) {
                    const button = knifeElement.querySelectorAll("button")
                    if (button.length > 0) {
                        button[button.length - 1].onclick = function () { showSkins(`${knifeId}`, true) }
                    }
                }
            }
        } else {
            const tKnifeId = knives[0].knife
            const ctKnifeId = knives[1].knife

            if (tKnifeId != "weapon_knife") {
                const tKnifeElement = document.getElementById(tKnifeId)
                if (tKnifeElement) {
                    const tChangeSkinBtn = tKnifeElement.querySelectorAll("button")
                    if (tChangeSkinBtn.length > 0) {
                        tChangeSkinBtn[tChangeSkinBtn.length - 1].onclick = function () { showSkins(`${tKnifeId}`) }
                    }
                }
            }

            if (ctKnifeId != "weapon_knife") {
                const ctKnifeElement = document.getElementById(ctKnifeId)
                if (ctKnifeElement) {
                    const ctChangeSkinBtn = ctKnifeElement.querySelectorAll("button")
                    if (ctChangeSkinBtn.length > 0) {
                        ctChangeSkinBtn[ctChangeSkinBtn.length - 1].onclick = function () { showSkins(`${ctKnifeId}`) }
                    }
                }
            }
        }
    }
})

socket.on("knife-changed", data => {
    const loadingEl = document.getElementById(`loading-${data.newKnifeName}`)
    if (loadingEl) {
        loadingEl.classList.remove("show")
    }

    // Player is equipping a knife to the other team whilst already having it equipped to one team
    if (data.oldKnivesWithTeamId && data.oldKnivesWithTeamId.length == 1) {
        const oldKnife = data.oldKnivesWithTeamId[0]
        const oldEquipToTeam = document.getElementById(`equip-${(oldKnife.weapon_team == 2) ? 't' : 'ct'}-${oldKnife.knife}`)
        if (oldEquipToTeam) {
            oldEquipToTeam.checked = false
            oldEquipToTeam.labels[0].classList.add("unchecked-hover-effect")
            oldEquipToTeam.labels[0].title = (oldKnife.weapon_team == 2) ? "Equip to T loadout" : "Equip to CT loadout"
        }

        // Player is equipping a knife to both teams without already having it equipped anywhere
    } else if (data.oldKnivesWithTeamId && data.oldKnivesWithTeamId.length > 1) {
        data.oldKnivesWithTeamId.forEach(function (oldKnife, index) {
            const oldEquipToTeam = document.getElementById(`equip-${(oldKnife.weapon_team == 2) ? 't' : 'ct'}-${oldKnife.knife}`)
            if (oldEquipToTeam) {
                oldEquipToTeam.checked = false
                oldEquipToTeam.labels[0].classList.add("unchecked-hover-effect")
                oldEquipToTeam.labels[0].title = (oldKnife.weapon_team == 2) ? "Equip to T loadout" : "Equip to CT loadout"
            }
        })
    }

    getTeamKnives()
})

socket.on("team-gloves-retrieved", data => {
    const glovesList = Array.isArray(data?.gloves) ? data.gloves : []
    glovesList.forEach(function (gloves, index) {
        if (gloves.weapon_defindex > 0) {
            // T
            if (gloves.weapon_team == 2) {
                const equipToT = document.getElementById(`equip-t-${gloves.weapon_defindex}`)
                if (equipToT) {
                    equipToT.checked = true
                    if (equipToT.labels && equipToT.labels[0]) {
                        equipToT.labels[0].classList.remove("unchecked-hover-effect")
                        equipToT.labels[0].title = "Unequip from T loadout"
                    }
                }
                // CT
            } else if (gloves.weapon_team == 3) {
                const equipToCT = document.getElementById(`equip-ct-${gloves.weapon_defindex}`)
                if (equipToCT) {
                    equipToCT.checked = true
                    if (equipToCT.labels && equipToCT.labels[0]) {
                        equipToCT.labels[0].classList.remove("unchecked-hover-effect")
                        equipToCT.labels[0].title = "Unequip from CT loadout"
                    }
                }
            }

            let secondaryGloves = document.getElementById(`${getKeyByValue(weaponIds, gloves.weapon_defindex)}-secondary-skin`)
            if (secondaryGloves != null) {
                secondarySkinElement = secondaryGloves
            }
        }
    })

    if (glovesList.length == 2) {
        if (glovesList[0].weapon_defindex == glovesList[1].weapon_defindex) {
            const glovesId = getKeyByValue(weaponIds, glovesList[0].weapon_defindex)

            if (glovesId != null) {
                const glovesEl = document.getElementById(glovesId)
                if (glovesEl) {
                    const buttons = glovesEl.querySelectorAll("button")
                    if (buttons.length > 0) {
                        buttons[buttons.length - 1].onclick = function () { showSkins(`${glovesId}`, true) }
                    }
                }
            }
        } else {
            if (glovesList[0].weapon_defindex > 0) {
                const tGlovesId = getKeyByValue(weaponIds, glovesList[0].weapon_defindex)
                const tGlovesEl = document.getElementById(tGlovesId)
                if (tGlovesEl) {
                    const tButtons = tGlovesEl.querySelectorAll("button")
                    if (tButtons.length > 0) {
                        tButtons[tButtons.length - 1].onclick = function () { showSkins(`${tGlovesId}`) }
                    }
                }
            }

            if (glovesList[1].weapon_defindex > 0) {
                const ctGlovesId = getKeyByValue(weaponIds, glovesList[1].weapon_defindex)
                const ctGlovesEl = document.getElementById(ctGlovesId)
                if (ctGlovesEl) {
                    const ctButtons = ctGlovesEl.querySelectorAll("button")
                    if (ctButtons.length > 0) {
                        ctButtons[ctButtons.length - 1].onclick = function () { showSkins(`${ctGlovesId}`) }
                    }
                }
            }
        }
    }
})


socket.on("gloves-changed", data => {
    const gloves = getKeyByValue(weaponIds, data.newGlovesId)
    const loadingEl = document.getElementById(`loading-${gloves}`)
    if (loadingEl) {
        loadingEl.classList.remove("show")
    }

    // Player is equipping pair of gloves to other team whilst already having it equipped to one team
    if (data.oldGlovesWithTeamId.length == 1) {
        const oldGloves = data.oldGlovesWithTeamId[0]

        if (oldGloves != null) {
            const oldEquipToTeam = document.getElementById(`equip-${(oldGloves.weapon_team == 2) ? 't' : 'ct'}-${oldGloves.weapon_defindex}`)

            if (oldEquipToTeam) {
                oldEquipToTeam.checked = false
                oldEquipToTeam.labels[0].classList.add("unchecked-hover-effect")
                oldEquipToTeam.labels[0].title = (oldGloves.weapon_team == 2) ? "Equip to T loadout" : "Equip to CT loadout"
            }
        }

        // Player is equipping pair of gloves to both teams without having any equipped in the beginning
    } else {
        data.oldGlovesWithTeamId.forEach(function (oldGloves, index) {
            const oldEquipToTeam = document.getElementById(`equip-${(oldGloves.weapon_team == 2) ? 't' : 'ct'}-${oldGloves.weapon_defindex}`)

            if (oldEquipToTeam) {
                oldEquipToTeam.checked = false
                oldEquipToTeam.labels[0].classList.add("unchecked-hover-effect")
                oldEquipToTeam.labels[0].title = (oldGloves.weapon_team == 2) ? "Equip to T loadout" : "Equip to CT loadout"
            }
        })
    }

    getTeamGloves()
})

// Reverting here means to re-equip a pair of gloves to empty team if already equipped to an existing team
socket.on("reverted-equipped-gloves", data => {
    if (data.oppositeGlovesId > 0) {
        const oppositeTeam = (data.teamid == 2) ? "t" : "ct"
        const oppositeEquipToTeam = document.getElementById(`equip-${oppositeTeam}-${data.oppositeGlovesId}`)
        oppositeEquipToTeam.checked = true
        oppositeEquipToTeam.labels[0].classList.remove("unchecked-hover-effect")
        oppositeEquipToTeam.labels[0].title = (oppositeTeam == "t") ? "Unequip from T loadout" : "Unequip from CT loadout"

    }
})

socket.on("skin-changed", data => {
    if (!data || !data.weaponid) return;

    let weaponName = getKeyByValue(weaponIds, Number(data.weaponid))
    if (!weaponName) return;

    let skinIndex = (document.getElementById(`loading-${weaponName}`) != null) ? weaponName : `${data.weaponid}-${data.paintid}`

    let elms = document.getElementsByClassName("weapon-card")

    for (var i = 0; i < elms.length; i++) {
        clearActiveTeamClasses(elms[i])
    }

    window.selectedSkins = sanitizeExclusiveLoadoutSkins(
        data.playerSkins || [],
        weaponName,
        Number(data.teamid || 0),
        Number(data.paintid || 0)
    )
    sessionStorage.setItem("selected_skins", JSON.stringify(window.selectedSkins))

    const updatedSkin = window.selectedSkins.find(o => o["weapon_defindex"] === Number(data["weaponid"]))
    const insideSkinsMenu = skinIndex != weaponName

        if (insideSkinsMenu) {
            const skinCard = document.getElementById(`weapon-${skinIndex}`)
            if (skinCard) {
                const changedMatches = (data.playerSkins || []).filter(item =>
                    Number(item?.weapon_defindex || item?.model_idx || 0) === Number(data.weaponid) &&
                    Number(item?.weapon_paint_id || 0) === Number(data.paintid)
                )
                const sameWeaponSelections = (data.playerSkins || []).filter(item =>
                    Number(item?.weapon_defindex || item?.model_idx || 0) === Number(data.weaponid)
                )
                const changedTeamClass = getActiveTeamClassFromMatches(
                    changedMatches,
                    sameWeaponSelections,
                    Number(data.paintid || 0)
                )
                skinCard.classList.add("active-card", "skin-applied-success")
                if (changedTeamClass) skinCard.classList.add(changedTeamClass)
                setTimeout(() => {
                    skinCard.classList.remove("skin-applied-success")
                }, 800)
            }

        const loadingEl = document.getElementById(`loading-${skinIndex}`)
        if (loadingEl) {
            loadingEl.classList.remove("show")
        }

        // Show success toast
        showSkinToast(langObject.skinApplied || 'Skin applied successfully!')

        // Update weapon skin parameters here if skin is only equipped for one team
        if (!document.body.contains(document.getElementById(`equip-t-${data.paintid}`)) && updatedSkin) {
            const floatValue = updatedSkin ? parseFloat(updatedSkin["weapon_wear"].toFixed(6)) : 0.0001

            document.getElementById("floatSlider").value = floatValue
            document.getElementById("float").value = floatValue
            updateFloatText(floatValue)

            if (updatedSkin && updatedSkin["weapon_seed"] !== undefined) {
                document.getElementById("pattern").value = updatedSkin["weapon_seed"]
            }
        }

        // NOTE: These timeouts are temporary until I make sure the code below runs consistently (def a race condition somewhere...)
        if (document.body.contains(document.getElementById(`equip-t-${data.paintid}`))) {
            if (updatedSkin) {
                setTimeout(() => { showSkins(getKeyByValue(weaponIds, updatedSkin.weapon_defindex), true) }, 100)
            }
        } else {
            if (updatedSkin) {
                setTimeout(() => { showSkins(getKeyByValue(weaponIds, updatedSkin.weapon_defindex)) }, 100)
            }
        }
    } else {
        document.querySelectorAll(".active-side")[0].onclick()
    }

    setTimeout(() => { window.scrollTo(0, sessionStorage.getItem("last_scrolled_position")) }, 100)
})

// Toast notification function
function showSkinToast(message) {
    const existingToast = document.querySelector('.skin-toast')
    if (existingToast) {
        existingToast.remove()
    }

    const toast = document.createElement('div')
    toast.className = 'skin-toast success'
    toast.innerHTML = `
        <span class="skin-toast-orb"></span>
        <div class="skin-toast-copy">
            <span class="skin-toast-label">Loadout updated</span>
            <span class="skin-toast-text">${message}</span>
        </div>
    `
    document.body.appendChild(toast)

    setTimeout(() => {
        toast.style.animation = 'toastSlideIn 0.3s ease-out reverse'
        setTimeout(() => toast.remove(), 300)
    }, 2500)
}

socket.on("agent-changed", data => {
    let elms = document.getElementsByClassName("weapon-card")

    for (var i = 0; i < elms.length; i++) {
        clearActiveTeamClasses(elms[i])
    }

    if (data.agents && data.agents.length > 0) {
        selectedAgents = data.agents[0]
    }

    const agentCard = document.getElementById(`agent-${data.currentAgent}`)
    const agentLoading = document.getElementById(`loading-${data.currentAgent}`)

    if (agentCard) agentCard.classList.add("active-card")
    if (agentLoading) {
        agentLoading.style.opacity = 0
        agentLoading.style.visibility = "hidden"
    }

    if (typeof showSkinToast === "function") {
        showSkinToast(langObject.skinApplied || "Loadout updated")
    }
})

socket.on("music-changed", data => {
    let elms = document.getElementsByClassName("weapon-card")

    for (var i = 0; i < elms.length; i++) {
        clearActiveTeamClasses(elms[i])
    }

    const currentMusicId = data.currentMusic ? String(data.currentMusic) : ""

    if (data.music && data.music.length > 0) {
        selectedMusicKit = data.music[0]
    } else if (currentMusicId) {
        selectedMusicKit = { music_id: currentMusicId }
    }

    if (selectedMusicKit && typeof sessionStorage !== "undefined") {
        sessionStorage.setItem("selected_music", JSON.stringify(selectedMusicKit))
    }

    if (currentMusicId) {
        const musicCard = document.getElementById(`music-${currentMusicId}`)
        const loadingEl = document.getElementById(`loading-${currentMusicId}`)

        if (musicCard) {
            musicCard.classList.add("active-card", "skin-applied-success")
            setTimeout(() => {
                musicCard.classList.remove("skin-applied-success")
            }, 800)
        }

        if (loadingEl) {
            loadingEl.style.opacity = 0
            loadingEl.style.visibility = "hidden"
            loadingEl.classList.remove("show")
        }
    }

    if (typeof showSkinToast === "function") {
        showSkinToast(langObject.musicApplied || langObject.skinApplied || "Music kit applied")
    }
})

socket.on("knife-unequipped", data => {
    const equipToTeam = document.getElementById(`equip-${(data.teamid == 2) ? 't' : 'ct'}-${data.knifeid}`)

    if (equipToTeam) {
        equipToTeam.checked = false
        if (equipToTeam.labels && equipToTeam.labels[0]) {
            equipToTeam.labels[0].title = (data.teamid == 2) ? "Equip to T loadout" : "Equip to CT loadout"
        }
    }

    if (!data.knivesLeft) {
        const button = document.getElementById(data.knifeid).querySelectorAll("button")
        button[button.length - 1].onclick = function () { showSkins(`${data.knifeid}`) }
    }
})

socket.on("gloves-unequipped", data => {
    const equipToTeam = document.getElementById(`equip-${(data.teamid == 2) ? 't' : 'ct'}-${data.glovesid}`)

    equipToTeam.checked = false
})

socket.on("skin-reset", data => {
    const weaponName = getKeyByValue(weaponIds, Number(data.weaponid))
    window.selectedSkins = collapseExclusiveLoadoutSkins(
        (data.playerSkins || []).filter(item => Number(item?.weapon_paint_id || 0) !== 0)
    )
    sessionStorage.setItem("selected_skins", JSON.stringify(window.selectedSkins))
    window.selectedKeychains = data?.keychains || []
    window.selectedStickers = data?.stickers || []

    if (typeof renderModalAttachments === "function") {
        renderModalAttachments()
    }
    if (typeof window.renderModalAccessoryPreview === "function") {
        window.renderModalAccessoryPreview()
    }
    if (typeof window.refreshAllWeaponCardAccessories === "function") {
        window.refreshAllWeaponCardAccessories()
    }

    // Restore default weapon image (from one selected skin to none)
    const skinImg = document.getElementById(`img-${weaponName}`)
    if (skinImg != null && !data.weaponSkinsLeft) {
        skinImg.src = skinImg.alt
        skinImg.style.filter = ""
        skinImg.style = "object-fit: contain; aspect-ratio: 512 / 384"
        skinImg.parentNode.parentNode.classList.replace("flex-row", "flex-column")

        document.getElementById(`reset-${weaponName}`).outerHTML = ""
        document.getElementById(`skin-title-${weaponName}`).innerHTML = "Default"
        document.getElementById(`skin-title-${weaponName}`).style = "color: rgb(108, 127, 125); font-size: 0.93rem"
    }

    // Only disable teams button group for default gloves and weapons
    let weaponType = "gun"
    defaultsObject.forEach(weapon => {
        if (weapon.weapon_type == "sfui_invpanel_filter_melee") {
            if (weapon.weapon_name == weaponName) {
                weaponType = "knives"
                return true
            }
        } else if (weapon.weapon_type == "sfui_invpanel_filter_gloves") {
            if (weapon.weapon_name == weaponName) {
                weaponType = "gloves"
                return true
            }
        }
    })

    // Delete default/secondary weapon skin image and re-add remaining skin (if any)
    const hasDefaultOrSecondarySkin = secondarySkinElement && (secondarySkinElement.id == `${weaponName}-default-skin` || secondarySkinElement.id == `${weaponName}-secondary-skin`)
    if (hasDefaultOrSecondarySkin) {
        if (secondarySkinElement.parentNode) {
            secondarySkinElement.parentNode.remove()
        }

        secondarySkinElement.remove()

        let remainingSkinData = null;
        Object.keys(defaultsObject).forEach(x => remainingSkinData = Number(defaultsObject[x].weapon_defindex) === data.weaponid ? defaultsObject[x] : remainingSkinData)

        let hasTeamBtns = document.getElementById(`equip-t-${getKeyByValue(weaponIds, Number(data.weaponid))}`) != null
        if (weaponType == "gloves" && !hasTeamBtns) {
            hasTeamBtns = true
        }

        const imagesOnSkinCard = document.getElementById(weaponName).querySelectorAll("a").length

        if (remainingSkinData != null && hasTeamBtns && imagesOnSkinCard != 1) {
            let skinCard = document.createElement("a")
            skinCard.classList.add("text-decoration-none", "d-flex", "flex-column", "default-hover-effect")
            skinCard.style = "z-index: 0"

            skinCard.innerHTML = `
	    	<div class="d-flex flex-column">
                    <img src="${remainingSkinData.image}" class="weapon-img mx-auto my-3" loading="lazy" alt="${remainingSkinData.paint_name}" style="object-fit: contain; aspect-ratio: 512 / 384;">

                    <p class="m-0 text-light weapon-skin-title mx-auto text-center" style="color: rgb(108, 127, 125); font-size: 0.93rem" id="skin-title-${remainingSkinData.paint_name}">Default</p>
	        </div>
	    `

            document.getElementById(`loading-${weaponName}`).insertAdjacentElement("afterend", skinCard)
            document.getElementById(`${weaponName}`).parentNode.classList.replace("col-md-5", "col-sm-4")
        }
    } else {
        // Restore scrolling position in skins menu
        if (!data.weaponSkinsLeft && data.teamid != 0 && document.getElementById(`equip-t-${weaponName}`) == null) {
            showSkins(weaponName, true)
            window.scrollTo(0, sessionStorage.getItem("last_scrolled_position"))
        }
    }

    const weaponId = (weaponType == "gloves") ? data.weaponid : (weaponType == "gun") ? weaponName : "";
    const equipAsT = document.getElementById(`equip-t-${weaponId}`)
    const equipAsCT = document.getElementById(`equip-ct-${weaponId}`)

    // Disable teams button group if skins are not yet selected (for gloves and guns only)
    if (!data.weaponSkinsLeft && weaponType != "knives") {
        const teamId = (equipAsT == null && equipAsCT == null) ? 0 : (equipAsT.checked && !equipAsCT.checked) ? 2 : (!equipAsT.checked && equipAsCT.checked) ? 3 : 0

        if (weaponType == "gloves") {
            const steamid = getCurrentUserId()
            if (steamid) {
                revertEquippedGloves(weaponId, steamid, teamId)
            }
        }

        if (equipAsT != null && equipAsCT != null) {
            equipAsT.checked = false
            equipAsCT.checked = false

            if (weaponType == "gloves" || weaponType == "gun") {
                equipAsT.disabled = true
                equipAsCT.disabled = true
            }

            const teamsBtnGroup = equipAsT.parentNode
            teamsBtnGroup.setAttribute("data-bs-toggle", "tooltip")
            teamsBtnGroup.setAttribute("data-bs-placement", "bottom")
            teamsBtnGroup.setAttribute("data-bs-title", "Choose a skin first!")
            teamsBtnGroup.parentNode.classList.add("default-hover-effect")

            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
            const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
        }
    }
})

window.showSkins = (skinType, showTeams = false) => {
    // Show Back buttons
    const backBtn = document.getElementById("btnBackSidebar");
    const backBtnMobile = document.getElementById("mobileBackContainer");
    if (backBtn) backBtn.style.display = "flex";
    if (backBtnMobile) backBtnMobile.style.display = "block";

    const container = document.getElementById("skinsContainer");
    container.innerHTML = `<div class="skins-empty-state grid-span-all"><h4>${langObject.loading || 'Loading...'}</h4><p>${langObject.selectSkinHint || (lang === 'ru' ? 'Подготавливаем список скинов...' : 'Preparing skins list...')}</p></div>`;
    // Keep selected skins up-to-date (Moved outside loop for efficiency)
    const storedSkins = sessionStorage.getItem("selected_skins");
    if (storedSkins && storedSkins !== "undefined" && storedSkins !== "null") {
        try {
            window.selectedSkins = JSON.parse(storedSkins);
        } catch (e) {
            console.error("Error parsing selected_skins from sessionStorage", e);
        }
    }
    const currentSkins = window.selectedSkins || [];

    // Index equipped skins for O(1) lookup in the loop
    const equippedIndex = {};
    currentSkins.forEach(el => {
        const key = `${el.weapon_defindex || el.model_idx}-${el.weapon_paint_id}`;
        if (!equippedIndex[key]) equippedIndex[key] = [];
        equippedIndex[key].push(el);
    });

    const rarityNameByColor = {
        "#b0c3d9": "common",
        "#5e98d9": "uncommon",
        "#4b69ff": "rare",
        "#8847ff": "mythical",
        "#d32ce6": "legendary",
        "#eb4b4b": "ancient",
        "#e4ae39": "contraband"
    };

    const formatRarityLabel = (value) => {
        const label = String(value || "uncommon");
        return label.charAt(0).toUpperCase() + label.slice(1);
    };

    const skinsToShow = window.skinsByWeapon[skinType] || window.glovesByWeapon?.[skinType] || [];
    window.currentSkinType = skinType
    window.currentShowTeams = showTeams
    const firstSkin = skinsToShow[0] || null
    const displaySkinType = repairSkinText(firstSkin?.weapon?.name || String(skinType || "").replace(/^weapon_/, "").replace(/_/g, " "))

    const renderCards = (filter = "") => {
        const isRu = String(window.lang || "en").toLowerCase().startsWith("ru")
        const ui = {
            countLabel: isRu ? "скинов доступно" : "skins available",
            emptyTitle: isRu ? "Скины не найдены" : "No skins found",
            emptyHint: isRu ? "Выбери другое оружие или очисти поиск." : "Try another weapon or clear the search.",
            loadMore: isRu ? "Показать ещё" : "Load more",
            searchPlaceholder: isRu ? "Поиск скина..." : (langObject.searchSkin || "Search skin..."),
            equipHint: isRu ? "Нажми, чтобы применить этот скин" : "Click to equip this skin",
            equipT: isRu ? "Поставить для T" : "Equip to T loadout",
            unequipT: isRu ? "Снять с T" : "Unequip from T loadout",
            equipCT: isRu ? "Поставить для CT" : "Equip to CT loadout",
            unequipCT: isRu ? "Снять с CT" : "Unequip from CT loadout"
        }

        const normalizedFilter = String(filter || "").toLowerCase().trim()
        const filteredSkins = normalizedFilter.length === 0
            ? skinsToShow
            : skinsToShow.filter(element => {
                const weaponName = repairSkinText(element.weapon?.name || "").toLowerCase()
                const patternName = repairSkinText(element.pattern?.name || "").toLowerCase()
                return weaponName.includes(normalizedFilter) || patternName.includes(normalizedFilter)
            })

        const chunkSize = 96
        const visibleCount = window.visibleSkinsCount || chunkSize
        const visibleSkins = filteredSkins.slice(0, visibleCount)
        const cardsHtml = visibleSkins.map(element => {
            let bgColor = "rarity-common"
            let rarityLabel = ""
            let phase = ""
            let active = ""
            let activeTeamClass = ""
            const weaponInternalId = element.weapon?.id
            const weaponDisplayId = weaponIds[weaponInternalId]
            if (!weaponDisplayId) return ""

            const paintid = Number(element.paint_index ?? 0)
            let float = 0.000001
            let seed = 0

            const rarityColor = element.rarity?.color ? String(element.rarity.color).toLowerCase() : ""

            if (element.category?.id == "sfui_invpanel_filter_melee" || element.category?.id == "sfui_invpanel_filter_gloves") {
                bgColor = "rarity-gold"
                rarityLabel = ""
            } else if (rarityColor && rarityNameByColor[rarityColor]) {
                const rarityName = rarityNameByColor[rarityColor]
                bgColor = `rarity-${rarityName}`
                rarityLabel = formatRarityLabel(rarityName)
            }

            if (typeof element.phase != "undefined") {
                phase = `(${element.phase})`
            }

            let tEquippedPaintId = null
            let ctEquippedPaintId = null
            const key = `${weaponDisplayId}-${paintid}`
            const matches = equippedIndex[key] || []
            const sameWeaponSelections = currentSkins.filter(el =>
                Number(el?.weapon_defindex || el?.model_idx || 0) === Number(weaponDisplayId)
            )

            matches.forEach(el => {
                active = "active-card"
                float = el.weapon_wear
                seed = el.weapon_seed
                if (el.weapon_team == 2) tEquippedPaintId = el.weapon_paint_id
                else if (el.weapon_team == 3) ctEquippedPaintId = el.weapon_paint_id
            })
            activeTeamClass = active
                ? getActiveTeamClassFromMatches(matches, sameWeaponSelections, paintid)
                : ""

            const imageArg = encodeURIComponent(String(element.image || ""))
            const weaponNameArg = encodeURIComponent(String(element.weapon?.name || ""))
            const patternArg = encodeURIComponent(String(`${element.pattern?.name || ""} ${phase}`.trim()))
            const weaponInternalArg = encodeURIComponent(String(weaponInternalId || ""))
            const titleText = repairSkinText(`${element.pattern?.name || ""} ${phase}`.trim())
            const patternTitle = repairSkinText(`${element.pattern?.name || ""} ${phase}`.trim())
            const weaponTitle = repairSkinText(element.weapon?.name || "")
            const rarityTagHtml = rarityLabel ? `<span class="weapon-card-tag">${rarityLabel}</span>` : ""

            return `
                <div class="weapon-card-wrapper">
                    <div onclick="changeSkin('${weaponDisplayId}', ${paintid})" id="weapon-${weaponDisplayId}-${paintid}" class="weapon-card skin-picker-card ${active} ${activeTeamClass} ${bgColor} contrast-reset" data-type="skinCard" data-btn-type="${weaponDisplayId}-${paintid}" data-weapon-name="${weaponDisplayId}" data-bs-title="${titleText}">
                        <button type="button" onclick="event.preventDefault(); event.stopPropagation(); editModal(decodeURIComponent('${imageArg}'), decodeURIComponent('${weaponNameArg}'), decodeURIComponent('${patternArg}'), '${float}', '${seed}', decodeURIComponent('${weaponInternalArg}'), '${paintid}')" class="settings" data-bs-toggle="modal" data-bs-target="#patternFloat">
                            <i class="fa-solid fa-gear"></i>
                        </button>
                        <div class="weapon-card-image skin-picker-image">
                            <img src="${element.image}" class="weapon-img" loading="lazy" alt="${element.pattern?.name || ""}">
                        </div>
                        <div class="weapon-card-info skin-picker-info">
                            <div class="weapon-card-meta">
                                <span class="weapon-card-subtitle">${weaponTitle}</span>
                                ${rarityTagHtml}
                            </div>
                            <h5 class="weapon-skin-title" id="skin-${paintid}-name">
                                ${patternTitle}
                            </h5>
                            <p class="weapon-card-hint mb-0">${ui.equipHint}</p>
                        </div>
                    </div>
                </div>
            `
        }).join("")

        container.innerHTML = `
            <div class="skins-toolbar skins-toolbar-fixed grid-span-all mb-3">
                <div class="skins-toolbar-copy">
                    <div class="skins-toolbar-heading">
                        <h3 class="skins-toolbar-title">${displaySkinType}</h3>
                    </div>
                    <small class="skins-toolbar-subtitle"><span class="skins-toolbar-count">${filteredSkins.length}</span> ${ui.countLabel}</small>
                </div>
                <label class="skins-toolbar-search" for="skinSearchInput">
                    <i class="fa-solid fa-magnifying-glass skins-toolbar-search-icon"></i>
                    <input type="search" id="skinSearchInput" class="form-control" placeholder="${ui.searchPlaceholder}" value="${filter}">
                </label>
            </div>
            ${cardsHtml || `<div class="skins-empty-state grid-span-all"><h4>${ui.emptyTitle}</h4><p>${ui.emptyHint}</p></div>`}
            ${visibleCount < filteredSkins.length ? `<div class="load-more-row grid-span-all text-center mt-3"><button id="loadMoreSkinsBtn" class="btn btn-outline-light">${ui.loadMore}</button></div>` : ""}
        `

        const input = document.getElementById("skinSearchInput")
        input.addEventListener("input", () => {
            window.visibleSkinsCount = chunkSize
            renderCards(input.value)
        })

        const loadMoreBtn = document.getElementById("loadMoreSkinsBtn")
        if (loadMoreBtn) {
            loadMoreBtn.addEventListener("click", () => {
                window.visibleSkinsCount = (window.visibleSkinsCount || chunkSize) + chunkSize
                renderCards(input.value)
            })
        }

        if (typeof window.refreshWeaponCardAccessoryLayer === "function") {
            window.refreshWeaponCardAccessoryLayer(weaponIds[skinType] || weaponIds[skinType?.toLowerCase?.()] || 0)
        } else if (typeof window.refreshAllWeaponCardAccessories === "function") {
            window.refreshAllWeaponCardAccessories()
        }
    }

    window.visibleSkinsCount = 96
    renderCards("")

    // Process tooltips and long names after full DOM update for better performance
    container.querySelectorAll('.weapon-card').forEach(card => {
        const title = card.querySelector('.weapon-skin-title');
        if (title && isEllipsisActive(title)) {
            card.setAttribute("data-bs-toggle", "tooltip");
            card.setAttribute("data-bs-placement", "bottom");
            new bootstrap.Tooltip(card);
        }
    });
}

window.getLoadoutAccessories = () => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("get-loadout-accessories", { steamid })
}

const getCurrentAccessoryTeamId = () => {
    if (typeof window.currentModalTeam !== "undefined") {
        const modalTeam = Number(window.currentModalTeam || 0)
        if ([0, 2, 3].includes(modalTeam) && modalTeam !== 0) {
            return modalTeam
        }
    }
    return 0
}

window.changeKeychain = (weaponid, keychainid) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    const loadingEl = document.getElementById(`loading-keychain-${keychainid}`)
    if (loadingEl) loadingEl.classList.add("show")
    socket.emit("change-keychain", { steamid, weaponid: Number(weaponid), teamid: getCurrentAccessoryTeamId(), keychainid: String(keychainid) })
}

window.changeSticker = (weaponid, slot, stickerid) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    const effectiveSlot = Number(slot)
    if (effectiveSlot < 1 || effectiveSlot > 4) {
        showSkinToast(langObject.selectStickerSlot || "Select sticker slot first")
        return
    }

    const loadingEl = document.getElementById(`loading-sticker-${stickerid}`)
    if (loadingEl) loadingEl.classList.add("show")
    socket.emit("change-sticker", {
        steamid,
        weaponid: Number(weaponid),
        teamid: getCurrentAccessoryTeamId(),
        slot: effectiveSlot,
        stickerid: String(stickerid)
    })
}

window.resetSticker = (weaponid, slot) => {
    const steamid = getCurrentUserId()
    if (!steamid) return
    socket.emit("reset-sticker", { steamid, weaponid: Number(weaponid), teamid: getCurrentAccessoryTeamId(), slot: Number(slot) })
}

socket.on("loadout-accessories-retrieved", data => {
    window.selectedKeychains = data?.keychains || []
    window.selectedStickers = data?.stickers || []
    if (typeof renderModalAttachments === "function") {
        renderModalAttachments()
    }
    if (typeof window.renderModalAccessoryPreview === "function") {
        window.renderModalAccessoryPreview()
    }
    if (typeof window.refreshAllWeaponCardAccessories === "function") {
        window.refreshAllWeaponCardAccessories()
    }
    if ((window.selectedStickers || []).length > 0 && typeof window.ensureStickerData === "function") {
        window.ensureStickerData().then(() => {
            if (typeof window.renderModalAccessoryPreview === "function") {
                window.renderModalAccessoryPreview()
            }
            if (typeof window.refreshAllWeaponCardAccessories === "function") {
                window.refreshAllWeaponCardAccessories()
            }
        })
    }
})

socket.on("keychain-changed", data => {
    if (data?.error) {
        const loadingEl = document.getElementById(`loading-keychain-${data?.keychainid}`)
        if (loadingEl) loadingEl.classList.remove("show")
        showSkinToast(data.error)
        return
    }

    window.selectedKeychains = data?.keychains || window.selectedKeychains || []
    const loadingEl = document.getElementById(`loading-keychain-${data?.keychainid}`)
    if (loadingEl) loadingEl.classList.remove("show")
    if (document.querySelector(".active-side")?.id === "sideBtnKeychains") {
        showKeychains()
    }
    if (typeof renderModalAttachments === "function") {
        renderModalAttachments()
    }
    if (typeof window.renderModalAccessoryPreview === "function") {
        window.renderModalAccessoryPreview()
    }
    if (typeof window.refreshAllWeaponCardAccessories === "function") {
        window.refreshAllWeaponCardAccessories()
    }
    showSkinToast(langObject.keychainApplied || "Keychain applied")
})

socket.on("sticker-changed", data => {
    if (data?.error) {
        const loadingEl = document.getElementById(`loading-sticker-${data?.stickerid}`)
        if (loadingEl) loadingEl.classList.remove("show")
        showSkinToast(data.error)
        return
    }

    window.selectedStickers = data?.stickers || window.selectedStickers || []
    const loadingEl = document.getElementById(`loading-sticker-${data?.stickerid}`)
    if (loadingEl) loadingEl.classList.remove("show")
    if (document.querySelector(".active-side")?.id === "sideBtnStickers") {
        showStickers()
    }
    if (typeof renderModalAttachments === "function") {
        renderModalAttachments()
    }
    if (typeof window.renderModalAccessoryPreview === "function") {
        window.renderModalAccessoryPreview()
    }
    if (typeof window.refreshAllWeaponCardAccessories === "function") {
        window.refreshAllWeaponCardAccessories()
    }
    if (typeof window.ensureStickerData === "function") {
        window.ensureStickerData().then(() => {
            if (typeof window.renderModalAccessoryPreview === "function") {
                window.renderModalAccessoryPreview()
            }
            if (typeof window.refreshAllWeaponCardAccessories === "function") {
                window.refreshAllWeaponCardAccessories()
            }
        })
    }
    showSkinToast(langObject.stickerApplied || "Sticker applied")
})

socket.on("sticker-reset", data => {
    if (data?.error) {
        showSkinToast(data.error)
        return
    }

    window.selectedStickers = data?.stickers || window.selectedStickers || []
    if (document.querySelector(".active-side")?.id === "sideBtnStickers") {
        showStickers()
    }
    if (typeof renderModalAttachments === "function") {
        renderModalAttachments()
    }
    if (typeof window.renderModalAccessoryPreview === "function") {
        window.renderModalAccessoryPreview()
    }
    if (typeof window.refreshAllWeaponCardAccessories === "function") {
        window.refreshAllWeaponCardAccessories()
    }
    if (typeof window.ensureStickerData === "function") {
        window.ensureStickerData().then(() => {
            if (typeof window.renderModalAccessoryPreview === "function") {
                window.renderModalAccessoryPreview()
            }
            if (typeof window.refreshAllWeaponCardAccessories === "function") {
                window.refreshAllWeaponCardAccessories()
            }
        })
    }
    showSkinToast(langObject.stickerRemoved || "Sticker removed")
})

window.addEventListener("scroll", () => {
    sessionStorage.setItem("last_scrolled_position", window.scrollY)
})
