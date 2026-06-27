/**
 * CS2 WeaponPaints Website - PHP Version
 * Main JS - Uses AJAX (fetch) instead of Socket.IO
 */

// AJAX helper to replace socket.emit / socket.on
const api = {
    async post(action, data) {
        const response = await fetch('/api/weapon/' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data),
        });
        let payload = {};
        try {
            payload = await response.json();
        } catch (err) {
            payload = { error: 'Invalid JSON response' };
        }

        payload.__httpStatus = response.status;
        payload.__ok = response.ok;
        return payload;
    }
};

// Event listeners registry (replaces socket.on)
const eventHandlers = {};

function onEvent(eventName, handler) {
    if (!eventHandlers[eventName]) {
        eventHandlers[eventName] = [];
    }
    eventHandlers[eventName].push(handler);
}

function emitEvent(eventName, data) {
    if (eventHandlers[eventName]) {
        eventHandlers[eventName].forEach(fn => fn(data));
    }
}

// Socket-compatible emit wrapper
const socket = {
    async emit(action, data) {
        try {
            const result = await api.post(action, data);
            // Map action to response event name
            const eventMap = {
                'get-weapon-skins': 'weapon-skins-retrieved',
                'get-team-knives': 'team-knives-retrieved',
                'get-team-gloves': 'team-gloves-retrieved',
                'get-loadout-accessories': 'loadout-accessories-retrieved',
                'change-knife': 'knife-changed',
                'change-gloves': 'gloves-changed',
                'revert-equipped-gloves': 'reverted-equipped-gloves',
                'change-skin': 'skin-changed',
                'change-agent': 'agent-changed',
                'change-music': 'music-changed',
                'change-keychain': 'keychain-changed',
                'change-sticker': 'sticker-changed',
                'reset-sticker': 'sticker-reset',
                'unequip-knife': 'knife-unequipped',
                'unequip-gloves': 'gloves-unequipped',
                'reset-skin': 'skin-reset',
                'change-params': 'params-changed',
            };
            if (!result.__ok && result.error) {
                console.error('API error response:', action, result);
            }
            const responseEvent = eventMap[action];
            if (responseEvent) {
                emitEvent(responseEvent, result);
            }
        } catch (err) {
            console.error('API error:', action, err);
        }
    },
    on(eventName, handler) {
        onEvent(eventName, handler);
    }
};

let currentWeaponId = "";
let currentPaintId = "";
let currentWeaponName = "";
let currentStickerSlot = 1;
let currentAttachmentCategory = "keychains";
let currentModalTeam = 0;
window.currentModalTeam = currentModalTeam;

const repairMojibakeText = (value) => {
    let text = String(value ?? "");
    if (!text) return text;

    const markerPattern = /(?:[\u00c2\u00c3\u00d0\u00d1\u00e2\ufffd]|[\u0420\u0421][\u0402-\u040f\u0452-\u045f\u00a0-\u00bf]|\u0432\u0098\u2026)/gu;
    const badScore = (input) => (String(input || "").match(markerPattern) || []).length;
    if (badScore(text) === 0) return text.trim();

    const decodeUtf8Bytes = (bytes) => {
        try {
            return new TextDecoder("utf-8", { fatal: true }).decode(Uint8Array.from(bytes));
        } catch (err) {
            return "";
        }
    };
    const decodeLatin1Mojibake = (input) => {
        const chars = Array.from(input);
        if (chars.some((char) => char.charCodeAt(0) > 255)) return "";
        return decodeUtf8Bytes(chars.map((char) => char.charCodeAt(0)));
    };
    const decodeCp1251Mojibake = (input) => {
        try {
            const decoder = new TextDecoder("windows-1251");
            const byteByChar = new Map();
            for (let byte = 0; byte <= 255; byte += 1) {
                byteByChar.set(decoder.decode(Uint8Array.of(byte)), byte);
            }
            const bytes = [];
            for (const char of Array.from(input)) {
                if (!byteByChar.has(char)) return "";
                bytes.push(byteByChar.get(char));
            }
            return decodeUtf8Bytes(bytes);
        } catch (err) {
            return "";
        }
    };
    const pickBetter = (original, candidates) => candidates.reduce((best, candidate) => {
        if (!candidate || badScore(candidate) >= badScore(best)) return best;
        return candidate;
    }, original);

    for (let pass = 0; pass < 3; pass += 1) {
        const repaired = pickBetter(text, [
            decodeLatin1Mojibake(text),
            decodeCp1251Mojibake(text)
        ]);
        if (repaired === text) break;
        text = repaired;
    }

    return text
        .replace(/^\u0432\u0098\u2026\s*/u, "")
        .replace(/\s*\|\s*/g, " | ")
        .replace(/\s{2,}/g, " ")
        .trim();
};
window.repairMojibakeText = repairMojibakeText;

function uiText(key) {
    const isRu = String(window.lang || "en").toLowerCase().startsWith("ru");
    const copy = {
        attachmentsTitle: {
            en: "Keychains & stickers",
            ru: "\u0411\u0440\u0435\u043b\u043a\u0438 \u0438 \u0441\u0442\u0438\u043a\u0435\u0440\u044b"
        },
        keychains: {
            en: "Keychains",
            ru: "\u0411\u0440\u0435\u043b\u043a\u0438"
        },
        stickers: {
            en: "Stickers",
            ru: "\u0421\u0442\u0438\u043a\u0435\u0440\u044b"
        },
        accessoryHint: {
            en: "Pick a category for this skin",
            ru: "\u0412\u044b\u0431\u0435\u0440\u0438 \u0440\u0430\u0437\u0434\u0435\u043b \u0434\u043b\u044f \u044d\u0442\u043e\u0433\u043e \u0441\u043a\u0438\u043d\u0430"
        },
        unsupportedAccessories: {
            en: "Keychains and stickers are available only for regular weapons.",
            ru: "\u0411\u0440\u0435\u043b\u043a\u0438 \u0438 \u0441\u0442\u0438\u043a\u0435\u0440\u044b \u0434\u043e\u0441\u0442\u0443\u043f\u043d\u044b \u0442\u043e\u043b\u044c\u043a\u043e \u0434\u043b\u044f \u043e\u0431\u044b\u0447\u043d\u043e\u0433\u043e \u043e\u0440\u0443\u0436\u0438\u044f."
        },
        searchKeychain: {
            en: "Search keychain...",
            ru: "\u041f\u043e\u0438\u0441\u043a \u0431\u0440\u0435\u043b\u043a\u0430..."
        },
        searchSticker: {
            en: "Search sticker...",
            ru: "\u041f\u043e\u0438\u0441\u043a \u0441\u0442\u0438\u043a\u0435\u0440\u0430..."
        },
        keychainLabel: {
            en: "Keychain",
            ru: "\u0411\u0440\u0435\u043b\u043e\u043a"
        },
        stickerLabel: {
            en: "Sticker",
            ru: "\u0421\u0442\u0438\u043a\u0435\u0440"
        },
        noKeychains: {
            en: "No keychains found.",
            ru: "\u0411\u0440\u0435\u043b\u043a\u0438 \u043d\u0435 \u043d\u0430\u0439\u0434\u0435\u043d\u044b."
        },
        noStickers: {
            en: "No stickers found.",
            ru: "\u0421\u0442\u0438\u043a\u0435\u0440\u044b \u043d\u0435 \u043d\u0430\u0439\u0434\u0435\u043d\u044b."
        },
        loading: {
            en: "Loading...",
            ru: "\u0417\u0430\u0433\u0440\u0443\u0437\u043a\u0430..."
        },
        clearSlot: {
            en: "Clear slot",
            ru: "\u041e\u0447\u0438\u0441\u0442\u0438\u0442\u044c \u0441\u043b\u043e\u0442"
        }
    };

    const item = copy[key];
    if (!item) return key;
    return isRu ? item.ru : item.en;
}

function getCurrentWeaponDefindex() {
    return Number(currentWeaponId || 0);
}

function getCurrentWeaponInternalName() {
    return String(currentWeaponName || "");
}

function getCurrentWeaponDisplayName() {
    const internalName = getCurrentWeaponInternalName();
    const matchingSkin = (window.skinsObject || []).find(item => {
        return String(item.weapon?.id || item.weapon_name || "") === internalName;
    });

    if (matchingSkin && matchingSkin.weapon?.name) {
        return matchingSkin.weapon.name;
    }

    const fallbackWeapon = (window.defaultsObject || []).find(item => item.weapon_name === internalName);
    if (fallbackWeapon && fallbackWeapon.paint_name) {
        return fallbackWeapon.paint_name;
    }

    return internalName.replace(/^weapon_/, "").replaceAll("_", " ").trim();
}

function isAccessorySupportedForCurrentWeapon() {
    const weaponName = getCurrentWeaponInternalName();
    const fallbackWeapon = (window.defaultsObject || []).find(item => item.weapon_name === weaponName);
    const weaponType = fallbackWeapon ? String(fallbackWeapon.weapon_type || "") : "";

    if (weaponType === "sfui_invpanel_filter_melee" || weaponType === "sfui_invpanel_filter_gloves") {
        return false;
    }

    return !weaponName.includes("knife") && !weaponName.includes("gloves");
}

function normalizeAccessoryTeamId(teamId) {
    const normalized = Number(teamId || 0);
    return [0, 2, 3].includes(normalized) ? normalized : 0;
}

function getPreferredAccessoryTeamIds(teamId = 0) {
    const normalized = normalizeAccessoryTeamId(teamId);
    if (normalized === 2 || normalized === 3) {
        return [normalized, 0];
    }
    return [0, 2, 3];
}

function getSelectedKeychainForWeapon(weaponid, teamId = 0) {
    const items = (window.selectedKeychains || []).filter(item => Number(item.weapon_defindex) === Number(weaponid));
    for (const preferredTeamId of getPreferredAccessoryTeamIds(teamId)) {
        const match = items.find(item => normalizeAccessoryTeamId(item.weapon_team) === preferredTeamId);
        if (match) {
            return String(match.keychain_id);
        }
    }
    return "";
}

function getSelectedStickerForWeaponSlot(weaponid, slot, teamId = 0) {
    const items = (window.selectedStickers || []).filter(item => (
        Number(item.weapon_defindex) === Number(weaponid) &&
        Number(item.slot) === Number(slot)
    ));
    for (const preferredTeamId of getPreferredAccessoryTeamIds(teamId)) {
        const match = items.find(item => normalizeAccessoryTeamId(item.weapon_team) === preferredTeamId);
        if (match) {
            return String(match.sticker_id);
        }
    }
    return "";
}

function getKeychainDataById(keychainId) {
    return (window.keychainsObject || []).find(item => String(item.id) === String(keychainId)) || null;
}

function getStickerDataById(stickerId) {
    return (window.stickersObject || []).find(item => String(item.id) === String(stickerId)) || null;
}

function escapeAttributeSelector(value) {
    if (typeof window.CSS !== "undefined" && typeof window.CSS.escape === "function") {
        return window.CSS.escape(String(value));
    }

    return String(value).replace(/\\/g, "\\\\").replace(/"/g, '\\"');
}

function escapeAccessoryText(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function buildAccessorySummaryMarkup(weaponid, teamId = 0) {
    const normalizedWeaponId = Number(weaponid || 0);
    if (!normalizedWeaponId) {
        return "";
    }

    const normalizedTeamId = normalizeAccessoryTeamId(teamId);
    const renderTeamLine = (effectiveTeamId, label = "") => {
        const keychainId = getSelectedKeychainForWeapon(normalizedWeaponId, effectiveTeamId);
        const keychain = keychainId ? getKeychainDataById(keychainId) : null;
        const stickers = [1, 2, 3, 4]
            .map(slot => {
                const stickerId = getSelectedStickerForWeaponSlot(normalizedWeaponId, slot, effectiveTeamId);
                const sticker = stickerId ? getStickerDataById(stickerId) : null;
                return sticker ? `S${slot}: ${repairMojibakeText(sticker.name)}` : null;
            })
            .filter(Boolean);

        if (!keychain && stickers.length === 0) {
            return "";
        }

        const parts = [];
        if (keychain) {
            parts.push(repairMojibakeText(keychain.name));
        }
        if (stickers.length > 0) {
            parts.push(stickers.join(", "));
        }

        const summary = parts.join(" \u2022 ");
        return `<span class="weapon-accessory-pill" title="${escapeAccessoryText(summary)}">${label ? `<strong>${label}</strong>` : ""}${escapeAccessoryText(summary)}</span>`;
    };

    const summaryItems = [];
    if (normalizedTeamId === 2 || normalizedTeamId === 3) {
        const directMarkup = renderTeamLine(normalizedTeamId);
        if (directMarkup) summaryItems.push(directMarkup);
    } else {
        const allMarkup = renderTeamLine(0);
        const tMarkup = renderTeamLine(2, "T");
        const ctMarkup = renderTeamLine(3, "CT");
        if (allMarkup) summaryItems.push(allMarkup);
        if (tMarkup) summaryItems.push(tMarkup);
        if (ctMarkup) summaryItems.push(ctMarkup);
    }

    if (summaryItems.length === 0) {
        return "";
    }

    return `<div class="weapon-accessory-summary">${summaryItems.join("")}</div>`;
}

function buildAccessoryLayerMarkup(weaponid, weaponName = "", teamId = 0) {
    const normalizedWeaponId = Number(weaponid || 0);
    if (!normalizedWeaponId) {
        return "";
    }

    const fallbackWeapon = weaponName
        ? (window.defaultsObject || []).find(item => item.weapon_name === weaponName)
        : null;
    const weaponType = fallbackWeapon ? String(fallbackWeapon.weapon_type || "") : "";
    const supported = weaponName
        ? weaponType !== "sfui_invpanel_filter_melee" && weaponType !== "sfui_invpanel_filter_gloves" && !weaponName.includes("knife") && !weaponName.includes("gloves")
        : isAccessorySupportedForCurrentWeapon();

    if (!supported) {
        return "";
    }

    const normalizedTeamId = normalizeAccessoryTeamId(teamId);
    const keychainId = getSelectedKeychainForWeapon(normalizedWeaponId, normalizedTeamId);
    const keychain = keychainId ? getKeychainDataById(keychainId) : null;
    const stickers = [1, 2, 3, 4]
        .map(slot => {
            const stickerId = getSelectedStickerForWeaponSlot(normalizedWeaponId, slot, normalizedTeamId);
            const sticker = stickerId ? getStickerDataById(stickerId) : null;
            return sticker ? `<img src="${sticker.image}" class="weapon-sticker weapon-sticker--slot-${slot}" alt="${sticker.name}" loading="lazy">` : "";
        })
        .join("");

    if (!keychain && !stickers) {
        return "";
    }

    return `
        <div class="weapon-attachment-layer">
            ${stickers}
            ${keychain ? `<img src="${keychain.image}" class="weapon-keychain" alt="${keychain.name}" loading="lazy">` : ""}
        </div>
    `;
}

function renderModalAccessoryPreview() {
    const preview = document.querySelector(".modal-skin-preview");
    if (!preview) return;

    preview.querySelector(".weapon-attachment-layer--modal")?.remove();
    const layerMarkup = buildAccessoryLayerMarkup(getCurrentWeaponDefindex(), getCurrentWeaponInternalName(), currentModalTeam);
    if (!layerMarkup) return;

    preview.insertAdjacentHTML(
        "beforeend",
        layerMarkup.replace('class="weapon-attachment-layer"', 'class="weapon-attachment-layer weapon-attachment-layer--modal"')
    );
}

function refreshWeaponCardAccessoryLayer(weaponid) {
    const normalizedWeaponId = Number(weaponid || 0);
    const weaponName = getKeyByValue(weaponIds, normalizedWeaponId);
    if (!weaponName) return;

    const selectorWeaponName = escapeAttributeSelector(weaponName);
    const cards = Array.from(document.querySelectorAll(`.skin-picker-card[data-weapon-name="${selectorWeaponName}"]`));
    const primaryCard = document.getElementById(weaponName);
    if (primaryCard) {
        cards.push(primaryCard);
    }
    if (!cards.length) return;
    cards.forEach(card => {
        const imageWrap = card.querySelector(".weapon-card-image");
        const infoWrap = card.querySelector(".weapon-card-info");
        if (!imageWrap) return;

        imageWrap.querySelector(".weapon-attachment-layer")?.remove();
        infoWrap?.querySelector(".weapon-accessory-summary")?.remove();
        imageWrap.insertAdjacentHTML("beforeend", buildAccessoryLayerMarkup(normalizedWeaponId, weaponName, 0));
        infoWrap?.insertAdjacentHTML("beforeend", buildAccessorySummaryMarkup(normalizedWeaponId, 0));
    });
}

function refreshAllWeaponCardAccessories() {
    const weaponIdsWithAccessories = new Set([
        ...(window.selectedKeychains || []).map(item => Number(item.weapon_defindex)),
        ...(window.selectedStickers || []).map(item => Number(item.weapon_defindex))
    ]);

    weaponIdsWithAccessories.forEach(weaponid => refreshWeaponCardAccessoryLayer(weaponid));
}

function getModalSearchValue(inputId) {
    const input = document.getElementById(inputId);
    return input ? String(input.value || "") : "";
}

function filterAccessoryItems(items, query, field = "name") {
    const normalizedQuery = String(query || "").trim().toLowerCase();
    if (!normalizedQuery) {
        return items;
    }

    return items.filter(item => String(item?.[field] || "").toLowerCase().includes(normalizedQuery));
}

function renderModalKeychainCards() {
    const container = document.getElementById("modalAttachmentWorkspace");
    if (!container) return;

    const weaponid = getCurrentWeaponDefindex();
    const activeKeychainId = getSelectedKeychainForWeapon(weaponid, currentModalTeam);
    const filtered = filterAccessoryItems(window.keychainsObject || [], getModalSearchValue("modalAttachmentSearch"));

    const cards = filtered.slice(0, 80).map(item => {
        const id = String(item.id);
        const active = id === activeKeychainId ? "active-card" : "";
        return `
            <button type="button" class="modal-attachment-card weapon-card rarity-rare ${active}" onclick="changeKeychain(${weaponid}, '${id}')">
                <div class="weapon-card-image modal-attachment-image">
                    <div id="loading-keychain-${id}" class="loading-spinner">
                        <i class="fa-solid fa-circle-notch fa-spin"></i>
                    </div>
                    <img src="${item.image}" class="weapon-img" loading="lazy" alt="${item.name}">
                </div>
                <div class="weapon-card-info">
                    <span class="weapon-card-subtitle">${uiText("keychainLabel")}</span>
                    <h6 class="weapon-skin-title">${item.name}</h6>
                </div>
            </button>
        `;
    }).join("");

    container.innerHTML = `
        <div class="modal-attachment-section">
            <div class="modal-attachment-section-head">
                <h6 class="m-0">${uiText("keychains")}</h6>
                <input id="modalAttachmentSearch" class="form-control modal-attachment-search" type="search" placeholder="${uiText("searchKeychain")}" oninput="renderCurrentAttachmentCategory()">
            </div>
            <div class="modal-attachment-grid">${cards || `<div class="modal-empty-state">${uiText("noKeychains")}</div>`}</div>
        </div>
    `;
}

function renderModalStickerCards() {
    const container = document.getElementById("modalAttachmentWorkspace");
    if (!container) return;

    if ((!Array.isArray(window.stickersObject) || window.stickersObject.length === 0) && typeof window.ensureStickerData === "function") {
        container.innerHTML = `<div class="modal-attachment-section"><div class="modal-empty-state">${uiText("loading")}</div></div>`;
        window.ensureStickerData().then(() => renderModalStickerCards());
        return;
    }

    const weaponid = getCurrentWeaponDefindex();
    const slot = Number(currentStickerSlot || 1);
    const activeStickerId = getSelectedStickerForWeaponSlot(weaponid, slot, currentModalTeam);
    const filtered = filterAccessoryItems(window.stickersObject || [], getModalSearchValue("modalAttachmentSearch"));

    const cards = filtered.slice(0, 120).map(item => {
        const id = String(item.id);
        const active = id === activeStickerId ? "active-card" : "";
        return `
            <button type="button" class="modal-attachment-card weapon-card rarity-uncommon ${active}" onclick="changeSticker(${weaponid}, ${slot}, '${id}')">
                <div class="weapon-card-image modal-attachment-image">
                    <div id="loading-sticker-${id}" class="loading-spinner">
                        <i class="fa-solid fa-circle-notch fa-spin"></i>
                    </div>
                    <img src="${item.image}" class="weapon-img" loading="lazy" alt="${item.name}">
                </div>
                <div class="weapon-card-info">
                    <span class="weapon-card-subtitle">${uiText("stickerLabel")}</span>
                    <h6 class="weapon-skin-title">${item.name}</h6>
                </div>
            </button>
        `;
    }).join("");

    container.innerHTML = `
        <div class="modal-attachment-section">
            <div class="modal-sticker-controls">
                <div class="modal-attachment-section-head">
                    <h6 class="m-0">${uiText("stickers")}</h6>
                    <input id="modalAttachmentSearch" class="form-control modal-attachment-search" type="search" placeholder="${uiText("searchSticker")}" oninput="renderCurrentAttachmentCategory()">
                </div>
                <div class="modal-sticker-slots">
                    <button type="button" class="modal-slot-btn ${slot === 1 ? "active" : ""}" data-sticker-slot="1" onclick="setModalStickerSlot(1)">Slot 1</button>
                    <button type="button" class="modal-slot-btn ${slot === 2 ? "active" : ""}" data-sticker-slot="2" onclick="setModalStickerSlot(2)">Slot 2</button>
                    <button type="button" class="modal-slot-btn ${slot === 3 ? "active" : ""}" data-sticker-slot="3" onclick="setModalStickerSlot(3)">Slot 3</button>
                    <button type="button" class="modal-slot-btn ${slot === 4 ? "active" : ""}" data-sticker-slot="4" onclick="setModalStickerSlot(4)">Slot 4</button>
                    <button type="button" class="modal-slot-btn modal-slot-btn-clear" onclick="clearCurrentStickerSlot()">${uiText("clearSlot")}</button>
                </div>
            </div>
            <div class="modal-attachment-grid">${cards || `<div class="modal-empty-state">${uiText("noStickers")}</div>`}</div>
        </div>
    `;
}

function renderModalAttachments() {
    const supported = isAccessorySupportedForCurrentWeapon();
    const unsupportedEl = document.getElementById("modalAccessoryUnsupported");
    const contentEl = document.getElementById("modalAttachmentWorkspace");
    const titleLabel = document.getElementById("modalAttachmentSidebarTitle");
    const hintLabel = document.getElementById("modalAttachmentSidebarHint");
    const keychainsBtn = document.getElementById("modalAttachmentBtnKeychains");
    const stickersBtn = document.getElementById("modalAttachmentBtnStickers");

    if (titleLabel) titleLabel.textContent = uiText("attachmentsTitle");
    if (hintLabel) hintLabel.textContent = uiText("accessoryHint");
    if (keychainsBtn) keychainsBtn.textContent = uiText("keychains");
    if (stickersBtn) stickersBtn.textContent = uiText("stickers");
    if (unsupportedEl) unsupportedEl.textContent = uiText("unsupportedAccessories");

    if (!unsupportedEl || !contentEl) return;

    if (!supported) {
        unsupportedEl.style.display = "block";
        contentEl.style.display = "none";
        return;
    }

    unsupportedEl.style.display = "none";
    contentEl.style.display = "block";

    document.querySelectorAll("[data-attachment-category]").forEach(button => {
        button.classList.toggle("active", button.getAttribute("data-attachment-category") === currentAttachmentCategory);
    });

    renderCurrentAttachmentCategory();
}

function renderCurrentAttachmentCategory() {
    if (currentAttachmentCategory === "stickers") {
        renderModalStickerCards();
        return;
    }
    renderModalKeychainCards();
}

function switchAttachmentCategory(categoryName) {
    currentAttachmentCategory = categoryName;
    renderModalAttachments();
}

function updateModalTeamButtons() {
    const switchEl = document.getElementById("modalTeamSwitch");
    if (switchEl) {
        switchEl.classList.remove("team-all", "team-t", "team-ct");
        switchEl.classList.add(Number(currentModalTeam) === 2 ? "team-t" : Number(currentModalTeam) === 3 ? "team-ct" : "team-all");
    }

    document.querySelectorAll("[data-modal-team]").forEach(button => {
        button.classList.toggle("active", Number(button.getAttribute("data-modal-team")) === Number(currentModalTeam));
    });
}

window.setModalTeam = (teamId) => {
    currentModalTeam = Number(teamId || 0);
    window.currentModalTeam = currentModalTeam;
    updateModalTeamButtons();
    renderCurrentAttachmentCategory();
    renderModalAccessoryPreview();
}

window.setModalStickerSlot = (slot) => {
    currentStickerSlot = Number(slot);
    renderModalStickerCards();
}

window.clearCurrentStickerSlot = () => {
    resetSticker(getCurrentWeaponDefindex(), Number(currentStickerSlot || 1));
}

window.switchAttachmentCategory = switchAttachmentCategory;
window.renderModalAttachments = renderModalAttachments;
window.renderModalKeychainCards = renderModalKeychainCards;
window.renderModalStickerCards = renderModalStickerCards;
window.renderCurrentAttachmentCategory = renderCurrentAttachmentCategory;
window.renderModalAccessoryPreview = renderModalAccessoryPreview;
window.refreshWeaponCardAccessoryLayer = refreshWeaponCardAccessoryLayer;
window.refreshAllWeaponCardAccessories = refreshAllWeaponCardAccessories;

function getKeyByValue(object, value) {
    return Object.keys(object).find(key => object[key] === value);
}

const weaponIds = {
    "weapon_deagle": 1,
    "weapon_elite": 2,
    "weapon_fiveseven": 3,
    "weapon_glock": 4,
    "weapon_ak47": 7,
    "weapon_aug": 8,
    "weapon_awp": 9,
    "weapon_famas": 10,
    "weapon_g3sg1": 11,
    "weapon_galilar": 13,
    "weapon_m249": 14,
    "weapon_m4a1": 16,
    "weapon_m4a4": 16,
    "weapon_mac10": 17,
    "weapon_p90": 19,
    "weapon_mp5sd": 23,
    "weapon_ump45": 24,
    "weapon_xm1014": 25,
    "weapon_bizon": 26,
    "weapon_mag7": 27,
    "weapon_negev": 28,
    "weapon_sawedoff": 29,
    "weapon_tec9": 30,
    "weapon_taser": 31,
    "weapon_hkp2000": 32,
    "weapon_mp7": 33,
    "weapon_mp9": 34,
    "weapon_nova": 35,
    "weapon_p250": 36,
    "weapon_shield": 37,
    "weapon_scar20": 38,
    "weapon_sg556": 39,
    "weapon_ssg08": 40,
    "weapon_knifegg": 41,
    "weapon_knife": 42,
    "weapon_flashbang": 43,
    "weapon_hegrenade": 44,
    "weapon_smokegrenade": 45,
    "weapon_molotov": 46,
    "weapon_decoy": 47,
    "weapon_incgrenade": 48,
    "weapon_c4": 49,
    "weapon_healthshot": 57,
    "weapon_knife_t": 59,
    "weapon_m4a1_silencer": 60,
    "weapon_usp_silencer": 61,
    "weapon_cz75a": 63,
    "weapon_revolver": 64,
    "weapon_tagrenade": 68,
    "weapon_fists": 69,
    "weapon_breachcharge": 70,
    "weapon_tablet": 72,
    "weapon_melee": 74,
    "weapon_axe": 75,
    "weapon_hammer": 76,
    "weapon_spanner": 78,
    "weapon_knife_ghost": 80,
    "weapon_firebomb": 81,
    "weapon_diversion": 82,
    "weapon_frag_grenade": 83,
    "weapon_snowball": 84,
    "weapon_bumpmine": 85,
    "weapon_bayonet": 500,
    "weapon_knife_css": 503,
    "weapon_knife_flip": 505,
    "weapon_knife_gut": 506,
    "weapon_knife_karambit": 507,
    "weapon_knife_m9_bayonet": 508,
    "weapon_knife_tactical": 509,
    "weapon_knife_falchion": 512,
    "weapon_knife_survival_bowie": 514,
    "weapon_knife_butterfly": 515,
    "weapon_knife_push": 516,
    "weapon_knife_cord": 517,
    "weapon_knife_canis": 518,
    "weapon_knife_ursus": 519,
    "weapon_knife_gypsy_jackknife": 520,
    "weapon_knife_outdoor": 521,
    "weapon_knife_stiletto": 522,
    "weapon_knife_widowmaker": 523,
    "weapon_knife_skeleton": 525,
    "weapon_knife_kukri": 526,
    "studded_brokenfang_gloves": 4725,
    "studded_bloodhound_gloves": 5027,
    "t_gloves": 5028,
    "ct_gloves": 5029,
    "sporty_gloves": 5030,
    "slick_gloves": 5031,
    "leather_handwraps": 5032,
    "motorcycle_gloves": 5033,
    "specialist_gloves": 5034,
    "studded_hydra_gloves": 5035
};

const editModal = (img, weaponName, paintName, float, seed, weaponId, paintId) => {
    document.getElementById("modalImg").src = img;
    document.getElementById("modalWeapon").innerText = weaponName;
    document.getElementById("modalPaint").innerText = paintName;

    const floatValue = parseFloat(Number(float).toFixed(6));
    document.getElementById("floatSlider").value = floatValue;
    document.getElementById("float").value = floatValue;
    updateFloatText(floatValue);

    document.getElementById("pattern").value = seed;

    currentWeaponName = weaponId;
    currentWeaponId = weaponIds[weaponId];
    currentPaintId = paintId;
    currentStickerSlot = 1;
    currentAttachmentCategory = "keychains";

    const appliedMatches = (window.selectedSkins || []).filter(item =>
        Number(item.weapon_defindex || item.model_idx) === Number(currentWeaponId) &&
        Number(item.weapon_paint_id) === Number(paintId)
    );

    if (appliedMatches.length > 1) {
        const preferredMatch = typeof window.getPreferredSkinSelectionForWeapon === "function"
            ? window.getPreferredSkinSelectionForWeapon(currentWeaponId, appliedMatches)
            : null;
        currentModalTeam = Number(preferredMatch?.weapon_team || 0);
        window.currentModalTeam = currentModalTeam;
    } else if (appliedMatches.length === 1) {
        currentModalTeam = Number(appliedMatches[0].weapon_team || 0);
        window.currentModalTeam = currentModalTeam;
    } else {
        currentModalTeam = 0;
        window.currentModalTeam = currentModalTeam;
    }

    setTimeout(() => {
        updateModalTeamButtons();
        renderModalAttachments();
        renderModalAccessoryPreview();
        if (typeof window.ensureStickerData === "function") {
            window.ensureStickerData().then(() => {
                renderModalAccessoryPreview();
                if (currentAttachmentCategory === "stickers") {
                    renderModalStickerCards();
                }
            });
        }
    }, 0);
};
window.editModal = editModal;

window.openPatternModal = (weaponName) => {
    const weaponId = weaponIds[weaponName];
    const equippedSkin = typeof window.getPreferredSkinSelectionForWeapon === "function"
        ? window.getPreferredSkinSelectionForWeapon(weaponId, window.selectedSkins || [])
        : (window.selectedSkins || []).find(s => s.weapon_defindex == weaponId || s.model_idx == weaponId);

    if (equippedSkin) {
        const skinData = skinsObject.find(s => {
            const sPaintId = Number(s.paint_index ?? s.paint ?? 0);
            const sWeaponId = weaponIds[s.weapon?.id ?? s.weapon_name] ?? Number(s.weapon_defindex ?? 0);
            return sPaintId === Number(equippedSkin.weapon_paint_id) && sWeaponId === weaponId;
        });

        if (skinData) {
            const phase = skinData.phase ? ` (${skinData.phase})` : "";
            const weaponInternalId = skinData.weapon?.id ?? skinData.weapon_name;
            const paintIndex = Number(skinData.paint_index ?? skinData.paint ?? 0);
            const weaponDisplayName = skinData.weapon?.name
                ?? (skinData.paint_name ? skinData.paint_name.split('|')[0].trim() : weaponName);
            const patternName = skinData.pattern?.name
                ?? (skinData.paint_name ? skinData.paint_name.split('|').slice(1).join('|').trim() : 'Default');
            editModal(
                skinData.image,
                weaponDisplayName,
                `${patternName}${phase}`,
                equippedSkin.weapon_wear,
                equippedSkin.weapon_seed,
                weaponInternalId,
                paintIndex
            );

            // Trigger bootstrap modal manually if not triggered via data attributes
            const modalEl = document.getElementById('patternFloat');
            let modal = bootstrap.Modal.getInstance(modalEl);
            if (!modal) {
                modal = new bootstrap.Modal(modalEl);
            }
            modal.show();
        }
    }
};

const changeParams = () => {
    let steamid = (typeof getCurrentUserId === "function") ? getCurrentUserId() : (window.user ? (window.user.id || window.user.steamid || null) : null);
    let weaponid = currentWeaponId;
    let paintid = currentPaintId;
    let float = document.getElementById("float").value;
    let seed = document.getElementById("pattern").value;

    let teamid = Number(currentModalTeam || 0);

    // Check for both paint-id based and weapon-name based checkboxes
    const tCheckbox = document.getElementById(`equip-t-${paintid}`) || document.getElementById(`equip-t-${currentWeaponName}`);
    const ctCheckbox = document.getElementById(`equip-ct-${paintid}`) || document.getElementById(`equip-ct-${currentWeaponName}`);

    if (!steamid) {
        console.error("User not found");
        return;
    }

    if (teamid === 0 && tCheckbox && tCheckbox.checked) {
        teamid = 2;
    } else if (teamid === 0 && ctCheckbox && ctCheckbox.checked) {
        teamid = 3;
    }

    if (teamid === 0 && tCheckbox && ctCheckbox && tCheckbox.checked && ctCheckbox.checked) {
        teamid = 0;
    }

    document.getElementById("modalButton").innerHTML =
        `<div class="spinner-border spinner-border-sm" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>`;

    socket.emit("change-params", { steamid: steamid, weaponid: weaponid, paintid: paintid, teamid: teamid, float: float, seed: seed });
};
window.changeParams = changeParams;

socket.on("params-changed", data => {
    if (!data) return;

    document.getElementById("modalButton").innerHTML = langObject.change;

    if (data.error) {
        if (typeof showSkinToast === "function") {
            showSkinToast(data.error);
        }
        return;
    }

    if (data.float !== undefined) {
        document.getElementById("floatSlider").value = data.float;
        document.getElementById("float").value = data.float;
        updateFloatText(data.float);
    }

    if (data.seed !== undefined) {
        document.getElementById("pattern").value = data.seed;
    }

    const weaponName = getKeyByValue(weaponIds, data.weaponid);

    // Update local storage and global state
    if (typeof sanitizeExclusiveLoadoutSkins === "function" && weaponName) {
        window.selectedSkins = sanitizeExclusiveLoadoutSkins(
            data.playerSkins || [],
            weaponName,
            Number(data.teamid || 0),
            Number(data.paintid || 0)
        );
    } else {
        window.selectedSkins = data.playerSkins || [];
    }
    sessionStorage.setItem("selected_skins", JSON.stringify(window.selectedSkins));
    if (weaponName) {
        changeSkinCard({ weapon_name: weaponName, weapon_defindex: data.weaponid }, { weapon_paint_id: data.paintid });
        if (typeof showSkins === "function" && window.currentSkinType === weaponName) {
            showSkins(weaponName, !!window.currentShowTeams);
        }
    }

    if (typeof showSkinToast === "function") {
        showSkinToast(langObject.skinApplied || "Skin applied successfully!");
    }

    if (typeof renderModalAttachments === "function") {
        renderModalAttachments();
    }
    if (typeof renderModalAccessoryPreview === "function") {
        renderModalAccessoryPreview();
    }
});
