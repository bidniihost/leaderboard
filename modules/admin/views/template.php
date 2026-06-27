<?php
/**
 * Admin template settings page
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e((($templateModuleFocus ?? 'home') === 'leaderboard') ? 'Leaderboard' : 'Modules') ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; }
        .block-item {
            background: var(--btn-secondary-bg);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1rem 1.2rem;
            margin-bottom: 0.6rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            transition: all 0.2s;
            cursor: grab;
        }
        .block-item:hover { background: var(--btn-secondary-hover); border-color: rgba(102, 126, 234, 0.3); }
        .block-item.dragging { opacity: 0.5; border-color: #667eea; }
        .block-item.drag-over { border-top: 3px solid #667eea; }
        .block-icon {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; flex-shrink: 0;
        }
        .block-icon.servers { background: rgba(52, 199, 89, 0.15); color: #34c759; }
        .block-icon.stats { background: rgba(255, 159, 10, 0.15); color: #ff9f0a; }
        .block-icon.info { background: rgba(175, 82, 222, 0.15); color: #af52de; }
        .block-info { flex: 1; }
        .block-name { color: var(--text-color); font-weight: 600; font-size: 0.95rem; }
        .block-desc { color: var(--text-color-muted); font-size: 0.8rem; }
        .block-controls { display: flex; align-items: center; gap: 0.4rem; }
        .block-controls .btn { width: 32px; height: 32px; padding: 0; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-size: 0.8rem; }
        .form-check-input:checked { background-color: #667eea; border-color: #667eea; }
        .drag-handle { color: var(--text-color-muted); cursor: grab; font-size: 1rem; }

        .editor-block {
            background: var(--btn-secondary-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.8rem;
            margin-bottom: 0.6rem;
        }
        .editor-block:hover { border-color: rgba(102, 126, 234, 0.3); }
        .editor-block .block-toolbar { display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.5rem; }
        .editor-block .block-toolbar .btn { width: 28px; height: 28px; padding: 0; display: flex; align-items: center; justify-content: center; border-radius: 7px; font-size: 0.75rem; }
        .editor-block .form-control { background: var(--input-bg) !important; border: 1px solid var(--border-color) !important; color: var(--text-color) !important; font-size: 0.85rem; }
        .editor-block .form-control::placeholder { color: var(--text-color-muted) !important; }
        .editor-block textarea.form-control { min-height: 60px; }
        .add-block-bar { display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 1rem; }
        .add-block-bar .btn { border-radius: 8px; font-size: 0.8rem; padding: 0.3rem 0.7rem; }
        .block-type-badge { font-size: 0.65rem; padding: 0.15rem 0.5rem; border-radius: 5px; }
        .preview-area {
            background: var(--card-bg-color);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 1.5rem;
            min-height: 150px;
        }
        .preview-area h1, .preview-area h2, .preview-area h3 { color: var(--text-color); }
        .preview-area p { color: var(--text-color-muted); }
        .editor-block .form-select {
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
        }
        .home-layout-mount { display: grid; gap: 1rem; margin-top: 1rem; }
        .template-layout-grid { align-items: start; }
        .template-layout-grid > [class*="col-"] {
            width: 100% !important;
            max-width: 100% !important;
            flex: 0 0 100% !important;
        }
        .template-layout-grid .admin-card {
            min-height: 124px;
        }
        .private-modules-nav {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .private-module-link {
            width: 100%;
            border: 1px solid rgba(255,255,255,0.08);
            background: rgba(255,255,255,0.02);
            color: var(--text-color);
            border-radius: 16px;
            padding: 0.95rem 1rem;
            text-align: left;
            transition: all 0.2s ease;
        }
        .private-module-link:hover {
            border-color: rgba(255,255,255,0.16);
            background: rgba(255,255,255,0.04);
        }
        .private-module-link.is-active {
            border-color: rgba(255,255,255,0.14);
            background: linear-gradient(180deg, rgba(255,255,255,0.06), rgba(255,255,255,0.03));
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.04);
        }
        .private-module-link__title {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            font-weight: 700;
            font-size: 0.95rem;
        }
        .private-module-link__title i {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 184, 77, 0.12);
            color: #ffb84d;
        }
        .private-module-link__meta {
            margin-top: 0.4rem;
            color: var(--text-color-muted);
            font-size: 0.82rem;
            line-height: 1.45;
        }
        .private-module-panel,
        .private-module-panel.is-active {
            display: block;
        }
        .private-module-panel__top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .private-module-panel__hint {
            max-width: 320px;
            color: var(--text-color-muted);
            font-size: 0.85rem;
            line-height: 1.5;
        }
        .module-empty-state {
            border: 1px dashed rgba(255,255,255,0.12);
            border-radius: 16px;
            padding: 1.1rem;
            color: var(--text-color-muted);
            font-size: 0.9rem;
        }
        .module-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .module-badges .badge {
            padding: 0.45rem 0.65rem;
            border-radius: 999px;
        }
        .template-module-card {
            cursor: pointer;
        }
        .template-module-card > .d-flex > div > p.text-muted {
            display: none !important;
        }
        .template-module-card .admin-action-btn {
            pointer-events: auto;
        }
        .template-layout-grid .col-lg-8 > .admin-card > .d-flex > .admin-action-btn {
            display: none !important;
        }
        #infoEditorModal,
        #leaderboardSettingsModal,
        #shopSettingsModal {
            z-index: 30000 !important;
            pointer-events: auto !important;
        }
        #infoEditorModal.show,
        #leaderboardSettingsModal.show,
        #infoEditorModal .modal-dialog,
        #leaderboardSettingsModal .modal-dialog,
        #infoEditorModal .modal-content,
        #leaderboardSettingsModal .modal-content,
        #infoEditorModal input,
        #leaderboardSettingsModal input,
        #infoEditorModal textarea,
        #leaderboardSettingsModal textarea,
        #infoEditorModal select,
        #leaderboardSettingsModal select,
        #infoEditorModal button,
        #leaderboardSettingsModal button {
            pointer-events: auto !important;
        }
        .modal-backdrop {
            z-index: 29990 !important;
            background: #000 !important;
        }
        .modal-backdrop.show {
            opacity: 0.42 !important;
        }
        body > #infoEditorModal,
        body > #leaderboardSettingsModal {
            background: transparent !important;
        }
        body > #infoEditorModal.show,
        body > #leaderboardSettingsModal.show {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        body > #infoEditorModal .modal-dialog,
        body > #leaderboardSettingsModal .modal-dialog {
            margin: 1rem !important;
            width: min(100% - 2rem, 980px) !important;
            max-width: 980px !important;
        }
        body > #infoEditorModal .modal-dialog {
            width: min(100% - 2rem, 1160px) !important;
            max-width: 1160px !important;
        }
        body > #infoEditorModal .modal-content,
        body > #leaderboardSettingsModal .modal-content {
            background: #1b1b1f !important;
            color: #f6f6f6 !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            border-radius: 22px !important;
            overflow: hidden !important;
            box-shadow: 0 34px 110px rgba(0, 0, 0, 0.64), inset 0 1px 0 rgba(255, 255, 255, 0.05) !important;
            opacity: 1 !important;
        }
        body > #infoEditorModal .modal-header,
        body > #leaderboardSettingsModal .modal-header {
            padding: 1.15rem 1.25rem !important;
            background: rgba(255, 255, 255, 0.025) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        body > #infoEditorModal .modal-title,
        body > #leaderboardSettingsModal .modal-title {
            color: #fff !important;
            font-size: 1.18rem !important;
            font-weight: 950 !important;
            letter-spacing: -0.03em !important;
        }
        body > #infoEditorModal .modal-body,
        body > #leaderboardSettingsModal .modal-body {
            padding: 1.35rem 1.25rem !important;
        }
        body > #infoEditorModal .modal-footer,
        body > #leaderboardSettingsModal .modal-footer {
            padding: 1rem 1.25rem !important;
            background: rgba(0, 0, 0, 0.16) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
        body > #leaderboardSettingsModal .form-label,
        body > #infoEditorModal .form-label {
            color: #d6d6d6 !important;
            font-size: 0.78rem !important;
            font-weight: 900 !important;
            letter-spacing: 0.02em !important;
            margin-bottom: 0.5rem !important;
        }
        body > #leaderboardSettingsModal .form-control,
        body > #infoEditorModal .form-control {
            min-height: 42px !important;
            border-radius: 12px !important;
            background: rgba(10, 10, 10, 0.46) !important;
            border: 1px solid rgba(255, 255, 255, 0.10) !important;
        }
        body > #leaderboardSettingsModal .form-control:focus,
        body > #infoEditorModal .form-control:focus {
            border-color: rgba(255, 209, 120, 0.42) !important;
            box-shadow: 0 0 0 3px rgba(255, 190, 90, 0.10) !important;
        }
        body > #leaderboardSettingsModal .admin-card {
            background: rgba(10, 10, 10, 0.28) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 16px !important;
            box-shadow: none !important;
        }
        body > #leaderboardSettingsModal .form-check {
            min-height: 36px !important;
            display: flex !important;
            align-items: center !important;
            gap: 0.65rem !important;
            padding-left: 0 !important;
            margin: 0.15rem 0 !important;
        }
        body > #leaderboardSettingsModal .form-check-input {
            float: none !important;
            width: 44px !important;
            height: 24px !important;
            margin: 0 !important;
            background-color: #4a4a4a !important;
            border-color: rgba(255, 255, 255, 0.18) !important;
            box-shadow: none !important;
        }
        body > #leaderboardSettingsModal .form-check-input:checked {
            background-color: #f0c56f !important;
            border-color: #f0c56f !important;
        }
        body > #leaderboardSettingsModal .form-check-label {
            color: #e7e7e7 !important;
            font-weight: 850 !important;
        }
        .leaderboard-settings-modal .form-select,
        .leaderboard-settings-modal .form-control,
        .admin-info-editor-modal .form-select,
        .admin-info-editor-modal .form-control {
            background-color: #151515 !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            color: #f2f2f2 !important;
            box-shadow: none !important;
        }
        .leaderboard-settings-modal .form-select:focus,
        .leaderboard-settings-modal .form-control:focus,
        .admin-info-editor-modal .form-select:focus,
        .admin-info-editor-modal .form-control:focus {
            border-color: rgba(255, 255, 255, 0.24) !important;
        }
        .leaderboard-settings-modal .form-select {
            appearance: none;
            background-image:
                linear-gradient(45deg, transparent 50%, #f2f2f2 50%),
                linear-gradient(135deg, #f2f2f2 50%, transparent 50%) !important;
            background-position:
                calc(100% - 18px) 50%,
                calc(100% - 12px) 50% !important;
            background-size: 6px 6px, 6px 6px !important;
            background-repeat: no-repeat !important;
        }
        .leaderboard-settings-modal select option,
        .admin-info-editor-modal select option {
            background: #151515;
            color: #f2f2f2;
        }
        .leaderboard-settings-modal .enhanced-select-source {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        .admin-select-pills {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 0.5rem;
        }
        .admin-select-pill {
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(8, 8, 8, 0.48);
            color: #d8d8d8;
            border-radius: 12px;
            padding: 0.75rem 0.9rem;
            font-weight: 800;
            transition: 0.18s ease;
        }
        .admin-select-pill:hover,
        .admin-select-pill.is-active {
            background: linear-gradient(135deg, #fff7e6, #e7bd67);
            color: #111;
            border-color: rgba(255, 222, 150, 0.9);
            box-shadow: 0 10px 24px rgba(231, 189, 103, 0.16);
        }
        body > #leaderboardSettingsModal .modal-dialog {
            width: min(100% - 2rem, 1120px) !important;
            max-width: 1120px !important;
        }
        body > #leaderboardSettingsModal .modal-content {
            background:
                radial-gradient(circle at 0% 0%, rgba(255, 196, 92, 0.10), transparent 32%),
                linear-gradient(180deg, #1f1f1f 0%, #151515 100%) !important;
        }
        .leaderboard-settings-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 330px;
            gap: 18px;
        }
        .leaderboard-settings-section {
            border: 1px solid rgba(255, 255, 255, 0.075);
            background: rgba(255, 255, 255, 0.028);
            border-radius: 18px;
            padding: 16px;
        }
        .leaderboard-settings-section + .leaderboard-settings-section {
            margin-top: 14px;
        }
        .leaderboard-settings-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            color: #fff;
            font-weight: 950;
        }
        .leaderboard-settings-title i {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            color: #f0c56f;
            background: rgba(240, 197, 111, 0.12);
        }
        .rank-pack-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }
        .rank-pack-option {
            border: 1px solid rgba(255, 255, 255, 0.10);
            border-radius: 16px;
            padding: 13px;
            background: rgba(8, 8, 8, 0.34);
            color: #f5f5f5;
            cursor: pointer;
            transition: 0.18s ease;
            min-height: 130px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }
        .rank-pack-option:hover,
        .rank-pack-option.is-active {
            border-color: rgba(240, 197, 111, 0.65);
            background: rgba(240, 197, 111, 0.10);
            box-shadow: 0 12px 34px rgba(0, 0, 0, 0.20);
        }
        .rank-pack-option strong {
            display: block;
            margin-bottom: 4px;
        }
        .rank-pack-option > span {
            display: block;
            color: rgba(255,255,255,0.56);
            font-size: 0.78rem;
            line-height: 1.35;
        }
        .rank-pack-preview {
            height: 42px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .rank-pack-preview img {
            max-width: 96px;
            max-height: 42px;
            object-fit: contain;
        }
        .rank-folder-help {
            margin-top: 8px;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(240, 197, 111, 0.08);
            border: 1px solid rgba(240, 197, 111, 0.16);
            color: rgba(255, 242, 214, 0.78);
            font-size: 0.82rem;
            line-height: 1.5;
        }
        .rank-folder-help code {
            color: #ffe0a0;
            background: rgba(0,0,0,0.22);
            border-radius: 6px;
            padding: 2px 5px;
        }
        .leaderboard-modes-card {
            height: 100%;
            border: 1px solid rgba(255,255,255,0.075);
            border-radius: 18px;
            padding: 16px;
            background: linear-gradient(180deg, rgba(255,255,255,0.035), rgba(255,255,255,0.018));
        }
        .leaderboard-modes-card p {
            color: rgba(255,255,255,0.62);
            font-size: 0.84rem;
            line-height: 1.55;
        }
        @media (max-width: 980px) {
            .leaderboard-settings-grid,
            .rank-pack-grid {
                grid-template-columns: 1fr;
            }
        }
        body > #leaderboardSettingsModal .modal-content {
            background:
                radial-gradient(circle at 0% 0%, rgba(255, 255, 255, 0.055), transparent 32%),
                linear-gradient(180deg, #202020 0%, #151515 100%) !important;
        }
        body > #leaderboardSettingsModal .form-control:focus {
            border-color: rgba(255, 255, 255, 0.32) !important;
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.07) !important;
        }
        body > #leaderboardSettingsModal .form-check-input:checked {
            background-color: #f2f2f2 !important;
            border-color: #f2f2f2 !important;
        }
        body > #leaderboardSettingsModal .form-check-input:checked::before {
            background: #101010 !important;
        }
        .admin-select-pill:hover,
        .admin-select-pill.is-active,
        .rank-pack-option:hover,
        .rank-pack-option.is-active {
            background: rgba(255, 255, 255, 0.095) !important;
            color: #fff !important;
            border-color: rgba(255, 255, 255, 0.34) !important;
            box-shadow: 0 14px 34px rgba(0, 0, 0, 0.24) !important;
        }
        .leaderboard-settings-title i {
            color: #f2f2f2 !important;
            background: rgba(255, 255, 255, 0.08) !important;
        }
        .rank-folder-help {
            background: rgba(255, 255, 255, 0.055) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            color: rgba(255, 255, 255, 0.72) !important;
        }
        .rank-folder-help code {
            color: #fff !important;
            background: rgba(0, 0, 0, 0.28) !important;
        }
        .rank-pack-preview .leaderboard-premier-badge {
            --premier-color: #ffd700;
            --premier-bg: #5b4805;
            position: relative;
            width: 5rem;
            min-width: 5rem;
            height: 2rem;
            display: flex;
            flex: none;
            align-items: center;
            justify-content: flex-start;
            overflow: hidden;
            transform: skewX(-11deg);
            transform-origin: center;
            background-color: var(--premier-bg);
            box-shadow: none;
        }
        .rank-pack-preview .leaderboard-premier-badge::before {
            content: "";
            position: absolute;
            width: 39%;
            height: 100%;
            z-index: 0;
            opacity: 0.2;
            left: 6px;
            top: 0;
            background-image: linear-gradient(90deg, var(--premier-color), transparent);
        }
        .rank-pack-preview .leaderboard-premier-badge::after {
            display: none;
        }
        .rank-pack-preview .leaderboard-premier-badge__double-lines,
        .rank-pack-preview .leaderboard-premier-badge__ghost-lines,
        .rank-pack-preview .leaderboard-premier-badge__text {
            position: relative;
            z-index: 1;
        }
        .rank-pack-preview .leaderboard-premier-badge__double-lines {
            display: flex;
            gap: 0.15rem;
            height: 100%;
        }
        .rank-pack-preview .leaderboard-premier-badge__double-line {
            width: 4px;
            height: 100%;
            background-color: var(--premier-color);
            opacity: 0.95;
        }
        .rank-pack-preview .leaderboard-premier-badge__ghost-lines {
            display: flex;
            padding: 1px;
            gap: 0.1rem;
            height: 100%;
            width: 100%;
            border: 1px solid rgb(255 255 255 / 6%);
        }
        .rank-pack-preview .leaderboard-premier-badge__ghost-line {
            position: static;
            height: 100%;
            background-color: var(--premier-color);
            opacity: 0.3;
        }
        .rank-pack-preview .leaderboard-premier-badge__ghost-line.ghost-line-1 { width: 2px; }
        .rank-pack-preview .leaderboard-premier-badge__ghost-line.ghost-line-2 { width: 4px; opacity: 0.1; }
        .rank-pack-preview .leaderboard-premier-badge__ghost-line.ghost-line-3 { width: 8px; opacity: 0.05; }
        .rank-pack-preview .leaderboard-premier-badge__ghost-line.ghost-line-4 { width: 18px; opacity: 0.02; }
        .rank-pack-preview .leaderboard-premier-badge__text {
            position: relative;
            position: absolute;
            left: 0;
            right: 0;
            margin-left: 12px;
            display: flex;
            justify-content: center;
            align-items: baseline;
            gap: 0.1rem;
            color: var(--premier-color);
            font-family: "Stratum2", var(--font-accent), sans-serif;
            font-style: italic;
            font-size: 1.05rem;
            line-height: 1;
            font-weight: 800;
            text-shadow: 1px 1px rgb(0 0 0 / 74%);
            filter: brightness(1.2);
            letter-spacing: -0.02em;
        }
        .rank-pack-preview .leaderboard-premier-badge__text small {
            font-size: 70%;
            margin-bottom: -4px;
        }
        .save-all-container { z-index: 1030 !important; }
        #shopSettingsModal .modal-content {
            background: linear-gradient(180deg, #242424 0%, #171717 100%) !important;
            border: 1px solid rgba(255,255,255,.14) !important;
            border-radius: 20px !important;
            color: #f5f5f5 !important;
            box-shadow: 0 34px 110px rgba(0,0,0,.6) !important;
        }
        #shopSettingsModal .modal-header,
        #shopSettingsModal .modal-footer {
            border-color: rgba(255,255,255,.08) !important;
        }
        #shopSettingsModal .modal-body {
            padding: 1.25rem !important;
        }
        #shopSettingsModal .form-control,
        #shopSettingsModal textarea {
            background: rgba(0,0,0,.28) !important;
            border: 1px solid rgba(255,255,255,.12) !important;
            color: #fff !important;
        }
        .modules-page-list { display: grid; gap: 1rem; }
        .module-row-card {
            width: 100%;
            min-height: 124px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1.25rem;
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 18px;
            padding: 1.15rem;
            background: linear-gradient(180deg, rgba(255,255,255,0.045), rgba(255,255,255,0.02));
            cursor: pointer;
        }
        .module-row-card:hover { border-color: rgba(255,255,255,0.2); background: rgba(255,255,255,0.055); }
        .module-row-main { display: flex; align-items: center; gap: 1rem; min-width: 0; }
        .module-row-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            background: rgba(255,255,255,0.06);
            color: #f4f4f4;
            flex: 0 0 auto;
        }
        .module-row-card h5 { margin: 0 0 .2rem; font-size: 1.1rem; font-weight: 950; }
        .module-row-card p { margin: 0; color: var(--text-color-muted); font-size: .9rem; }
        .module-row-meta { display: flex; flex-wrap: wrap; gap: .45rem; justify-content: flex-end; }
        .module-row-meta .badge { border-radius: 999px; padding: .45rem .65rem; background: rgba(255,255,255,.06) !important; color: rgba(255,255,255,.82) !important; }
    </style>
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="mb-0">
                <i class="<?= e((($templateModuleFocus ?? 'home') === 'leaderboard') ? 'fas fa-trophy me-2' : 'fas fa-palette me-2') ?>"></i>
                <?= e((($templateModuleFocus ?? 'home') === 'leaderboard') ? 'Leaderboard' : 'Modules') ?>
            </h2>
        </div>

        <?php $adminActivePage = $adminActivePage ?? 'home_module'; require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

        <!-- Toast notification -->
        <div class="toast-container">
            <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"><?= e(t('admin.saved')) ?></span></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>

        <?php
        $template = $config['template'] ?? [];
        $defaultBlocks = [
            ['id' => 'servers', 'name' => t('admin.serverList'), 'desc' => t('admin.serverListDesc'), 'icon' => 'servers', 'fa' => 'fas fa-server', 'visible' => false, 'order' => 0],
            ['id' => 'stats', 'name' => t('admin.playerStatistics'), 'desc' => t('admin.playerStatisticsDesc'), 'icon' => 'stats', 'fa' => 'fas fa-chart-bar', 'visible' => false, 'order' => 1],
            ['id' => 'info', 'name' => t('admin.informationBlock'), 'desc' => t('admin.informationBlockDesc'), 'icon' => 'info', 'fa' => 'fas fa-info-circle', 'visible' => false, 'order' => 2],
        ];
        
        $blocks = [];
        foreach ($defaultBlocks as $def) {
            $saved = null;
            foreach (($template['blocks'] ?? []) as $s) {
                if ($s['id'] === $def['id']) { $saved = $s; break; }
            }
            $blocks[] = [
                'id' => $def['id'],
                'name' => $def['name'],
                'desc' => $def['desc'],
                'icon' => $def['icon'],
                'fa' => $def['fa'],
                'visible' => $saved !== null ? !empty($saved['visible']) : $def['visible'],
                'order' => $saved !== null ? (int)$saved['order'] : $def['order'],
            ];
        }
        usort($blocks, function($a, $b) { return $a['order'] - $b['order']; });
        $leaderboardInstalled = function_exists('awesomeLeaderboardInstalled') && awesomeLeaderboardInstalled();
        $leaderboardConfig = function_exists('awesomeLeaderboardConfig') ? awesomeLeaderboardConfig($config) : [];
        $leaderboardModes = function_exists('awesomeLeaderboardModes') ? awesomeLeaderboardModes($config) : [];
        $shopInstalled = function_exists('awesomeShopInstalled') && awesomeShopInstalled();
        $shopConfig = function_exists('awesomeShopConfig') ? awesomeShopConfig($config) : [];
        $punishmentInstalled = is_file(ROOT_DIR . '/modules/punishment/view.php');
        $repairMojibake = static function (string $value): string {
            $convertBytes = static function (string $value, string $targetEncoding): ?string {
                if (function_exists('mb_convert_encoding')) {
                    $fixed = @mb_convert_encoding($value, $targetEncoding, 'UTF-8');
                } elseif (function_exists('iconv')) {
                    $fixed = @iconv('UTF-8', $targetEncoding . '//IGNORE', $value);
                } else {
                    return null;
                }

                return is_string($fixed) && $fixed !== '' && preg_match('//u', $fixed) ? $fixed : null;
            };

            if (preg_match('/[\x{00C2}\x{00C3}\x{00D0}\x{00D1}]/u', $value)) {
                return $convertBytes($value, 'Windows-1252') ?? $convertBytes($value, 'ISO-8859-1') ?? $value;
            }

            $cp1251Marker = '/(?:\x{0420}[\x{00A0}-\x{00BF}\x{0402}-\x{040F}\x{0452}-\x{045F}\x{2013}-\x{2122}]|\x{0421}[\x{00A0}-\x{00BF}\x{0402}-\x{040F}\x{0452}-\x{045F}\x{2013}-\x{2122}])/u';
            if (preg_match($cp1251Marker, $value)) {
                return $convertBytes($value, 'Windows-1251') ?? $value;
            }

            return $value;
        };

        $tt = static function (string $ru, string $en, ?string $uk = null, ?string $pl = null) use ($currentLang, $repairMojibake): string {
            if ($currentLang === 'ru') return $repairMojibake($ru);
            if ($currentLang === 'uk') return $repairMojibake($uk ?? $ru);
            if ($currentLang === 'pl') return $repairMojibake($pl ?? $en);
            return $repairMojibake($en);
        };
        ?>

        <div class="row g-3 mb-3 template-layout-grid">
            <div class="col-lg-4 d-none">
                <div class="admin-card h-100">
                    <div class="admin-card__eyebrow"><?= e((($templateModuleFocus ?? 'home') === 'leaderboard') ? 'Leaderboard' : 'Modules') ?></div>
                    <h5 class="mb-1"><?= e($tt('Сайдбар модулей', 'Modules sidebar', 'Сайдбар модулів', 'Sidebar modulow')) ?></h5>
                    <p class="text-muted mb-3" style="font-size:0.9rem;"><?= e($tt('Главная, лидерборд, магазин и наказания теперь собраны в одном блоке.', 'Home, leaderboard, shop and punishment are grouped in one block now.', 'Головна, лідерборд, магазин і покарання тепер зібрані в одному блоці.', 'Glowna, leaderboard, sklep i kary sa teraz w jednym bloku.')) ?></p>
                    <div class="private-modules-nav">
                        <button type="button" class="private-module-link is-active" data-module-target="homeModulePanel">
                            <div class="private-module-link__title">
                                <i class="fas fa-house"></i>
                                <span><?= e($tt('Главная', 'Home', 'Р"оловна', 'Glowna')) ?></span>
                            </div>
                            <div class="private-module-link__meta"><?= e($tt('Серверы, статистика и инфо-блок.', 'Servers, statistics and info block.', 'Сервери, статистика та інфо-блок.', 'Serwery, statystyki i blok info.')) ?></div>
                        </button>
                        <?php if ($leaderboardInstalled && (($templateModuleFocus ?? 'home') === 'leaderboard')): ?>
                            <button type="button" class="private-module-link" data-module-target="leaderboardModulePanel">
                                <div class="private-module-link__title">
                                    <i class="fas fa-trophy"></i>
                                    <span><?= e($leaderboardConfig['title'] ?? 'Leaderboard') ?></span>
                                </div>
                                <div class="private-module-link__meta"><?= e($tt('Режимов', 'Modes', 'Режимів', 'Trybow')) ?>: <?= count($leaderboardModes) ?></div>
                            </button>
                        <?php endif; ?>
                        <?php if ($shopInstalled): ?>
                            <a href="/<?= e($currentLang) ?>/admin/shop" class="private-module-link">
                                <div class="private-module-link__title">
                                    <i class="fas fa-store"></i>
                                    <span><?= e(awesomeShopLocalizedText($shopConfig['title'] ?? [], $currentLang, 'Shop')) ?></span>
                                </div>
                                <div class="private-module-link__meta"><?= e($tt('Категорий', 'Categories', 'Категорій', 'Kategorii')) ?>: <?= count($shopConfig['categories'] ?? []) ?> В· <?= e($tt('Товаров', 'Products', 'Товарів', 'Produktow')) ?>: <?= count($shopConfig['products'] ?? []) ?></div>
                            </a>
                        <?php endif; ?>
                        <?php if ($punishmentInstalled): ?>
                            <a href="/<?= e($currentLang) ?>/admin/punishment" class="private-module-link">
                                <div class="private-module-link__title">
                                    <i class="fas fa-gavel"></i>
                                    <span>Punishment</span>
                                </div>
                                <div class="private-module-link__meta"><?= e($tt('Баны, муты и платное снятие наказаний.', 'Bans, mutes and paid redemption settings.', 'Бани, мути та платне зняття покарань.', 'Bany, muty i platne zdejmowanie kar.')) ?></div>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if (($templateModuleFocus ?? 'home') !== 'leaderboard'): ?>
            <div class="col-lg-6">
                <div class="admin-card h-100 private-module-panel is-active" id="homeModulePanel">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="admin-card__eyebrow">Home</div>
                            <h5 class="mb-1"><?= e($tt('Главная', 'Home', 'Головна', 'Glowna')) ?></h5>
                            <p class="text-muted mb-0" style="font-size:0.9rem;"><?= e($tt('Здесь остаются блоки главной: серверы, статистика и инфо-блок.', 'This keeps the home page modules: servers, stats and the info block.', 'Тут залишаються блоки головної: сервери, статистика та інфо-блок.', 'Tutaj zostaja moduly strony glownej: serwery, statystyki i blok info.')) ?></p>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="admin-soft-btn" href="/<?= e($currentLang) ?>" target="_blank">
                                <i class="fas fa-up-right-from-square me-2"></i><?= e($tt('Открыть страницу', 'Open page', 'Відкрити сторінку', 'Otworz strone')) ?>
                            </a>
                            <button type="button" class="admin-action-btn" onclick="document.getElementById('homeSettingsPanel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });">
                                <i class="fas fa-sliders me-2"></i><?= e($tt('Настроить', 'Configure', 'Налаштувати', 'Skonfiguruj')) ?>
                            </button>
                        </div>
                    </div>
                    <div id="homeLayoutMount" class="home-layout-mount"></div>
                    <div class="admin-card mt-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="admin-card__eyebrow"><?= e($tt('Платные модули', 'Paid modules', 'Платні модулі', 'Platne moduly')) ?></div>
                        <h5 class="mb-2"><?= e($tt('Модули, которые можно докупить', 'Modules you can add later', 'Модулі, які можна докупити', 'Moduly, ktore mozna dokupic')) ?></h5>
                        <p class="text-muted mb-3" style="font-size:0.9rem;">
                            <?= e($tt(
                                'Платные модули, которые вы можете приобрести за копейки. Если брать паком 3 модуля, стоимость будет на 10% ниже.',
                                'Paid modules you can add later. If you buy a pack of 3 modules, the total price gets a 10% discount.',
                                'Платні модулі, які можна докупити пізніше. Якщо брати пак із 3 модулів, загальна вартість буде на 10% нижча.',
                                'Platne moduly, ktore mozna dodac pozniej. Przy zakupie pakietu 3 modulow laczna cena jest nizsza o 10%.'
                            )) ?>
                        </p>
                        <div class="d-grid gap-3">
                            <div>
                                <div class="admin-card__eyebrow mb-2"><?= e($tt('Уже доступны', 'Available now', 'Вже доступні', 'Dostepne teraz')) ?></div>
                                <div class="module-badges">
                                    <span class="badge text-bg-dark">Leaderboard</span>
                                    <span class="badge text-bg-dark">Punishment</span>
                                    <span class="badge text-bg-dark">Shop</span>
                                    <span class="badge text-bg-dark">Help / Rules</span>
                                </div>
                            </div>
                            <div>
                                <div class="admin-card__eyebrow mb-2"><?= e($tt('В разработке', 'In development', 'У розробці', 'W przygotowaniu')) ?></div>
                                <div class="module-badges">
                                    <span class="badge text-bg-dark">Report System</span>
                                    <span class="badge text-bg-dark">Request</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($leaderboardInstalled && (($templateModuleFocus ?? 'home') === 'leaderboard')): ?>
            <div class="col-lg-6">
                <div class="admin-card h-100 template-module-card private-module-panel is-active" id="leaderboardModulePanel">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div>
                            <div class="admin-card__eyebrow">Leaderboard</div>
                            <h5 class="mb-1"><?= e($leaderboardConfig['title'] ?? 'CS2 Leaderboard') ?></h5>
                            <p class="text-muted mb-2" style="font-size:0.9rem;"><?= e($tt('Приватный модуль лидерборда. Режимы берутся из тегов профилей LevelRanks, поэтому для каждого профиля нужен тег.', 'Private leaderboard module. Modes are taken from LevelRanks profile tags, so every profile needs a tag.', 'Приватний модуль лідерборда. Режими беруться з тегів профілів LevelRanks, тому для кожного профілю потрібен тег.', 'Prywatny modul leaderboardu. Tryby sa pobierane z tagow profili LevelRanks, wiec kazdy profil potrzebuje tagu.')) ?></p>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge text-bg-dark"><?= e($tt('Режимов', 'Modes', 'Режимів', 'Trybow')) ?>: <?= count($leaderboardModes) ?></span>
                                <span class="badge text-bg-dark"><?= e($tt('Пакет рангов', 'Rank pack', 'Пакет рангів', 'Pakiet rang')) ?>: <?= e($leaderboardConfig['rank_icon_pack'] ?? 'classic') ?></span>
                                <span class="badge text-bg-dark"><?= e($tt('Строк в таблице', 'Rows in table', 'Рядків у таблиці', 'Wierszy w tabeli')) ?>: <?= (int)($leaderboardConfig['rows_limit'] ?? 25) ?></span>
                                <span class="badge text-bg-dark"><?= !empty($leaderboardConfig['hide_modes']) ? e($tt('Режимы скрыты', 'Modes hidden', 'Режими приховані', 'Tryby ukryte')) : e($tt('Режимы видны', 'Modes visible', 'Режими видимі', 'Tryby widoczne')) ?></span>
                            </div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="admin-soft-btn" href="/<?= e($currentLang) ?>/leaderboard" target="_blank">
                                <i class="fas fa-up-right-from-square me-2"></i><?= e($tt('Открыть страницу', 'Open page', 'Відкрити сторінку', 'Otworz strone')) ?>
                            </a>
                        </div>
                    </div>
                    <div class="admin-card mt-3 leaderboard-settings-modal" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <div class="admin-card__eyebrow">Leaderboard</div>
                        <h5 class="mb-3"><?= e($tt('Настройки лидерборда', 'Leaderboard settings', 'Налаштування лідерборда', 'Ustawienia leaderboardu')) ?></h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label"><?= e($tt('Название модуля', 'Module title', 'Назва модуля', 'Nazwa modulu')) ?></label>
                                <input type="text" class="form-control" id="lb_title" value="<?= e($leaderboardConfig['title'] ?? 'CS2 Leaderboard') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= e($tt('Период по умолчанию', 'Default period', 'Період за замовчуванням', 'Domyslny okres')) ?></label>
                                <select class="form-select" id="lb_default_period">
                                    <option value="month" <?= ($leaderboardConfig['default_period'] ?? 'month') === 'month' ? 'selected' : '' ?>><?= e($tt('Текущий месяц', 'Current month', 'Поточний місяць', 'Biezacy miesiac')) ?></option>
                                    <option value="global" <?= ($leaderboardConfig['default_period'] ?? '') === 'global' ? 'selected' : '' ?>><?= e($tt('Глобальный', 'Global', 'Глобальний', 'Globalny')) ?></option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label"><?= e($tt('Описание', 'Description', 'Опис', 'Opis')) ?></label>
                                <textarea class="form-control" id="lb_subtitle" rows="3"><?= e($leaderboardConfig['subtitle'] ?? '') ?></textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?= e($tt('Пакет рангов', 'Rank icon pack', 'Пакет рангів', 'Pakiet rang')) ?></label>
                                <select class="form-select" id="lb_rank_icon_pack">
                                    <option value="classic" <?= ($leaderboardConfig['rank_icon_pack'] ?? 'classic') === 'classic' ? 'selected' : '' ?>>Classic</option>
                                    <option value="premier" <?= ($leaderboardConfig['rank_icon_pack'] ?? '') === 'premier' ? 'selected' : '' ?>>Premier</option>
                                    <option value="custom" <?= ($leaderboardConfig['rank_icon_pack'] ?? '') === 'custom' ? 'selected' : '' ?>>Custom folder</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?= e($tt('Папка кастомных рангов', 'Custom rank folder', 'Папка кастомних рангів', 'Folder rang niestandardowych')) ?></label>
                                <input type="text" class="form-control" id="lb_custom_rank_folder" value="<?= e($leaderboardConfig['custom_rank_folder'] ?? '') ?>" placeholder="my-pack">
                                <div class="rank-folder-help"><?= e($tt('Для своих иконок создайте папку внутри модуля: modules/leaderboard/assets/img/ranks/ и сюда впишите только её название. Пример: если файлы лежат в modules/leaderboard/assets/img/ranks/my-pack/, напишите my-pack.', 'For your own icons, create a folder inside the module: modules/leaderboard/assets/img/ranks/ and enter only its name here. Example: if files are in modules/leaderboard/assets/img/ranks/my-pack/, enter my-pack.', 'Для своїх іконок створіть папку всередині модуля: modules/leaderboard/assets/img/ranks/ і сюди впишіть тільки її назву. Приклад: якщо файли лежать у modules/leaderboard/assets/img/ranks/my-pack/, напишіть my-pack.', 'Dla wlasnych ikon utworz folder wewnatrz modulu: modules/leaderboard/assets/img/ranks/ i wpisz tutaj tylko jego nazwe. Przyklad: jesli pliki sa w modules/leaderboard/assets/img/ranks/my-pack/, wpisz my-pack.')) ?></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label"><?= e($tt('Строк в таблице', 'Rows in table', 'Рядків у таблиці', 'Wierszy w tabeli')) ?></label>
                                <input type="number" class="form-control" id="lb_rows_limit" min="10" max="100" value="<?= (int)($leaderboardConfig['rows_limit'] ?? 25) ?>">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="lb_enabled" <?= !empty($leaderboardConfig['enabled']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="lb_enabled"><?= e($tt('Включить лидерборд', 'Enable leaderboard', 'Увімкнути лідерборд', 'Wlacz leaderboard')) ?></label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="lb_hide_modes" <?= !empty($leaderboardConfig['hide_modes']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="lb_hide_modes"><?= e($tt('Скрыть режимы слева и сделать таблицу шире', 'Hide modes on the left and make the table wider', 'Сховати режими ліворуч і зробити таблицю ширшою', 'Ukryj tryby po lewej i poszerz tabele')) ?></label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="admin-card" style="background: rgba(255,255,255,0.03);">
                                    <div class="admin-card__eyebrow"><?= e($tt('Режимы из LevelRanks', 'Modes from LevelRanks', 'Режими з LevelRanks', 'Tryby z LevelRanks')) ?></div>
                                    <p class="text-muted mb-2" style="font-size:0.88rem;"><?= e($tt('Для каждого профиля LevelRanks обязателен тег. Именно он становится названием режима, например DM или DUELS.', 'Each LevelRanks profile must have a tag. That tag becomes the mode name, for example DM or DUELS.', "Для кожного профілю LevelRanks обов'язковий тег. Саме він стає назвою режиму, наприклад DM або DUELS.", 'Kazdy profil LevelRanks musi miec tag. To on staje sie nazwa trybu, na przyklad DM lub DUELS.')) ?></p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($leaderboardModes as $mode): ?>
                                            <span class="badge text-bg-dark"><?= e($mode['tag']) ?> <small class="opacity-75">(<?= e($mode['label']) ?>)</small></span>
                                        <?php endforeach; ?>
                                        <?php if (!$leaderboardModes): ?>
                                            <span class="text-muted"><?= e($tt('Пока нет ни одного профиля LevelRanks с тегом.', 'No LevelRanks profiles with tags were found yet.', 'Поки немає жодного профілю LevelRanks з тегом.', 'Nie znaleziono jeszcze zadnych profili LevelRanks z tagiem.')) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($shopInstalled): ?>
        <div class="admin-card h-100 template-module-card mb-3" data-bs-toggle="modal" data-bs-target="#shopSettingsModal" style="display:none;">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                    <div class="admin-card__eyebrow">Shop</div>
                    <h5 class="mb-1"><?= e(awesomeShopLocalizedText($shopConfig['title'] ?? [], $currentLang, 'Shop')) ?></h5>
                    <p class="text-muted mb-2" style="font-size:0.9rem;"><?= e($tt('Категории, товары, периоды, картинки и тип выдачи.', 'Categories, products, periods, images and delivery type.', 'Категорії, товари, періоди, картинки та тип видачі.', 'Kategorie, produkty, okresy, obrazy i typ dostawy.')) ?></p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge text-bg-dark"><?= e($tt('Категорий', 'Categories', 'Категорій', 'Kategorii')) ?>: <?= count($shopConfig['categories'] ?? []) ?></span>
                        <span class="badge text-bg-dark"><?= e($tt('Товаров', 'Products', 'Товарів', 'Produktow')) ?>: <?= count($shopConfig['products'] ?? []) ?></span>
                    </div>
                </div>
                <button type="button" class="admin-action-btn">
                    <i class="fas fa-cart-shopping me-2"></i><?= e($tt('Настроить', 'Configure', 'Налаштувати', 'Skonfiguruj')) ?>
                </button>
            </div>
        </div>
        <?php endif; ?>

        <?php if (($templateModuleFocus ?? 'home') !== 'leaderboard'): ?>
        <!-- Row 1: Compact Information Editor -->
        <div class="admin-card admin-compact-editor-card mb-3" id="homeInfoEditorCard">
            <div class="admin-compact-editor-copy">
                <div class="admin-card__eyebrow"><?= e(t('admin.informationBlock')) ?></div>
                <h5><?= e(t('admin.infoEditor')) ?></h5>
                <p><?= e(t('admin.infoEditorDesc')) ?></p>
            </div>
            <div class="admin-compact-editor-meta">
                <span><i class="fas fa-layer-group"></i><?= count($config['information']['blocks'] ?? []) ?> <?= e(t('admin.blocks') ?? 'blocks') ?></span>
                <button type="button" class="admin-action-btn" data-bs-toggle="modal" data-bs-target="#infoEditorModal">
                    <i class="fas fa-pen-to-square me-2"></i><?= e(t('admin.edit') ?? 'Edit') ?>
                </button>
            </div>
        </div>
        <!-- Row 2: Block Order -->
        <div class="row mt-3" id="homeBlocksRow">
            <div class="col-lg-6">
                <div class="admin-card" id="homeSettingsPanel">
                    <h5 class="admin-card-header">
                        <i class="fas fa-th-list me-2"></i><?= e(t('admin.blockOrder')) ?>
                    </h5>
                    <p class="text-muted mb-3" style="font-size:0.85rem;">
                        <?= e(t('admin.blockOrderDesc')) ?>
                    </p>
                    <div id="blocksContainer">
                        <?php foreach ($blocks as $i => $block): ?>
                        <div class="block-item" draggable="true" data-id="<?= e($block['id']) ?>">
                            <div class="drag-handle"><i class="fas fa-grip-vertical"></i></div>
                            <div class="block-icon <?= e($block['icon']) ?>"><i class="<?= e($block['fa']) ?>"></i></div>
                            <div class="block-info">
                                <div class="block-name"><?= e($block['name']) ?></div>
                                <div class="block-desc"><?= e($block['desc']) ?></div>
                            </div>
                            <div class="block-controls">
                                <button class="btn btn-outline-secondary" onclick="moveBlock(this, -1)"><i class="fas fa-chevron-up"></i></button>
                                <button class="btn btn-outline-secondary" onclick="moveBlock(this, 1)"><i class="fas fa-chevron-down"></i></button>
                                <label class="admin-toggle ms-1">
                                    <input class="block-visible" type="checkbox" <?= $block['visible'] ? 'checked' : '' ?>>
                                    <span class="admin-toggle__thumb"></span>
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="infoEditorModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content admin-info-editor-modal">
                    <div class="modal-header">
                        <div>
                            <div class="admin-card__eyebrow"><?= e(t('admin.informationBlock')) ?></div>
                            <h5 class="modal-title"><?= e(t('admin.infoEditor')) ?></h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="admin-info-editor-layout">
                            <section class="admin-info-editor-panel">
                                <div class="add-block-bar admin-info-addbar">
                                    <button class="btn btn-outline-primary btn-sm" onclick="addInfoBlock('heading')"><i class="fas fa-heading me-1"></i> <?= e(t('admin.addHeading')) ?></button>
                                    <button class="btn btn-outline-info btn-sm" onclick="addInfoBlock('text')"><i class="fas fa-paragraph me-1"></i> <?= e(t('admin.addText')) ?></button>
                                    <button class="btn btn-outline-success btn-sm" onclick="addInfoBlock('button')"><i class="fas fa-mouse-pointer me-1"></i> <?= e(t('admin.addButton')) ?></button>
                                    <button class="btn btn-outline-warning btn-sm" onclick="addInfoBlock('link')"><i class="fas fa-link me-1"></i> <?= e(t('admin.addLink2')) ?></button>
                                    <button class="btn btn-outline-secondary btn-sm" onclick="addInfoBlock('divider')"><i class="fas fa-minus me-1"></i> <?= e(t('admin.addDivider')) ?></button>
                                </div>
                                <div id="editorBlocks" class="admin-info-block-list">
                                    <?php
                                    $infoBlocks = $config['information']['blocks'] ?? [];
                                    foreach ($infoBlocks as $ib):
                                        $type = $ib['type'] ?? 'text';
                                    ?>
                                    <div class="editor-block" data-type="<?= e($type) ?>">
                                        <div class="block-toolbar">
                                            <?php if ($type === 'heading'): ?>
                                                <span class="badge bg-primary block-type-badge"><i class="fas fa-heading me-1"></i><?= e(t('admin.addHeading')) ?></span>
                                            <?php elseif ($type === 'text'): ?>
                                                <span class="badge bg-info block-type-badge"><i class="fas fa-paragraph me-1"></i><?= e(t('admin.addText')) ?></span>
                                            <?php elseif ($type === 'button'): ?>
                                                <span class="badge bg-success block-type-badge"><i class="fas fa-mouse-pointer me-1"></i><?= e(t('admin.addButton')) ?></span>
                                            <?php elseif ($type === 'link'): ?>
                                                <span class="badge bg-warning block-type-badge"><i class="fas fa-link me-1"></i><?= e(t('admin.addLink2')) ?></span>
                                            <?php elseif ($type === 'divider'): ?>
                                                <span class="badge bg-secondary block-type-badge"><i class="fas fa-minus me-1"></i><?= e(t('admin.addDivider')) ?></span>
                                            <?php endif; ?>
                                            <div class="ms-auto d-flex gap-1">
                                                <button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,-1)"><i class="fas fa-chevron-up"></i></button>
                                                <button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,1)"><i class="fas fa-chevron-down"></i></button>
                                                <button class="btn btn-outline-danger" onclick="removeInfoBlock(this)"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </div>
                                        <?php if ($type === 'heading'): ?>
                                            <input type="text" class="form-control block-content" value="<?= e($ib['content'] ?? '') ?>" placeholder="<?= e(t('admin.headingText')) ?>" oninput="updatePreview()">
                                            <select class="form-select mt-1 block-level" style="max-width:100px;font-size:0.85rem;" onchange="updatePreview()">
                                                <option value="h1" <?= ($ib['level'] ?? 'h2') === 'h1' ? 'selected' : '' ?>>H1</option>
                                                <option value="h2" <?= ($ib['level'] ?? 'h2') === 'h2' ? 'selected' : '' ?>>H2</option>
                                                <option value="h3" <?= ($ib['level'] ?? 'h2') === 'h3' ? 'selected' : '' ?>>H3</option>
                                            </select>
                                        <?php elseif ($type === 'text'): ?>
                                            <textarea class="form-control block-content" placeholder="<?= e(t('admin.textPlaceholder')) ?>" oninput="updatePreview()"><?= e($ib['content'] ?? '') ?></textarea>
                                        <?php elseif ($type === 'button'): ?>
                                            <div class="row g-2">
                                                <div class="col-6"><input type="text" class="form-control block-content" value="<?= e($ib['content'] ?? '') ?>" placeholder="<?= e(t('admin.textLabel')) ?>" oninput="updatePreview()"></div>
                                                <div class="col-6"><input type="text" class="form-control block-url" value="<?= e($ib['url'] ?? '') ?>" placeholder="https://..." oninput="updatePreview()"></div>
                                            </div>
                                            <select class="form-select mt-1 block-style" style="max-width:160px;font-size:0.85rem;" onchange="updatePreview()">
                                                <option value="primary" <?= ($ib['style'] ?? 'primary') === 'primary' ? 'selected' : '' ?>>Primary</option>
                                                <option value="secondary" <?= ($ib['style'] ?? '') === 'secondary' ? 'selected' : '' ?>>Secondary</option>
                                                <option value="success" <?= ($ib['style'] ?? '') === 'success' ? 'selected' : '' ?>>Success</option>
                                                <option value="outline-light" <?= ($ib['style'] ?? '') === 'outline-light' ? 'selected' : '' ?>>Outline</option>
                                            </select>
                                        <?php elseif ($type === 'link'): ?>
                                            <div class="row g-2">
                                                <div class="col-6"><input type="text" class="form-control block-content" value="<?= e($ib['content'] ?? '') ?>" placeholder="<?= e(t('admin.textLabel')) ?>" oninput="updatePreview()"></div>
                                                <div class="col-6"><input type="text" class="form-control block-url" value="<?= e($ib['url'] ?? '') ?>" placeholder="https://..." oninput="updatePreview()"></div>
                                            </div>
                                        <?php elseif ($type === 'divider'): ?>
                                            <hr style="border-color: var(--border-color);">
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                            <aside class="admin-info-preview-panel">
                                <div class="admin-card__eyebrow mb-2"><?= e(t('admin.infoPreview')) ?></div>
                                <div class="preview-area" id="previewArea">
                                    <p class="text-muted text-center"><?= e(t('admin.addBlocksLeft')) ?></p>
                                </div>
                            </aside>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-soft-btn" data-bs-dismiss="modal"><?= e(t('admin.close') ?? 'Close') ?></button>
                        <button type="button" class="admin-action-btn" onclick="saveAll()"><i class="fas fa-save me-2"></i><?= e(t('admin.save') ?? 'Save') ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($shopInstalled): ?>
        <div class="modal fade" id="shopSettingsModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content admin-info-editor-modal">
                    <div class="modal-header">
                        <div>
                            <div class="admin-card__eyebrow">Shop</div>
                            <h5 class="modal-title"><?= e($tt('Настройки магазина', 'Shop settings', 'Налаштування магазину', 'Ustawienia sklepu')) ?></h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label"><?= e($tt('Заголовок', 'Title', 'Заголовок', 'Tytul')) ?></label>
                                <input type="text" class="form-control" id="shop_title" value="<?= e(awesomeShopLocalizedText($shopConfig['title'] ?? [], $currentLang, 'Shop')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label"><?= e($tt('Режимы через запятую', 'Modes, comma separated', 'Режими через кому', 'Tryby po przecinku')) ?></label>
                                <input type="text" class="form-control" id="shop_modes" value="<?= e(implode(', ', $shopConfig['modes'] ?? [])) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label"><?= e($tt('Описание', 'Description', 'Опис', 'Opis')) ?></label>
                                <textarea class="form-control" id="shop_subtitle" rows="2"><?= e(awesomeShopLocalizedText($shopConfig['subtitle'] ?? [], $currentLang, '')) ?></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="shop_enabled" <?= !empty($shopConfig['enabled']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="shop_enabled"><?= e($tt('Включить магазин', 'Enable shop', 'Увімкнути магазин', 'Wlacz sklep')) ?></label>
                                </div>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" id="shop_modes_enabled" <?= !empty($shopConfig['modes_enabled']) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="shop_modes_enabled"><?= e($tt('Показывать режимы', 'Show modes', 'Показувати режими', 'Pokazuj tryby')) ?></label>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label"><?= e($tt('Категории JSON', 'Categories JSON', 'Категорії JSON', 'Kategorie JSON')) ?></label>
                                <textarea class="form-control" id="shop_categories_json" rows="14"><?= e(json_encode($shopConfig['categories'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></textarea>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label"><?= e($tt('Товары JSON', 'Products JSON', 'Товари JSON', 'Produkty JSON')) ?></label>
                                <textarea class="form-control" id="shop_products_json" rows="14"><?= e(json_encode($shopConfig['products'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-soft-btn" data-bs-dismiss="modal"><?= e($tt('Закрыть', 'Close', 'Закрити', 'Zamknij')) ?></button>
                        <button type="button" class="admin-action-btn" onclick="saveShopSettings()"><i class="fas fa-save me-2"></i><?= e($tt('Сохранить', 'Save', 'Зберегти', 'Zapisz')) ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <!-- Save Button -->
        <div class="save-all-container">
            <button class="btn btn-save-all" onclick="saveAll()" id="saveBtn">
                <i class="fas fa-save me-2"></i> <?= e(t('admin.saveAll')) ?>
            </button>
        </div>
    </div>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        function showToast(message, success) {
            const toast = document.getElementById('saveToast');
            const msgSpan = document.getElementById('toastMessage');
            const icon = toast.querySelector('.toast-body > i');
            if (success) { toast.classList.remove('text-bg-danger'); toast.classList.add('text-bg-success'); icon.className = 'fas fa-check me-2'; }
            else { toast.classList.remove('text-bg-success'); toast.classList.add('text-bg-danger'); icon.className = 'fas fa-exclamation-triangle me-2'; }
            msgSpan.textContent = message;
            new bootstrap.Toast(toast).show();
        }

        function escapeHtml(text) { const d = document.createElement('div'); d.textContent = text; return d.innerHTML; }

        // ===== BLOCK ORDER =====
        function moveBlock(btn, direction) {
            const item = btn.closest('.block-item');
            const container = document.getElementById('blocksContainer');
            const items = Array.from(container.children);
            const index = items.indexOf(item);
            if (direction === -1 && index > 0) container.insertBefore(item, items[index - 1]);
            else if (direction === 1 && index < items.length - 1) container.insertBefore(items[index + 1], item);
        }

        // Drag and drop for blocks
        let dragItem = null;
        const bc = document.getElementById('blocksContainer');
        if (bc) {
            bc.addEventListener('dragstart', function(e) { dragItem = e.target.closest('.block-item'); if (dragItem) dragItem.classList.add('dragging'); });
            bc.addEventListener('dragend', function() { if (dragItem) dragItem.classList.remove('dragging'); document.querySelectorAll('.block-item').forEach(el => el.classList.remove('drag-over')); dragItem = null; });
            bc.addEventListener('dragover', function(e) { e.preventDefault(); const t = e.target.closest('.block-item'); if (t && t !== dragItem) { document.querySelectorAll('.block-item').forEach(el => el.classList.remove('drag-over')); t.classList.add('drag-over'); } });
            bc.addEventListener('drop', function(e) { e.preventDefault(); const t = e.target.closest('.block-item'); if (t && t !== dragItem && dragItem) { const items = Array.from(bc.children); if (items.indexOf(dragItem) < items.indexOf(t)) bc.insertBefore(dragItem, t.nextSibling); else bc.insertBefore(dragItem, t); } document.querySelectorAll('.block-item').forEach(el => el.classList.remove('drag-over')); });
        }

        // ===== INFO EDITOR =====
        const infoTemplates = {
            heading: `<div class="editor-block" data-type="heading"><div class="block-toolbar"><span class="badge bg-primary block-type-badge"><i class="fas fa-heading me-1"></i><?= e(t('admin.addHeading')) ?></span><div class="ms-auto d-flex gap-1"><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,-1)"><i class="fas fa-chevron-up"></i></button><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,1)"><i class="fas fa-chevron-down"></i></button><button class="btn btn-outline-danger" onclick="removeInfoBlock(this)"><i class="fas fa-trash"></i></button></div></div><input type="text" class="form-control block-content" placeholder="<?= e(t('admin.headingText')) ?>" oninput="updatePreview()"><select class="form-select mt-1 block-level" style="max-width:100px;font-size:0.85rem;" onchange="updatePreview()"><option value="h1">H1</option><option value="h2" selected>H2</option><option value="h3">H3</option></select></div>`,
            text: `<div class="editor-block" data-type="text"><div class="block-toolbar"><span class="badge bg-info block-type-badge"><i class="fas fa-paragraph me-1"></i><?= e(t('admin.addText')) ?></span><div class="ms-auto d-flex gap-1"><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,-1)"><i class="fas fa-chevron-up"></i></button><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,1)"><i class="fas fa-chevron-down"></i></button><button class="btn btn-outline-danger" onclick="removeInfoBlock(this)"><i class="fas fa-trash"></i></button></div></div><textarea class="form-control block-content" placeholder="<?= e(t('admin.textPlaceholder')) ?>" oninput="updatePreview()"></textarea></div>`,
            button: `<div class="editor-block" data-type="button"><div class="block-toolbar"><span class="badge bg-success block-type-badge"><i class="fas fa-mouse-pointer me-1"></i><?= e(t('admin.addButton')) ?></span><div class="ms-auto d-flex gap-1"><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,-1)"><i class="fas fa-chevron-up"></i></button><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,1)"><i class="fas fa-chevron-down"></i></button><button class="btn btn-outline-danger" onclick="removeInfoBlock(this)"><i class="fas fa-trash"></i></button></div></div><div class="row g-2"><div class="col-6"><input type="text" class="form-control block-content" placeholder="<?= e(t('admin.textLabel')) ?>" oninput="updatePreview()"></div><div class="col-6"><input type="text" class="form-control block-url" placeholder="https://..." oninput="updatePreview()"></div></div><select class="form-select mt-1 block-style" style="max-width:160px;font-size:0.85rem;" onchange="updatePreview()"><option value="primary">Primary</option><option value="secondary">Secondary</option><option value="success">Success</option><option value="outline-light">Outline</option></select></div>`,
            link: `<div class="editor-block" data-type="link"><div class="block-toolbar"><span class="badge bg-warning block-type-badge"><i class="fas fa-link me-1"></i><?= e(t('admin.addLink2')) ?></span><div class="ms-auto d-flex gap-1"><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,-1)"><i class="fas fa-chevron-up"></i></button><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,1)"><i class="fas fa-chevron-down"></i></button><button class="btn btn-outline-danger" onclick="removeInfoBlock(this)"><i class="fas fa-trash"></i></button></div></div><div class="row g-2"><div class="col-6"><input type="text" class="form-control block-content" placeholder="<?= e(t('admin.textLabel')) ?>" oninput="updatePreview()"></div><div class="col-6"><input type="text" class="form-control block-url" placeholder="https://..." oninput="updatePreview()"></div></div></div>`,
            divider: `<div class="editor-block" data-type="divider"><div class="block-toolbar"><span class="badge bg-secondary block-type-badge"><i class="fas fa-minus me-1"></i><?= e(t('admin.addDivider')) ?></span><div class="ms-auto d-flex gap-1"><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,-1)"><i class="fas fa-chevron-up"></i></button><button class="btn btn-outline-secondary" onclick="moveInfoBlock(this,1)"><i class="fas fa-chevron-down"></i></button><button class="btn btn-outline-danger" onclick="removeInfoBlock(this)"><i class="fas fa-trash"></i></button></div></div><hr style="border-color: var(--border-color);"></div>`
        };

        function addInfoBlock(type) {
            const container = document.getElementById('editorBlocks');
            if (!container) return;
            const div = document.createElement('div');
            div.innerHTML = infoTemplates[type];
            container.appendChild(div.firstElementChild);
            updatePreview();
        }

        function removeInfoBlock(btn) { btn.closest('.editor-block').remove(); updatePreview(); }
        function moveInfoBlock(btn, dir) {
            const block = btn.closest('.editor-block');
            const container = document.getElementById('editorBlocks');
            if (!block || !container) return;
            const items = Array.from(container.children);
            const idx = items.indexOf(block);
            if (dir === -1 && idx > 0) container.insertBefore(block, items[idx - 1]);
            else if (dir === 1 && idx < items.length - 1) container.insertBefore(items[idx + 1], block);
            updatePreview();
        }

        function updatePreview() {
            const blocks = document.querySelectorAll('#editorBlocks .editor-block');
            const preview = document.getElementById('previewArea');
            if (!preview) return;
            let html = '';
            blocks.forEach(function(block) {
                const type = block.dataset.type;
                const content = (block.querySelector('.block-content') || {}).value || '';
                if (type === 'heading') {
                    const level = (block.querySelector('.block-level') || {}).value || 'h2';
                    html += '<' + level + '>' + escapeHtml(content) + '</' + level + '>';
                } else if (type === 'text') {
                    html += '<p>' + escapeHtml(content).replace(/\n/g, '<br>') + '</p>';
                } else if (type === 'button') {
                    const url = (block.querySelector('.block-url') || {}).value || '#';
                    const style = (block.querySelector('.block-style') || {}).value || 'primary';
                    html += '<a href="' + escapeHtml(url) + '" class="btn btn-' + style + '" target="_blank">' + escapeHtml(content) + '</a> ';
                } else if (type === 'link') {
                    const url = (block.querySelector('.block-url') || {}).value || '#';
                    html += '<p><a href="' + escapeHtml(url) + '" style="color:#667eea;" target="_blank">' + escapeHtml(content) + '</a></p>';
                } else if (type === 'divider') {
                    html += '<hr style="border-color: rgba(255,255,255,0.15); margin: 1rem 0;">';
                }
            });
            preview.innerHTML = html || '<p class="text-muted text-center"><?= e(t('admin.addBlocksLeft')) ?></p>';
        }

        // Init preview
        document.querySelectorAll('#editorBlocks .block-content, #editorBlocks .block-url, #editorBlocks .block-level, #editorBlocks .block-style').forEach(function(el) {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        });
        if (document.getElementById('previewArea')) {
            updatePreview();
        }

        (function initPrivateModulesLayout() {
            return;
            /*
            const layoutRow = document.querySelector('.template-layout-grid');
            if (!layoutRow) return;

            const homeConfigureButton = layoutRow.querySelector('.col-lg-8 .admin-card .admin-action-btn');
            if (homeConfigureButton) {
                homeConfigureButton.remove();
            }

            const leaderboardModal = document.getElementById('leaderboardSettingsModal');
            const leaderboardColumn = layoutRow.querySelector('.col-lg-4');
            if (!leaderboardModal || !leaderboardColumn) {
                return;
            }

            const leaderboardCard = leaderboardColumn.querySelector('.admin-card');
            const modalBody = leaderboardModal.querySelector('.modal-body');
            const modalFooter = leaderboardModal.querySelector('.modal-footer');
            if (!leaderboardCard || !modalBody || !modalFooter) {
                return;
            }

            const currentTitle = document.getElementById('lb_title')?.value || 'CS2 Leaderboard';
            const modesCount = <?= (int)count($leaderboardModes) ?>;
            const currentPack = document.getElementById('lb_rank_icon_pack')?.value || 'classic';

            leaderboardCard.innerHTML = `
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <div class="admin-card__eyebrow"><?= e($tt('Приватные модули', 'Private modules', 'Приватні модулі', 'Moduly prywatne')) ?></div>
                        <h5 class="mb-1"><?= e($tt('Настройки модулей', 'Module settings', 'Налаштування модулів', 'Ustawienia modułów')) ?></h5>
                        <p class="text-muted mb-0" style="font-size:0.9rem;"><?= e($tt('Выберите модуль и меняйте его настройки прямо на странице без всплывающих окон.', 'Choose a module and edit its settings directly on the page without popups.', 'Оберіть модуль і змінюйте його налаштування прямо на сторінці без спливаючих вікон.', 'Wybierz modul i edytuj jego ustawienia bezpośrednio na stronie, bez wyskakujących okien.')) ?></p>
                    </div>
                </div>
                <div class="private-modules-nav" id="privateModulesNav">
                    <button type="button" class="private-module-link is-active" data-module-target="leaderboardSettingsPanel">
                        <div class="private-module-link__title">
                            <i class="fas fa-trophy"></i>
                            <span id="privateModuleTitle">${escapeHtml(currentTitle)}</span>
                        </div>
                        <div class="private-module-link__meta">
                            <?= e($tt('Режимов', 'Modes', 'Режимів', 'Trybow')) ?>: ${modesCount},
                            <?= e($tt('пакет рангов', 'rank pack', 'пакет рангів', 'pakiet rang')) ?>: <span id="privateModulePack">${escapeHtml(currentPack)}</span>
                        </div>
                    </button>
                </div>
            `;

            const panelWrap = document.createElement('div');
            panelWrap.className = 'admin-card mb-3 private-module-panel is-active';
            panelWrap.id = 'leaderboardSettingsPanel';
            panelWrap.innerHTML = `
                <div class="private-module-panel__top">
                    <div>
                        <div class="admin-card__eyebrow">Leaderboard</div>
                        <h5 class="mb-1"><?= e($tt('Настройки лидерборда', 'Leaderboard settings', 'Налаштування лідерборда', 'Ustawienia leaderboardu')) ?></h5>
                    </div>
                    <div class="private-module-panel__hint"><?= e($tt('Режимы для лидерборда берутся из тегов профилей LevelRanks. Если у профиля нет тега, режим не появится в модуле.', 'Leaderboard modes are taken from LevelRanks profile tags. If a profile has no tag, the mode will not appear in the module.', "Режими для лідерборда беруться з тегів профілів LevelRanks. Якщо у профілю немає тега, режим не з'явиться в модулі.", 'Tryby leaderboardu są pobierane z tagów profili LevelRanks. Jeśli profil nie ma tagu, tryb nie pojawi się w module.')) ?></div>
                </div>
                ${modalBody.innerHTML}
            `;

            layoutRow.insertAdjacentElement('afterend', panelWrap);
            leaderboardModal.remove();
            */
        })();

        (function initHomeLayout() {
            const mount = document.getElementById('homeLayoutMount');
            const infoCard = document.getElementById('homeInfoEditorCard');
            const blocksRow = document.getElementById('homeBlocksRow');
            if (!mount || !infoCard || !blocksRow) return;
            const blocksCard = blocksRow.querySelector('.admin-card');
            mount.appendChild(infoCard);
            if (blocksCard) {
                mount.appendChild(blocksCard);
            }
            blocksRow.remove();
        })();

        (function simplifyModulesAccess() {
            return;
            const modulesCard = document.querySelector('.template-layout-grid .col-lg-4 .admin-card');
            if (!modulesCard) return;
            const title = modulesCard.querySelector('h5');
            const hint = modulesCard.querySelector('p.text-muted');
            if (title) {
                title.textContent = 'Quick access';
            }
            if (hint) {
                hint.textContent = 'Open the module you need directly without the extra list.';
            }

            const homeButton = modulesCard.querySelector('[data-module-target="homeModulePanel"]');
            if (homeButton) {
                homeButton.removeAttribute('data-module-target');
                homeButton.addEventListener('click', function() {
                    window.location.href = '/<?= e($currentLang) ?>/admin/home';
                });
            }

            const leaderboardButton = modulesCard.querySelector('[data-module-target="leaderboardModulePanel"]');
            if (leaderboardButton) {
                leaderboardButton.removeAttribute('data-module-target');
                leaderboardButton.addEventListener('click', function() {
                    window.location.href = '/<?= e($currentLang) ?>/admin/home?module=leaderboard';
                });
            }
        })();

        (function initTemplateSidebarModules() {
            return;
        })();

        (function moveAdminModalsToBody() {
            ['infoEditorModal', 'shopSettingsModal'].forEach(function(id) {
                const modal = document.getElementById(id);
                if (modal && modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            });
        })();

        (function enhanceLeaderboardSelects() {
            document.querySelectorAll('.leaderboard-settings-modal select').forEach(function(select) {
                if (select.dataset.enhanced === '1') return;
                select.dataset.enhanced = '1';
                select.classList.add('enhanced-select-source');
                const wrap = document.createElement('div');
                wrap.className = select.id === 'lb_rank_icon_pack' ? 'rank-pack-grid' : 'admin-select-pills';
                Array.from(select.options).forEach(function(option) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = (select.id === 'lb_rank_icon_pack' ? 'rank-pack-option' : 'admin-select-pill') + (option.selected ? ' is-active' : '');
                    button.dataset.value = option.value;
                    if (select.id === 'lb_rank_icon_pack') {
                        const preview = option.value === 'classic' ? '/modules/leaderboard/assets/img/ranks/classic/10.svg' : '/modules/leaderboard/assets/img/positions/1.svg';
                        const hint = option.value === 'premier'
                            ? '<?= e($tt('Рейтинг Premier по очкам игрока', 'Premier rating by player score', 'Рейтинг Premier за очками гравця', 'Rating Premier wedlug punktow gracza')) ?>'
                            : (option.value === 'custom'
                                ? '<?= e($tt('Своя папка с иконками', 'Your own icon folder', 'Своя папка з іконками', 'Wlasny folder ikon')) ?>'
                                : '<?= e($tt('Классические уровни', 'Classic levels', 'Класичні рівні', 'Klasyczne poziomy')) ?>');
                        const previewHtml = option.value === 'premier'
                            ? '<span class="leaderboard-premier-badge tier-6"><span class="leaderboard-premier-badge__double-lines" aria-hidden="true"><span class="leaderboard-premier-badge__double-line"></span><span class="leaderboard-premier-badge__double-line"></span></span><span class="leaderboard-premier-badge__ghost-lines" aria-hidden="true"><span class="leaderboard-premier-badge__ghost-line ghost-line-1"></span><span class="leaderboard-premier-badge__ghost-line ghost-line-2"></span><span class="leaderboard-premier-badge__ghost-line ghost-line-3"></span><span class="leaderboard-premier-badge__ghost-line ghost-line-4"></span></span><span class="leaderboard-premier-badge__text">10<small>,000</small></span></span>'
                            : `<img src="${preview}" alt="">`;
                        button.innerHTML = `<div class="rank-pack-preview">${previewHtml}</div><strong>${escapeHtml(option.textContent)}</strong><span>${hint}</span>`;
                    } else {
                        button.textContent = option.textContent;
                    }
                    button.addEventListener('click', function() {
                        select.value = option.value;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        wrap.querySelectorAll('.admin-select-pill, .rank-pack-option').forEach(function(item) {
                            item.classList.toggle('is-active', item === button);
                        });
                    });
                    wrap.appendChild(button);
                });
                select.insertAdjacentElement('afterend', wrap);
            });
        })();

        // ===== COLLECT BLOCKS FROM CONTAINER =====
        function collectBlocks(containerId) {
            const blocks = [];
            document.querySelectorAll('#' + containerId + ' .editor-block').forEach(function(block) {
                const type = block.dataset.type;
                const obj = { type: type };
                if (type === 'heading') { obj.content = (block.querySelector('.block-content') || {}).value || ''; obj.level = (block.querySelector('.block-level') || {}).value || 'h2'; }
                else if (type === 'text') { obj.content = (block.querySelector('.block-content') || {}).value || ''; }
                else if (type === 'button') { obj.content = (block.querySelector('.block-content') || {}).value || ''; obj.url = (block.querySelector('.block-url') || {}).value || ''; obj.style = (block.querySelector('.block-style') || {}).value || 'primary'; }
                else if (type === 'link') { obj.content = (block.querySelector('.block-content') || {}).value || ''; obj.url = (block.querySelector('.block-url') || {}).value || ''; }
                blocks.push(obj);
            });
            return blocks;
        }

        function getLeaderboardSettingsPayload() {
            return {
                enabled: document.getElementById('lb_enabled')?.checked,
                title: document.getElementById('lb_title')?.value || '',
                subtitle: document.getElementById('lb_subtitle')?.value || '',
                hide_modes: document.getElementById('lb_hide_modes')?.checked,
                default_period: document.getElementById('lb_default_period')?.value || 'month',
                rank_icon_pack: document.getElementById('lb_rank_icon_pack')?.value || 'classic',
                custom_rank_folder: document.getElementById('lb_custom_rank_folder')?.value || '',
                rows_limit: document.getElementById('lb_rows_limit')?.value || '25'
            };
        }

        // ===== SAVE ALL =====
        async function saveAll() {
            const btn = document.getElementById('saveBtn');
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span><?= e(t('admin.saving')) ?>';

            try {
                const hasLeaderboardForm = !!document.getElementById('lb_title');
                const hasBlocksEditor = !!document.getElementById('blocksContainer');
                const hasInfoEditor = !!document.getElementById('editorBlocks');

                if (hasLeaderboardForm && !hasBlocksEditor && !hasInfoEditor) {
                    const response = await fetch('/api/admin/leaderboard/save', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(getLeaderboardSettingsPayload())
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || <?= json_encode(t('admin.save_error')) ?>);
                    }
                    showToast(<?= json_encode(t('admin.allSaved')) ?>, true);
                } else {
                    const templateBlocks = [];
                    document.querySelectorAll('#blocksContainer .block-item').forEach(function(item, i) {
                        templateBlocks.push({ id: item.dataset.id, order: i, visible: item.querySelector('.block-visible').checked });
                    });

                    const r1 = await fetch('/api/admin/template/save', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ blocks: templateBlocks })
                    });
                    const res1 = await r1.json();

                    const r2 = await fetch('/api/admin/information/save', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ blocks: collectBlocks('editorBlocks') })
                    });
                    const res2 = await r2.json();

                    if (res1.success && res2.success) {
                        showToast(<?= json_encode(t('admin.allSaved')) ?>, true);
                    } else {
                        showToast((res1.message || '') + ' ' + (res2.message || ''), false);
                    }
                }
            } catch (err) {
                showToast(err?.message || <?= json_encode(t('admin.networkError')) ?>, false);
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        }

        async function saveLeaderboardSettings() {
            const data = getLeaderboardSettingsPayload();

            try {
                const response = await fetch('/api/admin/leaderboard/save', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message || <?= json_encode(t('admin.saved')) ?>, true);
                    const privateTitle = document.getElementById('privateModuleTitle');
                    const privatePack = document.getElementById('privateModulePack');
                    if (privateTitle) {
                        privateTitle.textContent = data.title || 'CS2 Leaderboard';
                    }
                    if (privatePack) {
                        privatePack.textContent = data.rank_icon_pack || 'classic';
                    }
                } else {
                    showToast(result.message || <?= json_encode(t('admin.save_error')) ?>, false);
                }
            } catch (err) {
                showToast(<?= json_encode(t('admin.networkError')) ?>, false);
            }
        }

        async function saveShopSettings() {
            const toast = new bootstrap.Toast(document.getElementById('saveToast'));
            try {
                const categories = JSON.parse(document.getElementById('shop_categories_json').value || '[]');
                const products = JSON.parse(document.getElementById('shop_products_json').value || '[]');
                const payload = {
                    enabled: document.getElementById('shop_enabled').checked,
                    title: document.getElementById('shop_title').value.trim(),
                    subtitle: document.getElementById('shop_subtitle').value.trim(),
                    modes_enabled: document.getElementById('shop_modes_enabled').checked,
                    modes: document.getElementById('shop_modes').value.split(',').map((item) => item.trim()).filter(Boolean),
                    benefits: [],
                    categories,
                    products
                };
                const response = await fetch('/api/admin/shop/save', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (!result.success) throw new Error(result.message || 'Save failed');
                document.getElementById('toastMessage').textContent = result.message || 'Saved';
                toast.show();
            } catch (e) {
                alert(e.message || 'Shop JSON is invalid');
            }
        }
    </script>
</body>
</html>
