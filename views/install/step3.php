<?php
/**
 * Install wizard - Step 3: Steam settings
 * PHP 8.1+
 *
 * Author: untake
 * GitHub: https://github.com/untakebtw/awesome-cs2-cms
 * Discord: @yvw5
 */

$stepTextMap = [
    'en' => [
        'kicker' => 'Steam owner verification',
        'desc' => 'Connect your Steam account so the installer can save the main administrator profile.',
        'steamIdHint' => 'Your SteamID64 (17 digits). Find it at',
        'invalidSteamId' => 'Invalid SteamID64 format. It must be 17 digits and start with 7656119.',
        'connectionError' => 'Connection error.',
        'verifyFirst' => 'Please verify your Steam profile first.',
    ],
    'ru' => [
        'kicker' => 'Проверка владельца Steam',
        'desc' => 'Подключите свой Steam, чтобы мастер сохранил профиль главного администратора.',
        'steamIdHint' => 'Ваш SteamID64 (17 цифр). Найти его можно на',
        'invalidSteamId' => 'Неверный формат SteamID64. Нужно 17 цифр и начало с 7656119.',
        'connectionError' => 'Ошибка соединения.',
        'verifyFirst' => 'Сначала подтвердите свой Steam профиль.',
    ],
    'uk' => [
        'kicker' => 'Перевірка власника Steam',
        'desc' => 'Підключіть свій Steam, щоб інсталятор зберіг профіль головного адміністратора.',
        'steamIdHint' => 'Ваш SteamID64 (17 цифр). Знайти його можна на',
        'invalidSteamId' => 'Невірний формат SteamID64. Потрібно 17 цифр і початок з 7656119.',
        'connectionError' => "Помилка з'єднання.",
        'verifyFirst' => 'Спочатку підтвердьте свій Steam профіль.',
    ],
    'pl' => [
        'kicker' => 'Weryfikacja wlasciciela Steam',
        'desc' => 'Podlacz swoje konto Steam, aby instalator zapisal profil glownego administratora.',
        'steamIdHint' => 'Twoj SteamID64 (17 cyfr). Znajdziesz go na',
        'invalidSteamId' => 'Nieprawidlowy format SteamID64. Musi miec 17 cyfr i zaczynac sie od 7656119.',
        'connectionError' => 'Blad polaczenia.',
        'verifyFirst' => 'Najpierw zweryfikuj swoj profil Steam.',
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
        <?php $currentStep = 3; include __DIR__ . '/step_indicator.php'; ?>

        <div class="install-language-kicker"><?= e($stepText['kicker']) ?></div>
        <h2 class="install-title"><?= e($il['steamSettings']) ?></h2>
        <p class="install-desc"><?= e($stepText['desc']) ?></p>

        <form id="installForm">
            <div class="install-form-stack">
                <div class="install-field-card">
                    <label class="form-label"><?= e($il['steamApiKey']) ?></label>
                    <input type="text" class="form-control" name="steamApiKey" id="steamApiKey" placeholder="<?= e($il['steamApiKeyPlaceholder']) ?>">
                    <small class="text-muted"><?= $il['steamApiKeyDesc'] ?></small>
                </div>

                <div class="install-field-card">
                    <label class="form-label">SteamID64</label>
                    <input type="text" class="form-control" name="steamId" id="steamIdInput" placeholder="76561198012345678">
                    <small class="text-muted"><?= e($stepText['steamIdHint']) ?> <a href="https://steamid.io" target="_blank">steamid.io</a></small>
                </div>
            </div>

            <button type="button" class="btn btn-warning w-100 mb-3 mt-3" onclick="verifySteam()">
                <i class="fab fa-steam me-2"></i> <?= e($il['verifySteam']) ?>
            </button>

            <div id="verificationResult" class="verification-result">
                <img id="playerAvatar" class="verified-avatar" src="" alt="" style="display: none;">
                <p id="playerNickname" class="text-center text-light mb-1" style="display: none;"></p>
                <p id="verificationText" class="text-center mb-0"></p>
            </div>

            <div class="install-actions d-flex justify-content-between mt-4">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='/<?= e($currentLang) ?>/install/step2'">
                    <i class="fas fa-arrow-left me-2"></i> <?= e($il['back']) ?>
                </button>
                <button type="button" class="btn btn-primary" id="nextBtn" onclick="submitForm()" disabled>
                    <?= e($il['next']) ?> <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </form>
    </div>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        let isVerified = false;

        const savedData = JSON.parse(localStorage.getItem('install_data') || '{}');
        if (savedData.steamApiKey) document.getElementById('steamApiKey').value = savedData.steamApiKey;
        if (savedData.steamId) document.getElementById('steamIdInput').value = savedData.steamId;

        async function verifySteam() {
            const steamId64 = document.getElementById('steamIdInput').value.trim();
            const steamApiKey = document.getElementById('steamApiKey').value.trim();

            if (!steamId64 || !steamApiKey) {
                alert('<?= e($il['fieldsRequired']) ?>');
                return;
            }

            if (!/^7656119\d{10}$/.test(steamId64)) {
                const resultDiv = document.getElementById('verificationResult');
                resultDiv.style.display = 'block';
                resultDiv.className = 'verification-result verification-failed';
                document.getElementById('verificationText').textContent = '<?= e($stepText['invalidSteamId']) ?>';
                return;
            }

            const btn = document.querySelector('.btn-warning');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> <?= e($il['verifying']) ?>';

            try {
                const currentLang = '<?= $currentLang ?>';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const response = await fetch('/' + currentLang + '/install/verify-steam', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken},
                    body: JSON.stringify({apikey: steamApiKey, steamid: steamId64})
                });
                const data = await response.json();

                const resultDiv = document.getElementById('verificationResult');
                const avatarImg = document.getElementById('playerAvatar');
                const nicknameP = document.getElementById('playerNickname');
                const textP = document.getElementById('verificationText');

                resultDiv.style.display = 'block';

                if (data.success && data.player) {
                    resultDiv.className = 'verification-result verification-success';
                    if (data.player.avatarfull) {
                        avatarImg.src = data.player.avatarfull;
                        avatarImg.style.display = 'block';
                    } else {
                        avatarImg.removeAttribute('src');
                        avatarImg.style.display = 'none';
                    }
                    nicknameP.replaceChildren();
                    nicknameP.appendChild(document.createTextNode(String(data.player.personaname || '')));
                    nicknameP.appendChild(document.createElement('br'));
                    const small = document.createElement('small');
                    small.textContent = '(' + steamId64 + ')';
                    nicknameP.appendChild(small);
                    nicknameP.style.display = 'block';
                    textP.textContent = '<?= e($il['verified']) ?>';
                    isVerified = true;
                    document.getElementById('nextBtn').disabled = false;

                    savedData.steamId = steamId64;
                    savedData.steamApiKey = steamApiKey;
                    savedData.steamAvatar = data.player.avatarfull;
                    savedData.steamNickname = data.player.personaname;
                    localStorage.setItem('install_data', JSON.stringify(savedData));
                } else {
                    resultDiv.className = 'verification-result verification-failed';
                    avatarImg.style.display = 'none';
                    nicknameP.style.display = 'none';
                    textP.textContent = data.error || '<?= e($il['notVerified']) ?>';
                    isVerified = false;
                    document.getElementById('nextBtn').disabled = true;
                }
            } catch (error) {
                const resultDiv = document.getElementById('verificationResult');
                resultDiv.style.display = 'block';
                resultDiv.className = 'verification-result verification-failed';
                document.getElementById('verificationText').textContent = '<?= e($stepText['connectionError']) ?>';
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fab fa-steam me-2"></i> <?= e($il['verifySteam']) ?>';
            }
        }

        function submitForm() {
            if (!isVerified) {
                alert('<?= e($stepText['verifyFirst']) ?>');
                return;
            }

            window.location.href = '/<?= e($currentLang) ?>/install/step4';
        }
    </script>
</body>
</html>
