<?php
$adminActivePage = 'punishment';
require_once ROOT_DIR . '/modules/punishment/runtime.php';

$settings = awesomePunishmentConfig($config);
$tr = static function (string $ru, string $en, ?string $uk = null, ?string $pl = null) use ($currentLang): string {
    return awesomePunishmentTr($currentLang, $ru, $en, $uk, $pl);
};
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($tr('Наказания', 'Punishment', 'Покарання', 'Kary')) ?> - <?= e($config['name'] ?? 'Awesome') ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260606c">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
</head>
<body class="admin-page">
<div class="container mt-4 mb-5">
    <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

    <section class="admin-hero admin-compact-hero">
        <div class="admin-hero__eyebrow"><?= e($tr('Модуль наказаний', 'Punishment module', 'Модуль покарань', 'Modul kar')) ?></div>
        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div>
                <h1><?= e($tr('Разбан, размут и правила снятия', 'Unban, unmute and redemption rules', 'Розбан, розмут і правила зняття', 'Unban, unmute i zasady odkupu')) ?></h1>
                <p><?= e($tr('Здесь задаётся, может ли игрок сам купить снятие наказания, и сколько это стоит. Снять вручную всё так же может только владелец проекта.', 'Configure whether players can buy punishment removal themselves and how much it costs. Manual removal is still reserved for the project owner.', 'Тут задається, чи може гравець сам купити зняття покарання, і скільки це коштує. Вручну зняти покарання все так само може тільки власник проєкту.', 'Tutaj ustawiasz, czy gracz moze sam wykupic zdjecie kary i ile to kosztuje. Reczne zdjecie kary nadal nalezy tylko do wlasciciela projektu.')) ?></p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="admin-soft-btn" href="/<?= e($currentLang) ?>/punishment" target="_blank"><i class="fas fa-gavel me-2"></i><?= e($tr('Открыть страницу', 'Open page', 'Відкрити сторінку', 'Otworz strone')) ?></a>
                <button type="button" class="admin-action-btn" onclick="savePunishment()"><i class="fas fa-save me-2"></i><?= e($tr('Сохранить настройки', 'Save settings', 'Зберегти налаштування', 'Zapisz ustawienia')) ?></button>
            </div>
        </div>
    </section>

    <div class="toast-container">
        <div id="saveToast" class="toast align-items-center text-bg-success border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="fas fa-check me-2"></i><span id="toastMessage"><?= e($tr('Сохранено', 'Saved', 'Збережено', 'Zapisano')) ?></span></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-6">
            <div class="admin-card h-100">
                <div class="admin-card__eyebrow"><?= e($tr('Платное снятие', 'Paid redemption', 'Платне зняття', 'Platny odkup')) ?></div>
                <div class="d-grid gap-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="allowPaidUnban" <?= !empty($settings['allow_paid_unban']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="allowPaidUnban"><?= e($tr('Разрешить покупку разбана', 'Allow paid unban', 'Дозволити купівлю розбану', 'Pozwol na platny unban')) ?></label>
                    </div>
                    <div>
                        <label class="form-label"><?= e($tr('Цена разбана', 'Unban price', 'Ціна розбану', 'Cena unbana')) ?></label>
                        <input class="form-control" id="priceUnban" type="number" min="0" step="0.01" value="<?= e((string)$settings['price_unban']) ?>">
                    </div>
                    <div>
                        <label class="form-label">Punishment source</label>
                        <select class="form-select" id="punishmentDriver">
                            <option value="auto" <?= ($settings['driver'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Auto detect</option>
                            <option value="adminsystem" <?= ($settings['driver'] ?? '') === 'adminsystem' ? 'selected' : '' ?>>Admin System</option>
                            <option value="iksadmin" <?= ($settings['driver'] ?? '') === 'iksadmin' ? 'selected' : '' ?>>IksAdmin</option>
                            <option value="iksadminnew" <?= ($settings['driver'] ?? '') === 'iksadminnew' ? 'selected' : '' ?>>IksAdmin New</option>
                            <option value="sourcebans" <?= ($settings['driver'] ?? '') === 'sourcebans' ? 'selected' : '' ?>>SourceBans</option>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="allowPaidUnmute" <?= !empty($settings['allow_paid_unmute']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="allowPaidUnmute"><?= e($tr('Разрешить покупку размута', 'Allow paid unmute', 'Дозволити купівлю розмуту', 'Pozwol na platny unmute')) ?></label>
                    </div>
                    <div>
                        <label class="form-label"><?= e($tr('Цена размута', 'Unmute price', 'Ціна розмуту', 'Cena unmute')) ?></label>
                        <input class="form-control" id="priceUnmute" type="number" min="0" step="0.01" value="<?= e((string)$settings['price_unmute']) ?>">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6">
            <div class="admin-card h-100">
                <div class="admin-card__eyebrow"><?= e($tr('Поведение модуля', 'Module behavior', 'Поведінка модуля', 'Zachowanie modulu')) ?></div>
                <div class="d-grid gap-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="punishmentEnabled" <?= !empty($settings['enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="punishmentEnabled"><?= e($tr('Модуль включён', 'Module enabled', 'Модуль увімкнено', 'Modul wlaczony')) ?></label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="showAllServers" <?= !empty($settings['show_all_servers']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="showAllServers"><?= e($tr('Показывать все серверы сразу', 'Show all servers together', 'Показувати всі сервери разом', 'Pokaz wszystkie serwery razem')) ?></label>
                    </div>
                    <div class="small text-muted">
                        <?= e($tr('Если это выключить, модуль будет пытаться показывать только локальные записи, а не глобальные. Для большинства проектов безопаснее держать включённым.', 'If disabled, the module will try to avoid global entries and show local records only. For most setups it is safer to keep this enabled.', 'Якщо це вимкнути, модуль намагатиметься уникати глобальних записів і показувати тільки локальні. Для більшості проєктів безпечніше тримати це увімкненим.', 'Jesli to wylaczysz, modul bedzie probowal unikac globalnych wpisow i pokazywac tylko lokalne. Dla wiekszosci projektow bezpieczniej zostawic to wlaczone.')) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
<script>
async function savePunishment() {
    const payload = {
        enabled: document.getElementById('punishmentEnabled').checked,
        allow_paid_unban: document.getElementById('allowPaidUnban').checked,
        allow_paid_unmute: document.getElementById('allowPaidUnmute').checked,
        price_unban: Number(document.getElementById('priceUnban').value || 0),
        price_unmute: Number(document.getElementById('priceUnmute').value || 0),
        driver: document.getElementById('punishmentDriver').value,
        show_all_servers: document.getElementById('showAllServers').checked
    };

    const response = await fetch('/api/admin/punishment/save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
        alert(result.message || 'Failed to save');
        return;
    }

    const toastNode = document.getElementById('saveToast');
    bootstrap.Toast.getOrCreateInstance(toastNode).show();
}
</script>
</body>
</html>
