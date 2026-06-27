<?php
/**
 * Install wizard - Step 1: Language selection.
 * PHP 8.1+
 * 
 * Author: untake
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title>Choose Language - Installation Wizard</title>
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/css/styles/install.css">
</head>
<body class="install-body">
    <div class="install-container">
        <?php $currentStep = 1; include __DIR__ . '/step_indicator.php'; ?>

        <div class="install-language-kicker">Awesome CMS Setup</div>
        <h2 class="install-title">Choose Your Installer Language</h2>
        <p class="install-desc">Pick the language for setup. The next steps will continue in the selected translation.</p>

        <form id="installForm">
            <div class="language-grid">
                <button type="button" class="language-btn" onclick="selectLang('en')" id="lang-en" aria-pressed="false">
                    <span class="language-btn__badge">EN</span>
                    <strong>English</strong>
                    <small>Default installer language</small>
                </button>
                <button type="button" class="language-btn" onclick="selectLang('ru')" id="lang-ru" aria-pressed="false">
                    <span class="language-btn__badge">RU</span>
                    <strong>Русский</strong>
                    <small>Полный мастер установки</small>
                </button>
                <button type="button" class="language-btn" onclick="selectLang('uk')" id="lang-uk" aria-pressed="false">
                    <span class="language-btn__badge">UK</span>
                    <strong>Українська</strong>
                    <small>Локалізований інсталятор</small>
                </button>
                <button type="button" class="language-btn" onclick="selectLang('pl')" id="lang-pl" aria-pressed="false">
                    <span class="language-btn__badge">PL</span>
                    <strong>Polski</strong>
                    <small>Konfiguracja po polsku</small>
                </button>
            </div>
            <input type="hidden" name="lang" id="selectedLang" value="">

            <div class="d-flex justify-content-between mt-4">
                <div></div>
                <button type="button" class="btn btn-primary" onclick="submitForm()">
                    Continue <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </form>
    </div>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        let selectedLanguage = '';

        function selectLang(lang) {
            selectedLanguage = lang;
            document.querySelectorAll('.language-btn').forEach(function(button) {
                button.classList.remove('selected');
                button.setAttribute('aria-pressed', 'false');
            });
            const selectedButton = document.getElementById('lang-' + lang);
            selectedButton.classList.add('selected');
            selectedButton.setAttribute('aria-pressed', 'true');
            document.getElementById('selectedLang').value = lang;
            localStorage.setItem('install_lang', lang);
        }

        localStorage.removeItem('install_lang');

        function submitForm() {
            if (!selectedLanguage) {
                alert('Please select a language');
                return;
            }
            window.location.href = '/' + selectedLanguage + '/install/step2';
        }

        selectLang('en');
    </script>
</body>
</html>
