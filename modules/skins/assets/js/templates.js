window.cleanDisplayText = window.cleanDisplayText || ((value = "") => String((typeof window.repairMojibakeText === "function" ? window.repairMojibakeText(value) : value) || "").replace(/^(?:(?:★)+|(?:\?+\s*))+\s*/u, "").trim())
window.templatesEscapeHtml = window.templatesEscapeHtml || ((value = "") => String(value ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#39;"))
window.escapeJsString = window.escapeJsString || ((value = "") => String(value ?? ""))
var cleanDisplayText = window.cleanDisplayText
var escapeHtml = window.templatesEscapeHtml
var escapeJsString = window.escapeJsString
window.defaultsTemplate = (weapon, langObject, lang) => {
    let card = document.createElement("div")
    card.classList.add("weapon-card-wrapper") // Wrapper to maintain grid flow

    const rarityClass = "rarity-common";

    card.innerHTML = `
    <div class="weapon-card ${rarityClass}" id="${weapon.weapon_name}">


        <div class="weapon-card-image">
            <div id="loading-${weapon.weapon_name}" class="loading-spinner">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
            <img src="${weapon.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${escapeHtml(cleanDisplayText(weapon.paint_name))}">
        </div>

        <div class="weapon-card-info text-center">
            <p class="weapon-paint-title m-0">Default</p>
            <p class="weapon-skin-title m-0">${escapeHtml(cleanDisplayText(weapon.paint_name))}</p>
            
            <div class="mt-3">
                <button type="button" onclick="event.preventDefault(); event.stopPropagation(); showSkins('${weapon.weapon_name}')" class="btn btn-primary w-100" id="show-${weapon.weapon_name}-skins-btn">
                    <i class="fas fa-magic me-1"></i> ${escapeHtml(langObject.changeSkin || "")}
                </button>
            </div>
        </div>
    </div>
    `

    document.getElementById("skinsContainer").appendChild(card)

    if (weapon.both_teams) {
        let weaponCardBtn = document.getElementById(`show-${weapon.weapon_name}-skins-btn`)
        if (weaponCardBtn) {
            weaponCardBtn.onclick = function (event) { event.preventDefault(); event.stopPropagation(); showSkins(weapon.weapon_name, true) }
        }
    }
}

window.changeSkinTemplate = (weapon, langObject) => {
    let card = document.createElement("div")
    card.classList.add("weapon-card-wrapper")

    card.innerHTML = `
    <div class="weapon-card rarity-common" id="${weapon.weapon_name}">
        <div class="weapon-card-actions">
            <button type="button" onclick="event.preventDefault(); event.stopPropagation(); openPatternModal('${weapon.weapon_name}')" class="settings" title="Pattern & Float Settings">
                <i class="fa-solid fa-sliders"></i>
            </button>
            <button type="button" id="reset-${weapon.weapon_name}" onclick="event.preventDefault(); event.stopPropagation(); resetSkin(${weapon.weapon_defindex})" class="revert" title="Reset Skin">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>


        <div class="weapon-card-image">
            <div id="loading-${weapon.weapon_name}" class="loading-spinner">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
            <img src="${weapon.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${escapeHtml(cleanDisplayText(weapon.paint_name))}" id="img-${weapon.weapon_name}">
        </div>

        <div class="weapon-card-info text-center">
            <p class="weapon-skin-title m-0" id="skin-title-${weapon.weapon_name}"></p>
            <p class="weapon-paint-title m-0" id="weapon-title-${weapon.weapon_name}">${escapeHtml(cleanDisplayText(weapon.paint_name))}</p>
            
            <div class="mt-3">
                <button type="button" onclick="event.preventDefault(); event.stopPropagation(); showSkins('${weapon.weapon_name}')" class="btn btn-primary w-100" id="show-${weapon.weapon_name}-skins-btn">
                    <i class="fas fa-magic me-1"></i> ${escapeHtml(langObject.changeSkin || "")}
                </button>
            </div>
        </div>
    </div>
    `

    document.getElementById("skinsContainer").appendChild(card)

    if (weapon.both_teams) {
        getWeaponSkins("guns", weapon.weapon_defindex)
    }
}

window.changeKnifeSkinTemplate = (knife, langObject) => {
    let card = document.createElement("div")
    card.classList.add("weapon-card-wrapper")

    getWeaponSkins("knives", knife.weapon_defindex)

    card.innerHTML = `
    <div class="weapon-card rarity-gold" id="${knife.weapon_name}">
        <div class="weapon-card-actions">
            <button type="button" id="reset-${knife.weapon_name}" onclick="event.preventDefault(); event.stopPropagation(); resetSkin(${knife.weapon_defindex})" class="revert" title="Reset Skin">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>



        <div class="weapon-card-image">
            <div id="loading-${knife.weapon_name}" class="loading-spinner">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
            <img src="${knife.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${knife.image}" id="img-${knife.weapon_name}">
        </div>

        <div class="weapon-card-info text-center">
            <p class="weapon-skin-title m-0" id="skin-title-${knife.weapon_name}"></p>
            <p class="weapon-paint-title m-0" id="weapon-title-${knife.weapon_name}">${escapeHtml(cleanDisplayText(knife.paint_name))}</p>
            
            <div class="mt-3">
                <button type="button" onclick="event.preventDefault(); event.stopPropagation(); showSkins('${knife.weapon_name}', true)" class="btn btn-primary w-100">
                    <i class="fas fa-magic me-1"></i> ${escapeHtml(langObject.changeSkin || "")}
                </button>
            </div>
        </div>
    </div>
    `

    document.getElementById("skinsContainer").appendChild(card)
}

function getRarityClass(color) {
    const rarities = {
        '#b0c3d9': 'rarity-common',
        '#5e98d9': 'rarity-uncommon',
        '#4b69ff': 'rarity-rare',
        '#8847ff': 'rarity-mythical',
        '#d32ce6': 'rarity-legendary',
        '#eb4b4b': 'rarity-ancient',
        '#e4ae39': 'rarity-gold',
        '#caab05': 'rarity-gold', // for knives
    };
    return rarities[color] || 'rarity-common';
}

window.changeSkinCard = (weapon, selectedSkin) => {
    if (!weapon || !selectedSkin) {
        return
    }

    const allSkinSources = [
        ...(window.skinsObject || []),
        ...(window.normalizedGlovesObject || [])
    ];

    allSkinSources.forEach(skinWeapon => {
        const skinWeaponId = weaponIds[skinWeapon.weapon?.id ?? skinWeapon.weapon_name] ?? Number(skinWeapon.weapon_defindex ?? 0)
        const skinPaintId = Number(skinWeapon.paint_index ?? skinWeapon.paint ?? 0)
        const weaponCategory = skinWeapon.category?.id || ""
        const rarityColor = skinWeapon.rarity?.color || "#5e98d9"
        const patternName = cleanDisplayText(
            skinWeapon.pattern?.name || (skinWeapon.paint_name ? skinWeapon.paint_name.split("|").slice(1).join("|").trim() : "Default") || "Default"
        )

        if (skinWeaponId == weapon.weapon_defindex && skinPaintId == selectedSkin.weapon_paint_id) {

            const finalRarityColor = (weaponCategory == "sfui_invpanel_filter_melee" || weaponCategory == "sfui_invpanel_filter_gloves")
                ? "#caab05"
                : rarityColor

            const weaponCard = document.getElementById(weapon.weapon_name);
            if (!weaponCard) return

            // Remove previous rarity classes
            weaponCard.classList.remove('rarity-common', 'rarity-uncommon', 'rarity-rare', 'rarity-mythical', 'rarity-legendary', 'rarity-ancient', 'rarity-gold');

            // Add new rarity class
            const rarityClass = getRarityClass(finalRarityColor);
            weaponCard.classList.add(rarityClass);

            // Update CSS variable specifically for the glow
            weaponCard.style.setProperty('--rarity-color', `var(--${rarityClass})`);

            const weaponImg = document.getElementById(`img-${weapon.weapon_name}`)
            if (weaponImg) {
                weaponImg.src = skinWeapon.image;
            }

            const skinTitle = document.getElementById(`skin-title-${weapon.weapon_name}`);
            if (!skinTitle) return
            skinTitle.textContent = patternName + (skinWeapon.phase != undefined ? ` (${skinWeapon.phase})` : "");
        }
    })
}

window.knivesTemplate = (knife, langObject) => {
    let card = document.createElement("div")
    card.classList.add("col-6", "col-sm-4", "col-md-3", "p-2", "align-self-center")

    card.innerHTML = `
    <div class="weapon-card rarity-gold" id="${knife.weapon_name}">


        <div class="weapon-card-image" onclick="changeKnife(\'${knife.weapon_name}\')">
            <div id="loading-${knife.weapon_name}" class="loading-spinner">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
            <img src="${knife.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${escapeHtml(cleanDisplayText(knife.paint_name))}">
        </div>
        
        <div class="weapon-card-info text-center">
            <p class="weapon-skin-title m-0" id="skin-title-${knife.weapon_name}">Default</p>
            <p class="weapon-paint-title m-0">${escapeHtml(cleanDisplayText(knife.paint_name))}</p>
            
            <div class="mt-3">
                <button onclick="showSkins(\'${knife.weapon_name}\', true)" class="btn btn-primary w-100">
                    <i class="fas fa-magic me-1"></i> ${escapeHtml(langObject.changeSkin || "")}
                </button>
            </div>
        </div>
    </div>
    `

    document.getElementById("skinsContainer").appendChild(card)
}

window.glovesTemplate = (gloves, langObject) => {
    let card = document.createElement("div")
    card.classList.add("weapon-card-wrapper")

    card.innerHTML = `
    <div class="weapon-card rarity-gold" id="${gloves.weapon_name}">


        <div class="weapon-card-image">
            <div id="loading-${gloves.weapon_name}" class="loading-spinner">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
            <img src="${gloves.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${escapeHtml(cleanDisplayText(gloves.paint_name))}" style="object-fit: contain; aspect-ratio: 512 / 384;">
        </div>

        <div class="weapon-card-info text-center">
            <p class="weapon-skin-title m-0" id="skin-title-${gloves.weapon_name}">Default</p>
            <p class="weapon-paint-title m-0">${escapeHtml(cleanDisplayText(gloves.paint_name))}</p>
            
            <div class="mt-3">
                <button onclick="showSkins(\'${gloves.weapon_name}\', true)" class="btn btn-primary w-100">
                    <i class="fas fa-magic me-1"></i> ${escapeHtml(langObject.changeSkin || "")}
                </button>
            </div>
        </div>
    </div>
    `

    document.getElementById("skinsContainer").appendChild(card)

    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
}

window.changeGlovesSkinTemplate = (gloves, langObject) => {
    let card = document.createElement("div")
    card.classList.add("weapon-card-wrapper")

    getWeaponSkins("gloves", gloves.weapon_defindex)

    card.innerHTML = `
    <div class="weapon-card rarity-gold" id="${gloves.weapon_name}">
        <div class="weapon-card-actions">
            <button id="reset-${gloves.weapon_name}" onclick="resetSkin(${gloves.weapon_defindex})" class="revert" title="Reset Skin">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>



        <div class="weapon-card-image">
            <div id="loading-${gloves.weapon_name}" class="loading-spinner">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
            <img src="${gloves.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${gloves.image}" id="img-${gloves.weapon_name}" style="object-fit: contain; aspect-ratio: 512 / 384;">
        </div>

        <div class="weapon-card-info text-center">
            <p class="weapon-skin-title m-0" id="skin-title-${gloves.weapon_name}"></p>
            <p class="weapon-paint-title m-0" id="weapon-title-${gloves.weapon_name}">${escapeHtml(cleanDisplayText(gloves.paint_name))}</p>
            
            <div class="mt-3">
                <button onclick="showSkins(\'${gloves.weapon_name}\', true)" class="btn btn-primary w-100">
                    <i class="fas fa-magic me-1"></i> ${escapeHtml(langObject.changeSkin || "")}
                </button>
            </div>
        </div>
    </div>
    `

    document.getElementById("skinsContainer").appendChild(card)
}

window.isEllipsisActive = (element) => {
    const style = window.getComputedStyle(element);
    return (
        style.overflow === "hidden" &&
        style.whiteSpace === "nowrap" &&
        style.textOverflow === "ellipsis" &&
        element.scrollWidth > element.clientWidth
    );
}

window.showAgents = (type) => {
    let team = {
        "ct": 3,
        "t": 2
    }

    document.getElementById("skinsContainer").innerHTML = ""

    agentsObject.forEach(element => {
        if (element.team == team[type]) {
            let rarities = {
                "#b0c3d9": "common",
                "#5e98d9": "uncommon",
                "#4b69ff": "rare",
                "#8847ff": "mythical",
                "#d32ce6": "legendary",
                "#eb4b4b": "ancient",
                "#e4ae39": "contraband"
            }

            let bgColor = "rarity-uncommon"
            let phase = ""
            let active = ""
            let steamid = (typeof getCurrentUserId === "function" ? (getCurrentUserId() || "") : ((window.user && (window.user.id || window.user.steamid)) || ""))
            const selectedAgentModel = (type === "ct" ? selectedAgents.agent_ct : selectedAgents.agent_t)
            const normalizedSelectedAgent = (selectedAgentModel === null || selectedAgentModel === undefined || selectedAgentModel === "") ? "null" : String(selectedAgentModel)
            const normalizedCardModel = (element.model === null || element.model === undefined || element.model === "") ? "null" : String(element.model)
            const agentImage = element.image || "/images/awesome/awesome_logo.png"

            // Make outline if this skin is selected
            if (normalizedSelectedAgent === normalizedCardModel) {
                active = "active-card"
            }

            let card = document.createElement("div")
            card.classList.add("weapon-card-wrapper")

            card.innerHTML = `
                <div onclick="changeAgent(\'${steamid}\', \'${element.model}\', \'${type}\')" id="agent-${element.model}" class="weapon-card ${active} rarity-uncommon pb-2">
                    <div class="weapon-card-image">
                        <div id="loading-${element.model}" class="loading-spinner">
                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                        </div>
                        <img src="${agentImage}" class="weapon-img contrast-reset agent-img" loading="lazy" decoding="async" alt="${escapeHtml(element.agent_name)}" onerror="this.onerror=null;this.src='/images/awesome/awesome_logo.png';">
                    </div>
                    
                    <div class="weapon-card-info text-center">
                        <h5 class="weapon-skin-title" id="agent-${element.model}-name">
                            ${escapeHtml(element.agent_name)}
                        </h5>
                    </div>
                </div>
            `

            document.getElementById("skinsContainer").appendChild(card)

            // Show full agent name in tooltip if text overflows
            let agent = document.getElementById(`agent-${element.model}`)
            let agentName = document.getElementById(`agent-${element.model}-name`)

            if (isEllipsisActive(agentName)) {
                agent.setAttribute("data-bs-toggle", "tooltip")
                agent.setAttribute("data-bs-placement", "bottom")
            }

            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
            const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
        }
    });
}

window.showMusicKits = () => {
    document.getElementById("skinsContainer").innerHTML = ""

    musicObject.forEach(element => {
        if (element.id) {
            let bgColor = "rarity-uncommon"
            let active = ""
            let steamid = (typeof getCurrentUserId === "function" ? (getCurrentUserId() || "") : ((window.user && (window.user.id || window.user.steamid)) || ""))
            let music_id = String(element.id)

            if (music_id == selectedMusicKit.music_id) {
                active = "active-card"
            }

            let card = document.createElement("div")
            card.classList.add("weapon-card-wrapper")

            card.innerHTML = `
                <div onclick="changeMusic(\'${steamid}\', \'${music_id}\')" id="music-${music_id}" class="weapon-card rarity-rare ${active} pb-2">
                    <div class="weapon-card-image">
                        <div id="loading-${music_id}" class="loading-spinner">
                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                        </div>
                        <img src="${element.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt=" ">
                    </div>
                    
                    <div class="weapon-card-info text-center">
                        <h5 class="weapon-skin-title" id="music-${music_id}-name">
                            ${escapeHtml(String(element.name || "").replace(/^Music Kit\s*\|\s*/i, ""))}
                        </h5>
                    </div>
                </div>
            `

            document.getElementById("skinsContainer").appendChild(card)

            // Show full music kit name in tooltip if text overflows
            let musicKit = document.getElementById(`music-${music_id}`)
            let musicKitName = document.getElementById(`music-${music_id}-name`)

            if (isEllipsisActive(musicKitName)) {
                musicKit.setAttribute("data-bs-toggle", "tooltip")
                musicKit.setAttribute("data-bs-placement", "bottom")
            }

            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
            const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
        }
    });

}

window.getAccessoryWeaponOptions = () => {
    const excluded = new Set([
        "sfui_invpanel_filter_melee",
        "sfui_invpanel_filter_gloves",
        "csgo_inventory_weapon_category_utility"
    ])

    return (window.defaultsObject || [])
        .filter(weapon => weapon && !excluded.has(weapon.weapon_type))
        .map(weapon => ({
            id: Number(weapon.weapon_defindex),
            name: weapon.paint_name || weapon.weapon_name,
            key: weapon.weapon_name
        }))
}

window.showKeychains = () => {
    const container = document.getElementById("skinsContainer")
    const options = getAccessoryWeaponOptions()
    const selectedWeapon = Number(window.selectedAccessoryWeapon || (options[0] ? options[0].id : 0))

    if (!selectedWeapon) {
        container.innerHTML = `<div class="text-center text-light py-5">No eligible weapons found.</div>`
        return
    }

    window.selectedAccessoryWeapon = selectedWeapon
    const selectedKeychainByWeapon = {}
    ;(window.selectedKeychains || []).forEach(item => {
        selectedKeychainByWeapon[Number(item.weapon_defindex)] = String(item.keychain_id)
    })
    const activeKeychain = selectedKeychainByWeapon[selectedWeapon] || ""

    const weaponOptionsHtml = options
        .map(opt => `<option value="${opt.id}" ${opt.id === selectedWeapon ? "selected" : ""}>${escapeHtml(opt.name)}</option>`)
        .join("")

    const cardsHtml = (window.keychainsObject || []).map(item => {
        const id = String(item.id)
        const active = id === activeKeychain ? "active-card" : ""
        return `
            <div class="weapon-card-wrapper">
                <div onclick="changeKeychain(${selectedWeapon}, '${id}')" id="keychain-${id}" class="weapon-card rarity-rare ${active} pb-2">
                    <div class="weapon-card-image">
                        <div id="loading-keychain-${id}" class="loading-spinner">
                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                        </div>
                        <img src="${item.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${escapeHtml(item.name)}">
                    </div>
                    <div class="weapon-card-info text-center">
                        <h5 class="weapon-skin-title">${escapeHtml(item.name)}</h5>
                    </div>
                </div>
            </div>
        `
    }).join("")

    container.innerHTML = `
        <div class="accessory-toolbar grid-span-all mb-4">
            <label class="text-secondary small d-block">Weapon for Keychain</label>
            <select class="form-select" id="accessoryWeaponSelectKeychain">${weaponOptionsHtml}</select>
        </div>
        ${cardsHtml}
    `

    const selector = document.getElementById("accessoryWeaponSelectKeychain")
    selector.addEventListener("change", () => {
        window.selectedAccessoryWeapon = Number(selector.value)
        showKeychains()
    })
}

window.showStickers = () => {
    const container = document.getElementById("skinsContainer")
    if ((!Array.isArray(window.stickersObject) || window.stickersObject.length === 0) && typeof window.ensureStickerData === "function") {
        container.innerHTML = `<div class="text-center text-light py-5">Loading stickers...</div>`
        window.ensureStickerData().then(() => window.showStickers())
        return
    }

    const options = getAccessoryWeaponOptions()
    const selectedWeapon = Number(window.selectedAccessoryWeapon || (options[0] ? options[0].id : 0))
    const selectedSlot = Number(window.selectedStickerSlot || 0)

    if (!selectedWeapon) {
        container.innerHTML = `<div class="text-center text-light py-5">No eligible weapons found.</div>`
        return
    }

    window.selectedAccessoryWeapon = selectedWeapon
    window.selectedStickerSlot = selectedSlot

    const selectedStickerByWeaponSlot = {}
    ;(window.selectedStickers || []).forEach(item => {
        selectedStickerByWeaponSlot[`${Number(item.weapon_defindex)}-${Number(item.slot)}`] = String(item.sticker_id)
    })
    const activeSticker = selectedStickerByWeaponSlot[`${selectedWeapon}-${selectedSlot}`] || ""

    const weaponOptionsHtml = options
        .map(opt => `<option value="${opt.id}" ${opt.id === selectedWeapon ? "selected" : ""}>${escapeHtml(opt.name)}</option>`)
        .join("")

    const slotsHtml = [0, 1, 2, 3, 4].map(slot => {
        const label = slot === 0 ? "All" : `Slot ${slot}`
        const active = slot === selectedSlot ? "btn-primary" : "btn-outline-light"
        return `<button type="button" class="btn ${active}" data-slot="${slot}">${label}</button>`
    }).join("")

    const cardsHtml = (window.stickersObject || []).map(item => {
        const id = String(item.id)
        const active = id === activeSticker ? "active-card" : ""
        return `
            <div class="weapon-card-wrapper">
                <div onclick="changeSticker(${selectedWeapon}, ${selectedSlot}, '${id}')" id="sticker-${id}" class="weapon-card rarity-uncommon ${active} pb-2">
                    <div class="weapon-card-image">
                        <div id="loading-sticker-${id}" class="loading-spinner">
                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                        </div>
                        <img src="${item.image}" class="weapon-img contrast-reset" loading="lazy" decoding="async" alt="${escapeHtml(item.name)}">
                    </div>
                    <div class="weapon-card-info text-center">
                        <h5 class="weapon-skin-title">${escapeHtml(item.name)}</h5>
                    </div>
                </div>
            </div>
        `
    }).join("")

    container.innerHTML = `
        <div class="accessory-toolbar grid-span-all mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="text-secondary small d-block">Weapon for Stickers</label>
                    <select class="form-select" id="accessoryWeaponSelectSticker">${weaponOptionsHtml}</select>
                </div>
                <div class="col-md-7">
                    <label class="text-secondary small d-block mb-2">Sticker Slot</label>
                    <div class="d-flex gap-2 flex-wrap align-items-center">
                        <div class="d-flex gap-2 flex-wrap flex-grow-1" id="stickerSlotButtons">${slotsHtml}</div>
                        <button type="button" class="btn btn-sm btn-outline-danger" id="resetStickerSlotBtn"><i class="fas fa-trash me-1"></i> Clear slot</button>
                    </div>
                </div>
            </div>
        </div>
        ${cardsHtml}
    `

    const selector = document.getElementById("accessoryWeaponSelectSticker")
    selector.addEventListener("change", () => {
        window.selectedAccessoryWeapon = Number(selector.value)
        showStickers()
    })

    const slotsContainer = document.getElementById("stickerSlotButtons")
    slotsContainer.querySelectorAll("button[data-slot]").forEach(btn => {
        btn.addEventListener("click", () => {
            window.selectedStickerSlot = Number(btn.getAttribute("data-slot"))
            showStickers()
        })
    })

    const resetBtn = document.getElementById("resetStickerSlotBtn")
    resetBtn.addEventListener("click", () => {
        const slot = Number(window.selectedStickerSlot || 1)
        if (slot < 1) return
        resetSticker(selectedWeapon, slot)
    })
}

if (window.loadoutModuleRegistry) {
    window.loadoutModuleRegistry.register("keychains", {
        render: () => window.showKeychains()
    })
    window.loadoutModuleRegistry.register("stickers", {
        render: () => window.showStickers()
    })
}
