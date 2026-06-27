<?php
$isRuCookie = ($currentLang ?? 'en') === 'ru';
?>
<link rel="stylesheet" href="/modules/cookie-consent/assets/css/cookie-consent.css?v=cookie-20260526">
<div class="cookie-consent" id="cookieConsent" data-lang="<?= e($currentLang ?? 'en') ?>" hidden>
    <div class="cookie-consent__glass"></div>
    <div class="cookie-consent__content">
        <div class="cookie-consent__icon"><i class="fas fa-cookie-bite"></i></div>
        <div class="cookie-consent__copy">
            <strong><?= e($isRuCookie ? 'Cookies на сайте' : 'Website cookies') ?></strong>
            <p><?= e($isRuCookie ? 'Мы используем необходимые cookies для входа, защиты от банов и сохранения выбора. Дополнительные cookies включаются только после согласия.' : 'We use required cookies for sign-in, bans protection and remembering preferences. Optional cookies are enabled only after consent.') ?></p>
            <div class="cookie-consent__settings" id="cookieSettings" hidden>
                <label><input type="checkbox" checked disabled> <?= e($isRuCookie ? 'Необходимые' : 'Required') ?></label>
                <label><input type="checkbox" id="cookieAnalytics"> <?= e($isRuCookie ? 'Аналитика' : 'Analytics') ?></label>
                <label><input type="checkbox" id="cookieMarketing"> <?= e($isRuCookie ? 'Маркетинг' : 'Marketing') ?></label>
            </div>
        </div>
        <div class="cookie-consent__actions">
            <button type="button" class="cookie-btn cookie-btn--ghost" data-cookie-settings><?= e($isRuCookie ? 'Настройки' : 'Settings') ?></button>
            <button type="button" class="cookie-btn cookie-btn--soft" data-cookie-necessary><?= e($isRuCookie ? 'Только нужные' : 'Required only') ?></button>
            <button type="button" class="cookie-btn cookie-btn--main" data-cookie-accept><?= e($isRuCookie ? 'Принять' : 'Accept') ?></button>
        </div>
    </div>
</div>
<script src="/modules/cookie-consent/assets/js/cookie-consent.js?v=cookie-20260526" defer></script>
