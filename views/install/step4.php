<?php
/**
 * Install wizard - Step 4: Database settings
 * PHP 7.4+
 *
 * Author: untake
 * GitHub: https://github.com/untakebtw/awesome-cs2-cms
 * Discord: @yvw5
 */

$stepTextMap = [
    'en' => [
        'kicker' => 'Database connection',
        'desc' => 'The installer only connects the site database. Game-specific databases can be configured later from the admin panel.',
        'saveError' => 'Error saving configuration.',
        'loading' => 'Saving configuration...',
    ],
    'ru' => [
        'kicker' => 'Подключение базы данных',
        'desc' => 'Во время установки подключается только база сайта. Базы скинов и рангов можно настроить позже в админке.',
        'saveError' => 'Ошибка сохранения конфигурации.',
        'loading' => 'Сохраняем конфигурацию...',
    ],
    'uk' => [
        'kicker' => 'Підключення бази даних',
        'desc' => 'Під час встановлення підключається лише база сайту. Бази скінів та рангів можна налаштувати пізніше в адмінці.',
        'saveError' => 'Помилка збереження конфігурації.',
        'loading' => 'Зберігаємо конфігурацію...',
    ],
    'pl' => [
        'kicker' => 'Polaczenie z baza danych',
        'desc' => 'Podczas instalacji podlaczana jest tylko baza strony. Bazy skinow i rang skonfigurujesz pozniej w panelu admina.',
        'saveError' => 'Blad zapisu konfiguracji.',
        'loading' => 'Zapisywanie konfiguracji...',
    ],
];

$stepText = $stepTextMap[$currentLang] ?? $stepTextMap['en'];
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrfMetaTag() ?>
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($il['title']) ?></title>
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/css/styles/install.css">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
</head>
<body class="install-body">
    <div class="install-container">
        <?php $currentStep = 4; include __DIR__ . '/step_indicator.php'; ?>

        <div class="install-language-kicker"><?= e($stepText['kicker']) ?></div>
        <h2 class="install-title"><?= e($il['databaseSettings']) ?></h2>
        <p class="install-desc"><?= e($stepText['desc']) ?></p>

        <div id="errorMessage" class="alert alert-danger" style="display: none;"></div>

        <form id="installForm">
            <div class="install-field-card mb-4">
                <h5 class="text-light mb-3"><i class="fas fa-globe me-2"></i><?= e($il['siteDbSettings'] ?? 'Site Database') ?></h5>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><?= e($il['dbHost']) ?></label>
                        <input type="text" class="form-control" name="siteDbHost" id="siteDbHost" placeholder="<?= e($il['dbHostPlaceholder']) ?>" value="localhost" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><?= e($il['dbPort']) ?></label>
                        <input type="number" class="form-control" name="siteDbPort" id="siteDbPort" placeholder="<?= e($il['dbPortPlaceholder']) ?>" value="3306" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= e($il['dbUser']) ?></label>
                    <input type="text" class="form-control" name="siteDbUser" id="siteDbUser" placeholder="<?= e($il['dbUserPlaceholder']) ?>" value="root" required>
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= e($il['dbPassword']) ?></label>
                    <input type="password" class="form-control" name="siteDbPassword" id="siteDbPassword" placeholder="<?= e($il['dbPasswordPlaceholder']) ?>">
                </div>

                <div class="mb-0">
                    <label class="form-label"><?= e($il['siteDbName'] ?? 'Site Database Name') ?></label>
                    <input type="text" class="form-control" name="siteDbName" id="siteDbName" placeholder="<?= e($il['siteDbNamePlaceholder'] ?? 'awesome_site') ?>" value="awesome_site" required>
                    <small class="text-muted"><?= e($il['siteDbNameDesc'] ?? 'Database for site settings') ?></small>
                </div>
            </div>

            <div class="install-actions d-flex justify-content-between mt-4">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='/<?= e($currentLang) ?>/install/step3'">
                    <i class="fas fa-arrow-left me-2"></i> <?= e($il['back']) ?>
                </button>
                <button type="button" class="btn btn-success" id="finishBtn" onclick="submitForm()">
                    <i class="fas fa-check me-2"></i> <?= e($il['finish']) ?>
                </button>
            </div>
        </form>

        <div id="loadingSpinner" class="text-center mt-3" style="display: none;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden"><?= e($stepText['loading']) ?></span>
            </div>
            <div class="mt-3 text-muted"><?= e($stepText['loading']) ?></div>
        </div>
    </div>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        const savedData = JSON.parse(localStorage.getItem('install_data') || '{}');

        if (savedData.siteDbHost) document.getElementById('siteDbHost').value = savedData.siteDbHost;
        if (savedData.siteDbPort) document.getElementById('siteDbPort').value = savedData.siteDbPort;
        if (savedData.siteDbUser) document.getElementById('siteDbUser').value = savedData.siteDbUser;
        if (savedData.siteDbName) document.getElementById('siteDbName').value = savedData.siteDbName;

        async function submitForm() {
            const siteDbHost = document.getElementById('siteDbHost').value.trim();
            const siteDbPort = document.getElementById('siteDbPort').value.trim();
            const siteDbUser = document.getElementById('siteDbUser').value.trim();
            const siteDbPassword = document.getElementById('siteDbPassword').value;
            const siteDbName = document.getElementById('siteDbName').value.trim();

            if (!siteDbHost || !siteDbPort || !siteDbUser || !siteDbName) {
                alert('<?= e($il['fieldsRequired']) ?>');
                return;
            }

            savedData.siteDbHost = siteDbHost;
            savedData.siteDbPort = siteDbPort;
            savedData.siteDbUser = siteDbUser;
            savedData.siteDbPassword = siteDbPassword;
            savedData.siteDbName = siteDbName;
            savedData.websiteLang = '<?= e($currentLang) ?>';
            localStorage.setItem('install_data', JSON.stringify(savedData));

            document.getElementById('finishBtn').style.display = 'none';
            document.getElementById('loadingSpinner').style.display = 'block';

            try {
                const response = await fetch('/install/save-config', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify(savedData)
                });

                const rawResponse = await response.text();
                let data;
                try {
                    data = JSON.parse(rawResponse);
                } catch (parseError) {
                    data = {
                        success: false,
                        message: rawResponse.trim() || `Server returned HTTP ${response.status}`
                    };
                }

                if (response.ok && data.success) {
                    localStorage.removeItem('install_data');
                    localStorage.removeItem('install_lang');
                    window.location.href = '/<?= e($currentLang) ?>/install/step5';
                } else {
                    alert(data.message || `<?= e($stepText['saveError']) ?> (HTTP ${response.status})`);
                    document.getElementById('finishBtn').style.display = 'block';
                    document.getElementById('loadingSpinner').style.display = 'none';
                }
            } catch (error) {
                alert('<?= e($stepText['saveError']) ?>');
                document.getElementById('finishBtn').style.display = 'block';
                document.getElementById('loadingSpinner').style.display = 'none';
            }
        }
    </script>
</body>
</html>
