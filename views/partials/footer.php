<?php
/**
 * Footer partial - 3-column layout with glassmorphism.
 * 
 * Author: untake
 * GitHub: https://github.com/untakebtw
 * Discord: @yvw5
 */
$footerConfig = $config['footer'] ?? [];
$footerText = $footerConfig['text'] ?? '';
$footerLinks = $footerConfig['links'] ?? [];
$footerGroups = $footerConfig['groups'] ?? [];
$social = $footerConfig['social'] ?? [];

$footerNavLinks = $config['navigation']['footer'] ?? [];
$footerExtraLinks = is_array($footerLinks) ? $footerLinks : [];
$publicAllowedPaths = ['/', '/skins', '/legal'];
// Remove duplicates by path
$seenFooterPaths = [];
$footerNavLinks = array_filter($footerNavLinks, function($link) use (&$seenFooterPaths, $publicAllowedPaths) {
    $path = $link['path'] ?? '';
    if (!in_array($path, $publicAllowedPaths, true)) return false;
    if (isset($seenFooterPaths[$path])) return false;
    $seenFooterPaths[$path] = true;
    return true;
});
usort($footerNavLinks, function($a, $b) { return ($a['sort'] ?? 0) - ($b['sort'] ?? 0); });

foreach ($footerExtraLinks as $link) {
    if (!is_array($link)) {
        continue;
    }
    $name = trim((string)($link['name'] ?? $link['title'] ?? ''));
    $path = trim((string)($link['path'] ?? $link['url'] ?? ''));
    if ($name === '' || $path === '') {
        continue;
    }
    $footerNavLinks[] = [
        'name' => $name,
        'path' => $path,
        'sort' => (int)($link['sort'] ?? (count($footerNavLinks) + 100)),
        'icon' => (string)($link['icon'] ?? ''),
    ];
}

$seenFooterPaths = [];
$footerNavLinks = array_values(array_filter($footerNavLinks, function($link) use (&$seenFooterPaths, $publicAllowedPaths) {
    $path = (string)($link['path'] ?? '');
    $name = (string)($link['name'] ?? '');
    if (!in_array($path, $publicAllowedPaths, true)) return false;
    $key = strtolower($path . '|' . $name);
    if ($path === '' || isset($seenFooterPaths[$key])) return false;
    $seenFooterPaths[$key] = true;
    return true;
}));
usort($footerNavLinks, function($a, $b) { return ($a['sort'] ?? 0) - ($b['sort'] ?? 0); });

$socialIcons = [
    'discord'  => 'fab fa-discord',
    'telegram' => 'fab fa-telegram-plane',
    'youtube'  => 'fab fa-youtube',
    'github'   => 'fab fa-github',
];
$supportEmail = sanitizeEmailAddress((string)($config['support_email'] ?? ''));
$businessEmail = sanitizeEmailAddress((string)($config['business_email'] ?? ''));
$hasLegalFooterLink = false;
foreach ($footerNavLinks as $footerLinkCheck) {
    if ((string)($footerLinkCheck['path'] ?? '') === '/legal') {
        $hasLegalFooterLink = true;
        break;
    }
}
if (!$hasLegalFooterLink) {
    $footerNavLinks[] = [
        'name' => 'Legal',
        'path' => '/legal',
        'sort' => 999,
        'icon' => '',
    ];
    usort($footerNavLinks, function($a, $b) { return ($a['sort'] ?? 0) - ($b['sort'] ?? 0); });
}

if (!is_array($footerGroups) || empty($footerGroups)) {
    $footerGroups = [['links' => $footerNavLinks]];
}

$normalizedFooterGroups = [];
foreach ($footerGroups as $group) {
    $groupLinks = [];
    foreach ((array)($group['links'] ?? []) as $link) {
        if (!is_array($link)) {
            continue;
        }
        $name = trim((string)($link['name'] ?? ''));
        $path = trim((string)($link['path'] ?? ''));
        if ($name === '' || $path === '') {
            continue;
        }
        $groupLinks[] = [
            'name' => $name,
            'path' => $path,
            'sort' => (int)($link['sort'] ?? 0),
        ];
    }
    usort($groupLinks, function($a, $b) { return ($a['sort'] ?? 0) - ($b['sort'] ?? 0); });
    if (!empty($groupLinks)) {
        $normalizedFooterGroups[] = $groupLinks;
    }
}
if (empty($normalizedFooterGroups)) {
    $normalizedFooterGroups[] = $footerNavLinks;
}

$contactMenu = [];
if ($supportEmail !== '') {
    $contactMenu[] = [
        'id' => 'support',
        'label' => $tr('Поддержка', 'Support', 'Підтримка', 'Support'),
        'email' => $supportEmail,
    ];
}
if ($businessEmail !== '') {
    $contactMenu[] = [
        'id' => 'business',
        'label' => $tr('Бизнес-контакты', 'Business contacts', 'Бізнес-контакти', 'Business contacts'),
        'email' => $businessEmail,
    ];
}
$jsonScriptFlags = JSON_UNESCAPED_UNICODE
    | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG
    | JSON_HEX_AMP
    | JSON_HEX_APOS
    | JSON_HEX_QUOT;
?>

<footer class="glass-footer">
    <div class="container">
        <div class="footer-grid footer-grid--split">
            <div class="footer-brand-column">
                <div class="footer-site-name"><?= e($config['name'] ?? 'Awesome') ?></div>
                <div class="footer-user-text footer-site-text">
                    <?= $footerText ? e($footerText) : e(t('footer.yourInfoHere')) ?>
                </div>
                <?php if (!empty(array_filter($social, static fn($value) => trim((string)$value) !== ''))): ?>
                    <div class="footer-social-list footer-social-list--left">
                        <?php foreach ($socialIcons as $key => $icon):
                            $socialHref = sanitizePublicExternalUrl((string)($social[$key] ?? ''), ['https']);
                            if ($socialHref !== ''): ?>
                                <a href="<?= e($socialHref) ?>" target="_blank" rel="noopener noreferrer" class="footer-social-link-icon" title="<?= ucfirst($key) ?>">
                                    <i class="<?= e($icon) ?>"></i>
                                </a>
                            <?php endif;
                        endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="footer-links-column">
                <div class="footer-links-stack footer-links-stack--rows">
                    <?php foreach ($normalizedFooterGroups as $groupLinks): ?>
                        <div class="footer-links-row">
                            <?php foreach ($groupLinks as $fLink): ?>
                                <?php
                                    $footerHref = (string)($fLink['path'] ?? '#');
                                    if (!preg_match('~^https?://~i', $footerHref)) {
                                        $footerHref = '/' . $currentLang . $footerHref;
                                    }
                                ?>
                                <a href="<?= e($footerHref) ?>" class="footer-nav-link">
                                    <?= e($fLink['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <small>&copy; <?= date('Y') ?> <span style="color: #fff;"><?= e($config['name'] ?? 'CS2 WeaponPaints') ?></span></small>
            <div class="footer-bottom-actions">
                <?php foreach ($contactMenu as $item): ?>
                    <button
                        class="footer-contact-trigger"
                        type="button"
                        data-bs-toggle="modal"
                        data-bs-target="#footerContactModal-<?= e($item['id']) ?>"
                    >
                        <?= e($item['label']) ?>
                        <i class="fas fa-chevron-right"></i>
                    </button>
                <?php endforeach; ?>
                <a href="/<?= e($currentLang) ?>/legal" class="footer-contact-trigger footer-contact-trigger--link">Legal</a>
            </div>
        </div>
    </div>
</footer>

<?php foreach ($contactMenu as $item): ?>
    <div class="modal fade footer-contact-modal" id="footerContactModal-<?= e($item['id']) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content footer-contact-modal__content">
                <div class="modal-header footer-contact-modal__header">
                    <div>
                        <div class="footer-contact-modal__eyebrow"><?= e(($currentLang === 'ru') ? 'Контакты' : 'Contacts') ?></div>
                        <h5 class="modal-title footer-contact-modal__title"><?= e($item['label']) ?></h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body footer-contact-modal__body">
                    <p class="footer-contact-modal__text">
                        <?= e(($currentLang === 'ru') ? 'Ты можешь скопировать почту вручную или кнопкой ниже.' : 'You can copy the email manually or with the button below.') ?>
                    </p>
                    <label class="footer-contact-modal__field">
                        <span>Email</span>
                        <input
                            type="text"
                            readonly
                            value="<?= e($item['email']) ?>"
                            id="footerContactInput-<?= e($item['id']) ?>"
                            onclick="this.select()"
                        >
                    </label>
                </div>
                <div class="modal-footer footer-contact-modal__footer">
                    <button type="button" class="footer-contact-modal__button footer-contact-modal__button--secondary" data-bs-dismiss="modal">
                        <?= e(($currentLang === 'ru') ? 'Закрыть' : 'Close') ?>
                    </button>
                    <button type="button" class="footer-contact-modal__button" onclick="copyFooterContact('footerContactInput-<?= e($item['id']) ?>')">
                        <?= e(($currentLang === 'ru') ? 'Скопировать' : 'Copy') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php
$cookieConsentPartial = awesomeModuleFile('cookie-consent', 'partial.php');
if ($cookieConsentPartial !== null) {
    require $cookieConsentPartial;
}
?>

<script>
    (function() {
        document.body.classList.remove('light-theme');
        document.documentElement.classList.remove('light-theme');
        localStorage.removeItem('theme');
    })();
</script>

<div class="app-toast-stack" id="appToastStack"></div>
<script>
    window.AWESOME_CSRF_TOKEN = <?= jsonForHtml(getCsrfToken()) ?>;
    (function() {
        const nativeFetch = window.fetch ? window.fetch.bind(window) : null;
        if (!nativeFetch) return;
        window.fetch = function(resource, init) {
            const options = init ? Object.assign({}, init) : {};
            const method = String(options.method || 'GET').toUpperCase();
            if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
                const headers = new Headers(options.headers || {});
                if (!headers.has('X-CSRF-Token') && window.AWESOME_CSRF_TOKEN) {
                    headers.set('X-CSRF-Token', window.AWESOME_CSRF_TOKEN);
                }
                options.headers = headers;
            }
            return nativeFetch(resource, options);
        };
    })();

    function showAppToast(message, type = 'info') {
        const stack = document.getElementById('appToastStack');
        if (!stack) return alert(message);
        const toast = document.createElement('div');
        toast.className = 'app-toast app-toast--' + type;
        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + (type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info');
        const text = document.createElement('span');
        text.textContent = String(message || '');
        toast.appendChild(icon);
        toast.appendChild(text);
        stack.appendChild(toast);
        setTimeout(() => toast.classList.add('is-visible'), 20);
        setTimeout(() => {
            toast.classList.remove('is-visible');
            setTimeout(() => toast.remove(), 220);
        }, 4200);
    }

    function renderNotificationList(items, unread) {
        const list = document.getElementById('notificationList');
        const badge = document.getElementById('notificationBadge');
        if (badge) {
            badge.hidden = !unread;
            badge.textContent = unread || '';
        }
        if (!list) return;
        if (!items || !items.length) {
            list.innerHTML = '<div class="notification-empty"><?= ($currentLang === "ru") ? "Пока пусто" : "Nothing here yet" ?></div>';
            return;
        }
        list.innerHTML = items.map(item => (
            (function() {
                const iconClass = getNotificationIcon(item);
                const moduleLabel = getNotificationModuleLabel(item);
                return '<button type="button" class="notification-item ' + (!item.is_read ? 'is-unread' : '') + '" onclick="openNotification(' + item.id + ')">' +
                    '<span class="notification-item__icon"><i class="' + iconClass + '"></i></span>' +
                    '<span><strong>' + escapeHtml(String(item.title || '')) + '</strong><small>' + escapeHtml(String(item.message || '')) + '</small>' + (moduleLabel ? '<small>' + moduleLabel + '</small>' : '') + '</span>' +
                '</button>';
            })()
        )).join('');
    }

    function getNotificationIcon(item) {
        const moduleName = String(item?.module || '').toLowerCase();
        const typeName = String(item?.type || '').toLowerCase();
        if (moduleName === 'shop') return 'fa-solid fa-bag-shopping';
        if (moduleName === 'payments') return 'fa-solid fa-wallet';
        if (moduleName === 'punishment') return 'fa-solid fa-gavel';
        if (moduleName === 'report' || moduleName === 'reports') return 'fa-solid fa-flag';
        if (typeName === 'success') return 'fa-solid fa-circle-check';
        if (typeName === 'error') return 'fa-solid fa-circle-exclamation';
        return 'fa-solid fa-bell';
    }

    function getNotificationModuleLabel(item) {
        const moduleName = String(item?.module || '').toLowerCase();
        switch (moduleName) {
            case 'shop':
                return 'Shop';
            case 'payments':
                return 'Payments';
            case 'punishment':
                return 'Punishment';
            case 'report':
            case 'reports':
                return 'Report';
            default:
                return '';
        }
    }

    function getNotificationUrl(item) {
        const payload = item && item.payload && typeof item.payload === 'object' ? item.payload : {};
        if (payload.url) {
            return String(payload.url);
        }
        switch (String(item.module || '')) {
            case 'payments':
                return '/<?= e($currentLang) ?>/shop';
            case 'shop':
                return '/<?= e($currentLang) ?>/shop';
            case 'punishment':
                return '/<?= e($currentLang) ?>/punishment';
            case 'report':
            case 'reports':
                return '/<?= e($currentLang) ?>/report';
            case 'admin':
                return '/<?= e($currentLang) ?>/admin';
            default:
                return '';
        }
    }

    function openNotification(id) {
        fetch('/api/notifications/list')
            .then(res => res.json())
            .then(res => {
                if (!res.success) return;
                const item = (res.notifications || []).find(entry => Number(entry.id) === Number(id));
                return markNotificationRead(id, item || null);
            })
            .catch(() => markNotificationRead(id, null));
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }

    function loadNotifications() {
        fetch('/api/notifications/list')
            .then(res => res.json())
            .then(res => { if (res.success) renderNotificationList(res.notifications, res.unread); })
            .catch(() => {});
    }

    function markNotificationRead(id, item = null) {
        fetch('/api/notifications/read', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id})
        }).then(() => {
            loadNotifications();
            const targetUrl = item ? getNotificationUrl(item) : '';
            if (targetUrl) {
                window.location.href = targetUrl;
            }
        });
    }

    function markAllNotificationsRead() {
        fetch('/api/notifications/read-all', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({})
        }).then(() => loadNotifications());
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!document.getElementById('notificationBadge')) {
            return;
        }
        loadNotifications();
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                loadNotifications();
            }
        }, 15000);
    });

    async function copyFooterContact(inputId) {
        const input = document.getElementById(inputId);
        if (!input) return;
        input.focus();
        input.select();
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                await navigator.clipboard.writeText(input.value);
            } else {
                document.execCommand('copy');
            }
            showAppToast(<?= json_encode(($currentLang === 'ru') ? 'Почта скопирована' : 'Email copied', $jsonScriptFlags) ?>, 'info');
        } catch (e) {
            showAppToast(<?= json_encode(($currentLang === 'ru') ? 'Не удалось скопировать автоматически' : 'Could not copy automatically', $jsonScriptFlags) ?>, 'error');
        }
    }
</script>

<?php if ($user && awesomeModuleFile('payments', 'providers.php') !== null): ?>
<!-- Deposit Modal (Glassmorphism Pro) -->
<?php
require_once awesomeModuleFile('payments', 'providers.php');
$offerUrl = '/' . $currentLang . '/legal?section=offer';
try {
    $depPdo = getPaymentsPdo($config);
    initPaymentsDatabase($depPdo);
    $depPresets = $depPdo->query("SELECT * FROM ready_sums ORDER BY sort_order ASC, amount ASC")->fetchAll(PDO::FETCH_ASSOC);
    $depCurrencies = $depPdo->query("SELECT * FROM currencies ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $depMethods = $depPdo->query("
        SELECT pm.*, c.code as currency_code, c.name as currency_name
        FROM payment_methods pm
        JOIN currencies c ON pm.currency_id = c.id
        WHERE pm.is_active = 1
        ORDER BY pm.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    $depInstructions = sanitizeTrustedHtmlFragment(getPaymentSetting($depPdo, 'info_instructions', ''));
    $depBaseName = getPaymentSetting($depPdo, 'base_currency_name', 'Yoom');
    $depSymbol = getPaymentSetting($depPdo, 'base_currency_symbol', 'Yu');
} catch (Exception $e) {
    $depPresets = [];
    $depCurrencies = [];
    $depMethods = [];
    $depInstructions = '';
    $depBaseName = 'Yoom';
    $depSymbol = 'Yu';
}
$depT = static function (array $map) use ($currentLang): string {
    return (string)($map[$currentLang] ?? $map['en'] ?? reset($map) ?? '');
};
?>
<div class="modal fade" id="depositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg deposit-dialog">
        <div class="modal-content deposit-modal-content deposit-modal-v2">
            <div class="modal-header deposit-modal-header border-0">
                <div>
                    <h5 class="modal-title deposit-modal-title"><i class="fa-solid fa-wallet text-info me-2"></i><?= e($depT(['ru' => 'Пополнение баланса', 'uk' => 'Поповнення балансу', 'pl' => 'Doladowanie salda', 'en' => 'Top up balance'])) ?></h5>
                    <div class="deposit-modal-subtitle"><?= e($depT(['ru' => 'Выбери валюту оплаты, сумму и способ пополнения', 'uk' => 'Оберіть валюту оплати, суму та спосіб поповнення', 'pl' => 'Wybierz walute, kwote i metode platnosci', 'en' => 'Choose payment currency, amount and payment method'])) ?></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body deposit-modal-body">
                <div class="deposit-stepper" aria-hidden="true">
                    <span class="active"></span>
                    <span></span>
                    <span></span>
                </div>

                <section id="depositStep1" class="deposit-step-panel active">
                    <div class="deposit-step-head">
                        <span>STEP 1</span>
                        <strong><?= e($depT(['ru' => 'Валюта и сумма оплаты', 'uk' => 'Валюта та сума оплати', 'pl' => 'Waluta i kwota platnosci', 'en' => 'Currency and payment amount'])) ?></strong>
                    </div>

                    <div class="deposit-pay-editor">
                        <label class="deposit-amount-card deposit-amount-card--input">
                            <span><?= e($depT(['ru' => 'Вы платите', 'uk' => 'Ви сплачуєте', 'pl' => 'Placisz', 'en' => 'You pay'])) ?></span>
                            <input type="number" min="0" step="0.01" id="depositExternalAmountInput" placeholder="0.00" inputmode="decimal" oninput="handleExternalAmountInput()">
                        </label>
                        <button type="button" class="deposit-currency-current" id="depositCurrencyCurrent" onclick="focusCurrencyPicker()">
                            <span><?= e($depT(['ru' => 'Валюта', 'uk' => 'Валюта', 'pl' => 'Waluta', 'en' => 'Currency'])) ?></span>
                            <strong id="depositSelectedCurrencyLabel">-</strong>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                    </div>

                    <div class="deposit-currency-grid deposit-currency-menu" id="depositCurrencyOptions"></div>

                    <div class="deposit-quick-title"><?= e($depT(['ru' => 'Быстро получить', 'uk' => 'Швидко отримати', 'pl' => 'Szybko otrzymasz', 'en' => 'Quick receive'])) ?></div>
                    <div class="preset-sums-grid deposit-preset-grid">
                        <?php foreach ($depPresets as $pres): ?>
                            <button type="button" class="preset-btn <?= $pres['is_popular'] ? 'popular' : '' ?>" data-yu="<?= e((string)$pres['amount']) ?>" onclick="setDepositAmount(<?= (float)$pres['amount'] ?>)">
                                <span><?= number_format((float)$pres['amount']) ?> <?= e($depSymbol) ?></span>
                                <?php if ($pres['is_popular']): ?><i class="fa-solid fa-fire"></i><?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="deposit-step-head deposit-step-head--promo">
                        <span><?= ($currentLang === 'ru') ? 'PROMO' : 'PROMO' ?></span>
                        <strong><?= e($depT(['ru' => 'Промокод и бонусы', 'uk' => 'Промокод і бонуси', 'pl' => 'Kod promocyjny i bonusy', 'en' => 'Promo code and bonuses'])) ?></strong>
                    </div>

                    <div class="deposit-promo-row">
                        <input type="text" id="depositPromoInput" class="admin-input" placeholder="PROMO10" oninput="applyDepositPromo()">
                        <button type="button" class="admin-btn px-3" onclick="applyDepositPromo()"><i class="fa-solid fa-check"></i></button>
                    </div>
                    <div id="depositPublicPromos" class="deposit-public-promos" style="display: none;"></div>
                    <div id="promoFeedback" class="promo-feedback" style="display: none;"></div>

                    <div class="deposit-conversion-flow" id="depositConversionFlow">
                        <div class="deposit-conversion-card">
                            <span><?= e($depT(['ru' => 'Оплата', 'uk' => 'Оплата', 'pl' => 'Platnosc', 'en' => 'Payment'])) ?></span>
                            <strong id="depositPayPreview">0.00</strong>
                        </div>
                        <div class="deposit-conversion-card deposit-conversion-card--accent">
                            <span><?= e($depT(['ru' => 'Вы получаете', 'uk' => 'Ви отримуєте', 'pl' => 'Otrzymujesz', 'en' => 'You receive'])) ?></span>
                            <strong id="depositReceivePreview">0.00 <?= e($depSymbol) ?></strong>
                        </div>
                    </div>

                    <button type="button" class="btn-deposit-next w-100" onclick="goToStep2()">
                        <?= e($depT(['ru' => 'Перейти к способам оплаты', 'uk' => 'Перейти до способів оплати', 'pl' => 'Przejdz do metod platnosci', 'en' => 'Continue to payment methods'])) ?>
                    </button>
                </section>

                <section id="depositStep2" class="deposit-step-panel" style="display: none;">
                    <div class="deposit-step-head deposit-step-head--row">
                        <div>
                            <span>STEP 2</span>
                            <strong><?= e($depT(['ru' => 'Способ оплаты', 'uk' => 'Спосіб оплати', 'pl' => 'Metoda platnosci', 'en' => 'Payment method'])) ?></strong>
                        </div>
                        <?php if ($depInstructions !== ''): ?>
                            <button type="button" class="btn-info-instructions" onclick="openDepositInstructionsModal()" title="<?= e($depT(['ru' => 'Инструкция', 'uk' => 'Інструкція', 'pl' => 'Instrukcja', 'en' => 'Instructions'])) ?>">
                                <i class="fa-solid fa-circle-info"></i><span><?= e($depT(['ru' => 'Как подключить и оплатить', 'uk' => 'Як підключити та оплатити', 'pl' => 'Jak podlaczyc i oplacic', 'en' => 'How it works'])) ?></span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="deposit-choice-summary">
                        <span><?= e($depT(['ru' => 'Выбрано', 'uk' => 'Вибрано', 'pl' => 'Wybrano', 'en' => 'Selected'])) ?></span>
                        <strong id="methodStepAmount">0.00</strong>
                    </div>

                    <div class="deposit-helper-note">
                        <i class="fa-solid fa-circle-info"></i>
                        <span><?= e($depT([
                            'ru' => 'Сначала показываются самые удобные способы. AIFO.PRO стоит выше, потому что его проще подключить и там доступен Stripe.',
                            'uk' => 'Спочатку показуються найзручніші способи. AIFO.PRO вище, бо його простіше підключити і там доступний Stripe.',
                            'pl' => 'Najwygodniejsze metody sa pokazywane pierwsze. AIFO.PRO jest wyzej, bo latwiej go podlaczyc i ma Stripe.',
                            'en' => 'The quickest options are shown first. AIFO.PRO is prioritized because setup is simpler and Stripe is available there.'
                        ])) ?></span>
                    </div>

                    <div class="payment-methods-list" id="methodsContainer"></div>

                    <div class="deposit-actions-row">
                        <button type="button" class="deposit-back-btn" onclick="goToStep1()"><?= e($depT(['ru' => 'Назад', 'uk' => 'Назад', 'pl' => 'Wstecz', 'en' => 'Back'])) ?></button>
                        <button type="button" class="btn-deposit-next" onclick="goToStep3()">
                            <?= e($depT(['ru' => 'Продолжить', 'uk' => 'Продовжити', 'pl' => 'Kontynuuj', 'en' => 'Continue'])) ?>
                        </button>
                    </div>
                </section>

                <section id="depositStep3" class="deposit-step-panel" style="display: none;">
                    <div class="deposit-step-head">
                        <span>STEP 3</span>
                        <strong><?= e($depT(['ru' => 'Подтверждение оплаты', 'uk' => 'Підтвердження оплати', 'pl' => 'Potwierdzenie platnosci', 'en' => 'Confirm payment'])) ?></strong>
                    </div>

                    <div class="deposit-summary-box deposit-confirm-box">
                        <div class="deposit-confirm-provider">
                            <div class="deposit-confirm-provider__logo">
                                <img src="/images/awesome/awesome_logo.png" alt="" id="confirmMethodLogo" class="deposit-confirm-provider__img">
                            </div>
                            <div class="deposit-confirm-provider__meta">
                                <span><?= e($depT(['ru' => 'Способ оплаты', 'uk' => 'Спосіб оплати', 'pl' => 'Metoda platnosci', 'en' => 'Payment method'])) ?></span>
                                <strong id="confirmMethodLabel">-</strong>
                                <small id="confirmMethodHint"><?= e($depT(['ru' => 'Выбери способ оплаты', 'uk' => 'Оберіть спосіб оплати', 'pl' => 'Wybierz metode platnosci', 'en' => 'Choose a payment method'])) ?></small>
                            </div>
                        </div>
                        <div class="summary-row"><span><?= e($depT(['ru' => 'Способ оплаты', 'uk' => 'Спосіб оплати', 'pl' => 'Metoda platnosci', 'en' => 'Payment method'])) ?></span><strong id="confirmMethod">-</strong></div>
                        <div class="summary-row"><span><?= e($depT(['ru' => 'Сумма оплаты', 'uk' => 'Сума оплати', 'pl' => 'Kwota platnosci', 'en' => 'Payment amount'])) ?></span><strong id="confirmBasePay">0.00</strong></div>
                        <div class="summary-row"><span><?= e($depT(['ru' => 'Комиссия', 'uk' => 'Комісія', 'pl' => 'Prowizja', 'en' => 'Fee'])) ?></span><strong id="confirmFee">0.00</strong></div>
                        <div class="summary-row" id="summaryPromoRow" style="display: none;"><span><?= e($depT(['ru' => 'Бонус по промокоду', 'uk' => 'Бонус за промокодом', 'pl' => 'Bonus z kodu promocyjnego', 'en' => 'Promo bonus'])) ?></span><strong id="summaryPromoBonus">+0.00 <?= e($depSymbol) ?></strong></div>
                        <div class="summary-row summary-row--total"><span><?= e($depT(['ru' => 'Итого к оплате', 'uk' => 'Разом до сплати', 'pl' => 'Do zaplaty', 'en' => 'Total to pay'])) ?></span><strong id="confirmTotalPay">0.00</strong></div>
                        <div class="summary-row summary-row--coins"><span><?= e($depT(['ru' => 'Итог монет', 'uk' => 'Підсумок монет', 'pl' => 'Koncowe monety', 'en' => 'Final coins'])) ?></span><strong id="confirmFinalYu">0.00 <?= e($depSymbol) ?></strong></div>
                    </div>

                    <label class="deposit-offer-check" for="depositOfferAgree">
                        <input type="checkbox" id="depositOfferAgree">
                        <span>
                            <?= e($depT(['ru' => 'Я согласен с условиями оферты', 'uk' => 'Я погоджуюсь з умовами оферти', 'pl' => 'Akceptuje warunki oferty', 'en' => 'I agree with the offer terms'])) ?>
                            <a href="<?= e($offerUrl) ?>" target="_blank" rel="noopener"><?= e($depT(['ru' => 'открыть', 'uk' => 'відкрити', 'pl' => 'otworz', 'en' => 'open'])) ?></a>
                        </span>
                    </label>

                    <div class="deposit-actions-row">
                        <button type="button" class="deposit-back-btn" onclick="goToStep2()"><?= e($depT(['ru' => 'Назад', 'uk' => 'Назад', 'pl' => 'Wstecz', 'en' => 'Back'])) ?></button>
                        <button type="button" class="btn-deposit-next" id="btnSubmitDeposit" onclick="submitDeposit()">
                            <i class="fa-solid fa-shield-halved me-2"></i><?= e($depT(['ru' => 'Оплатить', 'uk' => 'Оплатити', 'pl' => 'Zaplac', 'en' => 'Pay now'])) ?>
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<?php if ($depInstructions !== ''): ?>
<div class="modal fade" id="depositInstructionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog deposit-dialog">
        <div class="modal-content deposit-info-modal-content">
            <div class="modal-header border-0">
                <div>
                    <h5 class="modal-title"><?= e($depT(['ru' => 'Как подключить и оплатить', 'uk' => 'Як підключити та оплатити', 'pl' => 'Jak podlaczyc i oplacic', 'en' => 'How to connect and pay'])) ?></h5>
                    <div class="deposit-modal-subtitle"><?= e($depT(['ru' => 'Короткая инструкция по выбору способа оплаты', 'uk' => 'Коротка інструкція з вибору способу оплати', 'pl' => 'Krotka instrukcja wyboru metody platnosci', 'en' => 'Quick guide for choosing a payment method'])) ?></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="instructions-box instructions-box--modal"><?= $depInstructions ?></div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
    let depositModal = null;
    let depositInstructionsModal = null;
    let selectedMethodId = null;
    let calculatedData = null;
    window.depositInitialInfo = <?= json_encode([
        'success' => true,
        'base_currency_name' => $depBaseName,
        'base_currency_symbol' => $depSymbol,
        'currencies' => $depCurrencies,
        'payment_methods' => $depMethods,
        'ready_sums' => $depPresets,
        'info_instructions' => $depInstructions,
        'public_promocodes' => [],
    ], $jsonScriptFlags) ?>;
    window.depositInfoState = window.depositInitialInfo;
    window.selectedDepositCurrencyCode = '';

    const depositText = {
        noCurrencies: <?= json_encode($depT(['ru' => 'Нет настроенных валют', 'uk' => 'Немає налаштованих валют', 'pl' => 'Brak skonfigurowanych walut', 'en' => 'No currencies configured']), $jsonScriptFlags) ?>,
        enterAmount: <?= json_encode($depT(['ru' => 'Укажи сумму оплаты', 'uk' => 'Вкажіть суму оплати', 'pl' => 'Podaj kwote platnosci', 'en' => 'Enter payment amount']), $jsonScriptFlags) ?>,
        chooseMethod: <?= json_encode($depT(['ru' => 'Выбери способ оплаты', 'uk' => 'Оберіть спосіб оплати', 'pl' => 'Wybierz metode platnosci', 'en' => 'Choose a payment method']), $jsonScriptFlags) ?>,
        noMethods: <?= json_encode($depT(['ru' => 'Для выбранной валюты нет активных платежных систем', 'uk' => 'Для обраної валюти немає активних платіжних систем', 'pl' => 'Brak aktywnych metod platnosci dla wybranej waluty', 'en' => 'No active payment methods for selected currency']), $jsonScriptFlags) ?>,
        promoApplied: <?= json_encode($depT(['ru' => 'Промокод применён', 'uk' => 'Промокод застосовано', 'pl' => 'Kod promocyjny zastosowany', 'en' => 'Promo applied']), $jsonScriptFlags) ?>,
        promoInvalid: <?= json_encode($depT(['ru' => 'Промокод не найден или недоступен', 'uk' => 'Промокод не знайдено або він недоступний', 'pl' => 'Kod promocyjny nie istnieje lub jest niedostepny', 'en' => 'Promo code is invalid or unavailable']), $jsonScriptFlags) ?>,
        creating: <?= json_encode($depT(['ru' => 'Создание...', 'uk' => 'Створення...', 'pl' => 'Tworzenie...', 'en' => 'Creating...']), $jsonScriptFlags) ?>,
        payNow: <?= json_encode($depT(['ru' => 'Оплатить', 'uk' => 'Оплатити', 'pl' => 'Zaplac', 'en' => 'Pay now']), $jsonScriptFlags) ?>,
        methodPriority: <?= json_encode($depT(['ru' => 'Рекомендуем', 'uk' => 'Рекомендуємо', 'pl' => 'Polecane', 'en' => 'Priority']), $jsonScriptFlags) ?>,
        methodAlternative: <?= json_encode($depT(['ru' => 'Альтернатива', 'uk' => 'Альтернатива', 'pl' => 'Alternatywa', 'en' => 'Alternative']), $jsonScriptFlags) ?>,
        methodStripe: <?= json_encode($depT(['ru' => 'Украинские карты, криптовалюта, STRIPE', 'uk' => 'Українські картки, криптовалюта, STRIPE', 'pl' => 'Karty ukrainskie, krypto, STRIPE', 'en' => 'Real Stripe via AIFO']), $jsonScriptFlags) ?>,
        methodNoDiscount: <?= json_encode($depT(['ru' => 'Карты, SBP, СНГ, криптовалюта', 'uk' => 'Картки, SBP, СНД, криптовалюта', 'pl' => 'Karty, SBP, WNP, kryptowaluty', 'en' => 'Standard AnyPay connection']), $jsonScriptFlags) ?>,
        connectionError: <?= json_encode($depT(['ru' => 'Ошибка соединения', 'uk' => 'Помилка з\'єднання', 'pl' => 'Blad polaczenia', 'en' => 'Connection error']), $jsonScriptFlags) ?>,
        noPublicPromos: <?= json_encode($depT(['ru' => 'Публичных промокодов сейчас нет', 'uk' => 'Зараз немає публічних промокодів', 'pl' => 'Brak publicznych kodow promocyjnych', 'en' => 'No public promo codes right now']), $jsonScriptFlags) ?>
    };
    const depositProviderCatalog = <?= json_encode(getPaymentProviderCatalog(), $jsonScriptFlags) ?>;
    depositText.enterAmount = <?= json_encode($depT(['ru' => 'Укажи сумму оплаты', 'uk' => 'Вкажіть суму оплати', 'pl' => 'Podaj kwote platnosci', 'en' => 'Enter payment amount']), $jsonScriptFlags) ?>;
    depositText.chooseMethod = <?= json_encode($depT(['ru' => 'Выбери способ оплаты', 'uk' => 'Оберіть спосіб оплати', 'pl' => 'Wybierz metode platnosci', 'en' => 'Choose a payment method']), $jsonScriptFlags) ?>;
    depositText.methodPriority = <?= json_encode($depT(['ru' => 'Популярно', 'uk' => 'Популярно', 'pl' => 'Popularne', 'en' => 'Popular']), $jsonScriptFlags) ?>;
    depositText.methodStripe = <?= json_encode($depT(['ru' => 'Украинские карты, криптовалюта, STRIPE', 'uk' => 'Українські картки, криптовалюта, STRIPE', 'pl' => 'Karty ukrainskie, krypto, STRIPE', 'en' => 'Ukrainian cards, crypto, STRIPE']), $jsonScriptFlags) ?>;
    depositText.methodNoDiscount = <?= json_encode($depT(['ru' => 'Карты, SBP, СНГ, криптовалюта', 'uk' => 'Картки, SBP, СНД, криптовалюта', 'pl' => 'Karty, SBP, WNP, kryptowaluty', 'en' => 'Cards, SBP, CIS, crypto']), $jsonScriptFlags) ?>;
    depositText.connectionError = <?= json_encode($depT(['ru' => 'Ошибка соединения', 'uk' => 'Помилка з\'єднання', 'pl' => 'Blad polaczenia', 'en' => 'Connection error']), $jsonScriptFlags) ?>;
    depositText.amountOutOfRange = <?= json_encode($depT(['ru' => 'Сумма вне допустимого диапазона для этого способа оплаты', 'uk' => 'Сума поза допустимим діапазоном для цього способу оплати', 'pl' => 'Kwota jest poza dozwolonym zakresem dla tej metody platnosci', 'en' => 'Amount is outside this payment method range']), $jsonScriptFlags) ?>;
    depositText.limitTemplate = <?= json_encode($depT(['ru' => 'Допустимый диапазон: {min} - {max} {code}', 'uk' => 'Допустимий діапазон: {min} - {max} {code}', 'pl' => 'Dozwolony zakres: {min} - {max} {code}', 'en' => 'Allowed range: {min} - {max} {code}']), $jsonScriptFlags) ?>;
    depositText.retryLoad = <?= json_encode($depT(['ru' => 'Не удалось загрузить данные. Повторите попытку', 'uk' => 'Не вдалося завантажити дані. Спробуйте ще раз', 'pl' => 'Nie udało się załadować danych. Spróbuj ponownie', 'en' => 'Could not load data. Retry']), $jsonScriptFlags) ?>;
    depositText.methodLimit = <?= json_encode($depT(['ru' => 'Лимит метода', 'uk' => 'Ліміт методу', 'pl' => 'Limit metody', 'en' => 'Method limit']), $jsonScriptFlags) ?>;

    function money(value, digits) {
        digits = typeof digits === 'number' ? digits : 2;
        return Number(value || 0).toLocaleString(undefined, {minimumFractionDigits: digits, maximumFractionDigits: digits});
    }

    function getSelectedCurrency() {
        const info = window.depositInfoState;
        return info ? getAvailableDepositCurrencies(info).find(c => c.code === window.selectedDepositCurrencyCode) : null;
    }

    function getSelectedRate() {
        const currency = getSelectedCurrency();
        return Number(currency && currency.rate_to_base ? currency.rate_to_base : 0);
    }

    function getExternalAmount() {
        const input = document.getElementById('depositExternalAmountInput');
        return Number((input && input.value) || 0);
    }

    function getBaseAmount() {
        return getExternalAmount() * getSelectedRate();
    }

    function setDepositStep(step) {
        ['depositStep1', 'depositStep2', 'depositStep3'].forEach((id, index) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.style.display = (index + 1 === step) ? 'block' : 'none';
            el.classList.toggle('active', index + 1 === step);
        });
        document.querySelectorAll('.deposit-stepper span').forEach((item, index) => {
            item.classList.toggle('active', index + 1 <= step);
        });
    }

    function openDepositModal() {
        const modalNode = document.getElementById('depositModal');
        if (!modalNode) {
            showAppToast(depositText.connectionError, 'error');
            return;
        }
        if (!depositModal) depositModal = new bootstrap.Modal(modalNode);
        selectedMethodId = null;
        window.selectedMethodId = null;
        renderConfirmMethod(null);
        const amountInput = document.getElementById('depositExternalAmountInput');
        const promoInput = document.getElementById('depositPromoInput');
        if (amountInput) amountInput.value = '';
        if (promoInput) promoInput.value = '';
        const offerCheckbox = document.getElementById('depositOfferAgree');
        if (offerCheckbox) offerCheckbox.checked = false;
        document.querySelectorAll('.preset-btn').forEach(btn => btn.classList.remove('active'));
        const feedback = document.getElementById('promoFeedback');
        if (feedback) feedback.style.display = 'none';
        setDepositStep(1);
        depositModal.show();
        if (window.depositInitialInfo && (window.depositInitialInfo.currencies || []).length) {
            window.depositInfoState = window.depositInitialInfo;
            window.selectedDepositCurrencyCode =
                ((window.depositInitialInfo.payment_methods || [])[0] && window.depositInitialInfo.payment_methods[0].currency_code) ||
                ((getAvailableDepositCurrencies(window.depositInitialInfo) || [])[0] && getAvailableDepositCurrencies(window.depositInitialInfo)[0].code) || '';
            renderDepositCurrencies();
            renderPublicPromos(window.depositInitialInfo.public_promocodes || []);
            updateDepositRatePreview();
            calculateRates();
        }
        loadDepositInfo();
    }
    window.openDepositModal = openDepositModal;

    function loadDepositInfo() {
        const box = document.getElementById('depositCurrencyOptions');
        if (box && !(window.depositInitialInfo && (window.depositInitialInfo.currencies || []).length)) box.innerHTML = '';
        return fetch('/api/payments/info')
            .then(res => res.json())
            .then(info => {
                if (!info.success) throw new Error(info.message || 'Payment info failed');
                window.depositInfoState = info;
                const firstCurrency = window.selectedDepositCurrencyCode ||
                    ((info.payment_methods || [])[0] && info.payment_methods[0].currency_code) ||
                    ((getAvailableDepositCurrencies(info) || [])[0] && getAvailableDepositCurrencies(info)[0].code) || '';
                window.selectedDepositCurrencyCode = firstCurrency;
                renderDepositCurrencies();
                renderPublicPromos(info.public_promocodes || []);
                updateDepositRatePreview();
                calculateRates();
            })
            .catch(() => {
                const fallback = window.depositInitialInfo || null;
                if (fallback && (fallback.currencies || []).length) {
                    window.depositInfoState = fallback;
                    if (!window.selectedDepositCurrencyCode) {
                        window.selectedDepositCurrencyCode =
                            ((fallback.payment_methods || [])[0] && fallback.payment_methods[0].currency_code) ||
                            ((getAvailableDepositCurrencies(fallback) || [])[0] && getAvailableDepositCurrencies(fallback)[0].code) || '';
                    }
                    renderDepositCurrencies();
                    renderPublicPromos(fallback.public_promocodes || []);
                    updateDepositRatePreview();
                    calculateRates();
                    return;
                }
                window.depositInfoState = {currencies: [], payment_methods: [], base_currency_symbol: 'Yu'};
                renderPublicPromos([]);
                if (box) box.innerHTML = '<button type="button" class="deposit-loading-card deposit-loading-card--error" onclick="loadDepositInfo()"><i class="fa-solid fa-rotate-right"></i><span>' + escapeHtml(depositText.retryLoad) + '</span></button>';
            });
    }
    window.loadDepositInfo = loadDepositInfo;

    function getAvailableDepositCurrencies(info) {
        if (!info) return [];
        const byCode = {};
        (info.currencies || []).forEach(currency => {
            if (currency && currency.code) byCode[currency.code] = currency;
        });
        (info.payment_methods || []).forEach(method => {
            if (method && method.currency_code && !byCode[method.currency_code]) {
                byCode[method.currency_code] = {
                    code: method.currency_code,
                    name: method.currency_name || method.currency_code,
                    rate_to_base: method.rate_to_base || 1
                };
            }
        });
        return Object.values(byCode);
    }

    function renderDepositCurrencies() {
        const info = window.depositInfoState;
        const box = document.getElementById('depositCurrencyOptions');
        if (!info || !box) return;
        const currencies = getAvailableDepositCurrencies(info);
        if (!currencies.length) {
            box.innerHTML = '<div class="deposit-loading-card">' + depositText.noCurrencies + '</div>';
            return;
        }
        box.innerHTML = currencies.map(currency => {
            const active = currency.code === window.selectedDepositCurrencyCode ? ' active' : '';
            return '<button type="button" class="deposit-currency-option' + active + '" onclick="selectDepositCurrency(\'' + escapeHtml(currency.code) + '\')">' +
                '<strong>' + escapeHtml(currency.code) + '</strong><span>' + escapeHtml(currency.name || currency.code) + '</span>' +
            '</button>';
        }).join('');
    }

    function focusCurrencyPicker() {
        const picker = document.getElementById('depositCurrencyOptions');
        if (!picker) return;
        if (!picker.innerHTML.trim()) {
            renderDepositCurrencies();
        }
        picker.classList.toggle('open');
        if (picker.classList.contains('open')) {
            loadDepositInfo();
        }
    }
    window.focusCurrencyPicker = focusCurrencyPicker;

    function selectDepositCurrency(code) {
        window.selectedDepositCurrencyCode = code;
        selectedMethodId = null;
        window.selectedMethodId = null;
        renderDepositCurrencies();
        const picker = document.getElementById('depositCurrencyOptions');
        if (picker) picker.classList.remove('open');
        updateDepositRatePreview();
        calculateRates();
    }
    window.selectDepositCurrency = selectDepositCurrency;

    function updateDepositRatePreview() {
        const currency = getSelectedCurrency();
        const code = currency ? currency.code : '-';
        const label = document.getElementById('depositSelectedCurrencyLabel');
        if (label) label.textContent = code;
    }

    function setDepositAmount(amountYu) {
        const rate = getSelectedRate();
        if (!rate) return;
        const amountInput = document.getElementById('depositExternalAmountInput');
        if (!amountInput) return;
        amountInput.value = (Number(amountYu || 0) / rate).toFixed(2);
        document.querySelectorAll('.preset-btn').forEach(btn => btn.classList.toggle('active', Number(btn.dataset.yu || 0) === Number(amountYu)));
        calculateRates();
    }
    window.setDepositAmount = setDepositAmount;

    function handleExternalAmountInput() {
        document.querySelectorAll('.preset-btn').forEach(btn => btn.classList.remove('active'));
        calculateRates();
    }
    window.handleExternalAmountInput = handleExternalAmountInput;

    function updateLivePreview(baseAmount, externalAmount, totalExternal, fee, finalYu, promoBonus) {
        const info = window.depositInfoState;
        const symbol = (info && info.base_currency_symbol) || 'Yu';
        const code = window.selectedDepositCurrencyCode || '';
        document.getElementById('depositPayPreview').textContent = money(externalAmount) + ' ' + code;
        document.getElementById('depositReceivePreview').textContent = money(baseAmount) + ' ' + symbol;
        const methodStepAmount = document.getElementById('methodStepAmount');
        if (methodStepAmount) methodStepAmount.textContent = money(externalAmount) + ' ' + code + ' -> ' + money(baseAmount) + ' ' + symbol;
        const summaryCredit = document.getElementById('summaryCredit');
        if (summaryCredit) summaryCredit.textContent = money(baseAmount) + ' ' + symbol;
        const summaryPay = document.getElementById('summaryToPay');
        if (summaryPay) summaryPay.textContent = money(totalExternal) + ' ' + code;
        const baseNode = document.getElementById('confirmBasePay');
        if (baseNode) baseNode.textContent = money(externalAmount) + ' ' + code;
        const feeNode = document.getElementById('confirmFee');
        if (feeNode) feeNode.textContent = money(fee) + ' ' + code;
        const totalNode = document.getElementById('confirmTotalPay');
        if (totalNode) totalNode.textContent = money(totalExternal) + ' ' + code;
        const finalNode = document.getElementById('confirmFinalYu');
        if (finalNode) finalNode.textContent = money(finalYu) + ' ' + symbol;
        const promoRow = document.getElementById('summaryPromoRow');
        const promoNode = document.getElementById('summaryPromoBonus');
        if (promoRow && promoNode) {
            promoRow.style.display = promoBonus > 0 ? 'flex' : 'none';
            promoNode.textContent = '+' + money(promoBonus) + ' ' + symbol;
        }
    }

    function ensureDepositConfirmLayout() {
        const box = document.querySelector('.deposit-confirm-box');
        if (!box) return;
        const oldMethodRow = document.getElementById('confirmMethod')?.closest('.summary-row');
        if (oldMethodRow) oldMethodRow.style.display = 'none';
        if (!document.getElementById('confirmMethodLimits')) {
            const feeRow = document.getElementById('confirmFee')?.closest('.summary-row');
            if (feeRow) {
                feeRow.insertAdjacentHTML(
                    'afterend',
                    '<div class="summary-row"><span>' + escapeHtml(depositText.methodLimit) + '</span><strong id="confirmMethodLimits">-</strong></div>'
                );
            }
        }
    }

    function renderConfirmMethod(method) {
        ensureDepositConfirmLayout();
        const methodNode = document.getElementById('confirmMethod');
        const methodLabelNode = document.getElementById('confirmMethodLabel');
        const logoNode = document.getElementById('confirmMethodLogo');
        const hintNode = document.getElementById('confirmMethodHint');
        const limitsNode = document.getElementById('confirmMethodLimits');
        if (!method) {
            if (methodNode) methodNode.textContent = '-';
            if (methodLabelNode) methodLabelNode.textContent = '-';
            if (hintNode) hintNode.textContent = <?= json_encode($depT(['ru' => 'Выберите способ оплаты', 'uk' => 'Оберіть спосіб оплати', 'pl' => 'Wybierz metode platnosci', 'en' => 'Choose a payment method']), $jsonScriptFlags) ?>;
            if (limitsNode) limitsNode.textContent = '-';
            if (logoNode) logoNode.src = '/images/awesome/awesome_logo.png';
            return;
        }
        const details = getMethodDetails(method);
        const visual = getMethodVisual(method, details);
        const title = (method && method.name) || visual.title || '-';
        const limitLabel = getMethodLimitLabel(method);
        if (methodNode) methodNode.textContent = title;
        if (methodLabelNode) methodLabelNode.textContent = title;
        if (hintNode) hintNode.textContent = visual.hint || '';
        if (limitsNode) limitsNode.textContent = money(method.min_amount) + ' - ' + money(method.max_amount) + ' ' + limitLabel;
        if (logoNode) logoNode.src = visual.image || '/images/awesome/awesome_logo.png';
    }

    function getMethodLimitLabel(method) {
        if (!method) return '';
        return String(window.selectedDepositCurrencyCode || method.currency_code || '').trim();
    }

    function validateMethodAmount(method, showToast) {
        if (!method) return false;
        const externalAmount = getExternalAmount();
        const min = Number(method.min_amount || 0);
        const max = Number(method.max_amount || 0);
        const limitLabel = getMethodLimitLabel(method);
        const valid = externalAmount >= min && externalAmount <= max;
        if (!valid && showToast) {
            showAppToast(
                depositText.amountOutOfRange + '. ' + depositText.limitTemplate
                    .replace('{min}', money(min))
                    .replace('{max}', money(max))
                    .replace('{code}', limitLabel),
                'error'
            );
        }
        return valid;
    }

    function renderDepositMethods() {
        const info = window.depositInfoState;
        const container = document.getElementById('methodsContainer');
        if (!info || !container) return false;
        const methods = (info.payment_methods || [])
            .filter(method => method.currency_code === window.selectedDepositCurrencyCode)
            .sort((a, b) => getMethodPriorityScore(b) - getMethodPriorityScore(a));
        container.innerHTML = '';
        if (!methods.length) {
            container.innerHTML = '<div class="deposit-empty-state"><i class="fa-solid fa-credit-card"></i><span>' + depositText.noMethods + '</span></div>';
            return false;
        }
        methods.forEach((method, index) => {
            if (!selectedMethodId && index === 0) selectedMethodId = method.id;
            const active = String(selectedMethodId) === String(method.id) ? ' active' : '';
            const item = document.createElement('button');
            item.type = 'button';
            item.id = 'pm-item-' + method.id;
            item.className = 'payment-method-item' + active;
            item.onclick = () => selectPaymentMethod(method.id);
            const details = getMethodDetails(method);
            const visual = getMethodVisual(method, details);
            const badgeMarkup = visual.badge ? '<span class="method-badge method-badge--soft">' + escapeHtml(visual.badge) + '</span>' : '';
            const limitLabel = escapeHtml(getMethodLimitLabel(method));
            item.innerHTML =
                '<div class="method-logo-box">' + visual.media + '</div>' +
                '<div class="method-meta"><div class="method-name-row"><div class="method-name">' + escapeHtml(visual.title) + '</div>' + badgeMarkup + '</div><div class="method-limits">' + money(method.min_amount) + ' - ' + money(method.max_amount) + ' ' + limitLabel + '</div><div class="method-hint">' + escapeHtml(visual.hint) + '</div></div>' +
                '<div class="method-fee-box"><span>' + (Number(method.fee_percent) > 0 ? '+' + money(method.fee_percent) + '%' : '0%') + '</span></div>';
            container.appendChild(item);
        });
        calculateRates();
        return true;
    }

    function getMethodPriorityScore(method) {
        const provider = String(method && method.provider ? method.provider : '').toLowerCase();
        if (provider === 'aifo') return 20;
        if (provider === 'anypay') return 10;
        return 0;
    }

    function getMethodVisual(method, details) {
        const providerKey = String(method && method.provider ? method.provider : '').toLowerCase();
        const methodName = String(method && method.name ? method.name : '').toLowerCase();
        const visual =
            depositProviderCatalog[providerKey] ||
            (methodName.includes('aifo') ? depositProviderCatalog.aifo : null) ||
            (methodName.includes('anypay') ? depositProviderCatalog.anypay : null) ||
            depositProviderCatalog.default ||
            {};
        const title = String(method && method.name ? method.name : (visual.title || 'Payment'));
        const badge = String((details && details.badge) || visual.badge_ru || visual.badge_en || method.currency_code || '');
        const hint = String((details && details.hint) || visual.hint_ru || visual.hint_en || '');
        const image = String(visual.image || '');
        const safeTitle = escapeHtml(title);

        return {
            title,
            badge,
            hint,
            image,
            media: image
                ? '<img src="' + escapeHtml(image) + '" alt="' + safeTitle + '" class="method-logo-img" loading="lazy">'
                : '<div class="method-logo-fallback"><i class="' + escapeHtml(method.icon || 'fa-solid fa-credit-card') + '"></i></div>'
        };
    }

    function getMethodDetails(method) {
        const provider = String(method && method.provider ? method.provider : '').toLowerCase();
        if (provider === 'aifo') {
            return {
                badge: depositText.methodPriority,
                hint: depositProviderCatalog.aifo?.hint_ru || depositText.methodStripe
            };
        }
        if (provider === 'anypay') {
            return {
                badge: '',
                hint: depositProviderCatalog.anypay?.hint_ru || depositText.methodNoDiscount
            };
        }
        return {
            badge: method.currency_code || '',
            hint: ''
        };
    }

    function selectPaymentMethod(id) {
        selectedMethodId = id;
        window.selectedMethodId = id;
        document.querySelectorAll('.payment-method-item').forEach(item => item.classList.remove('active'));
        const activeMethodItem = document.getElementById('pm-item-' + id);
        if (activeMethodItem) activeMethodItem.classList.add('active');
        renderConfirmMethod(getActiveMethod());
        calculateRates();
    }
    window.selectPaymentMethod = selectPaymentMethod;

    function goToStep1() {
        setDepositStep(1);
        calculateRates();
    }

    async function goToStep2() {
        if (!window.depositInfoState) await loadDepositInfo();
        if (!getExternalAmount() || getExternalAmount() <= 0) {
            showAppToast(depositText.enterAmount, 'error');
            return;
        }
        renderDepositMethods();
        setDepositStep(2);
    }
    window.goToStep1 = goToStep1;
    window.goToStep2 = goToStep2;

    function goToStep3() {
        if (!selectedMethodId) {
            showAppToast(depositText.chooseMethod, 'error');
            return;
        }
        const method = getActiveMethod();
        if (!validateMethodAmount(method, true)) return;
        renderConfirmMethod(method);
        setDepositStep(3);
        calculateRates();
    }
    window.goToStep3 = goToStep3;

    function getActiveMethod() {
        const info = window.depositInfoState;
        return info ? (info.payment_methods || []).find(method => String(method.id) === String(selectedMethodId)) : null;
    }

    function renderPublicPromos(promos) {
        const root = document.getElementById('depositPublicPromos');
        if (!root) return;
        const items = Array.isArray(promos) ? promos.filter((promo) => promo && promo.code) : [];
        if (!items.length) {
            root.style.display = 'none';
            root.innerHTML = '';
            return;
        }

        root.style.display = 'flex';
        root.innerHTML = items.map((promo) => {
            const code = escapeHtml(String(promo.code || '').trim());
            const bonusPercent = Number(promo.bonus_percent || 0);
            const bonusFlat = Number(promo.bonus_flat || 0);
            const parts = [];
            if (bonusPercent > 0) parts.push('+' + money(bonusPercent, 0) + '%');
            if (bonusFlat > 0) parts.push('+' + money(bonusFlat) + ' ' + escapeHtml(String((window.depositInfoState && window.depositInfoState.base_currency_symbol) || 'Yu')));
            return '<button type="button" class="deposit-public-promo" onclick="useDepositPromo(\'' + code + '\')"><strong>' + code + '</strong><span>' + (parts.join(' · ') || 'Bonus') + '</span></button>';
        }).join('');
    }

    function useDepositPromo(code) {
        const input = document.getElementById('depositPromoInput');
        if (!input) return;
        input.value = String(code || '');
        calculateRates();
    }

    function applyDepositPromo() {
        calculateRates();
    }
    window.renderPublicPromos = renderPublicPromos;
    window.useDepositPromo = useDepositPromo;
    window.applyDepositPromo = applyDepositPromo;

    function calculateRates() {
        const info = window.depositInfoState;
        if (!info) return;
        const externalAmount = getExternalAmount();
        const baseAmount = getBaseAmount();
        const method = getActiveMethod();
        const feePercent = method ? Number(method.fee_percent || 0) : 0;
        const fee = externalAmount * feePercent / 100;
        const totalExternal = externalAmount + fee;
        const promo = String(document.getElementById('depositPromoInput')?.value || '').trim();

        if (!externalAmount || !window.selectedDepositCurrencyCode || !getSelectedRate()) {
            updateLivePreview(0, 0, 0, 0, 0, 0);
            return;
        }

        updateLivePreview(baseAmount, externalAmount, totalExternal, fee, baseAmount, 0);

        fetch('/api/payments/calculate', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({amount_yu: baseAmount, currency_code: window.selectedDepositCurrencyCode, promo_code: promo})
        }).then(res => res.json()).then(res => {
            if (!res.success) return;
            calculatedData = res;
            const finalYu = Number(res.final_yu || baseAmount);
            const bonusYu = Number(res.bonus_yu || 0);
            updateLivePreview(baseAmount, externalAmount, totalExternal, fee, finalYu, bonusYu);
            const feedback = document.getElementById('promoFeedback');
            if (!feedback) return;
            if (promo && res.promo_applied) {
                feedback.style.display = 'block';
                feedback.classList.remove('is-error');
                feedback.textContent = depositText.promoApplied + ': +' + money(bonusYu) + ' ' + (info.base_currency_symbol || 'Yu');
            } else if (promo) {
                feedback.style.display = 'block';
                feedback.classList.add('is-error');
                feedback.textContent = depositText.promoInvalid;
            } else {
                feedback.style.display = 'none';
            }
        });
    }
    window.calculateRates = calculateRates;

    function submitDeposit() {
        const method = getActiveMethod();
        const amountYu = getBaseAmount();
        const promo = String(document.getElementById('depositPromoInput')?.value || '').trim();
        const btn = document.getElementById('btnSubmitDeposit');
        if (!amountYu || !method) return;
        if (!validateMethodAmount(method, true)) return;
        const offerCheckbox = document.getElementById('depositOfferAgree');
        if (offerCheckbox && !offerCheckbox.checked) {
            showAppToast(<?= json_encode($currentLang === 'ru' ? 'Подтвердите оферту перед оплатой' : ($currentLang === 'uk' ? 'Підтвердьте оферту перед оплатою' : ($currentLang === 'pl' ? 'Potwierdź ofertę przed płatnością' : 'You must agree to the offer before payment')), $jsonScriptFlags) ?>, 'error');
            return;
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>' + depositText.creating;
        fetch('/api/payments/deposit', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({amount_yu: amountYu, currency_code: method.currency_code, payment_method_id: method.id, promo_code: promo, accept_offer: offerCheckbox && offerCheckbox.checked ? 1 : 0})
        }).then(res => res.json()).then(res => {
            if (res.success) window.location.href = res.redirect_url;
            else {
                showAppToast(res.message || 'Error', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-shield-halved me-2"></i>' + depositText.payNow;
            }
        }).catch(() => {
            showAppToast(depositText.connectionError, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-shield-halved me-2"></i>' + depositText.payNow;
        });
    }
    window.submitDeposit = submitDeposit;

    function openDepositInstructionsModal() {
        const modalNode = document.getElementById('depositInstructionsModal');
        if (!modalNode) return;
        if (!depositInstructionsModal) depositInstructionsModal = new bootstrap.Modal(modalNode);
        depositInstructionsModal.show();
    }

    document.getElementById('depositModal')?.addEventListener('hide.bs.modal', () => {
        if (document.activeElement instanceof HTMLElement) {
            document.activeElement.blur();
        }
    });

    ensureDepositConfirmLayout();
    renderConfirmMethod(null);
    window.openDepositInstructionsModal = openDepositInstructionsModal;
</script>
<?php endif; ?>

<!-- Realtime Glassmorphic Success Toast -->
<?php if (!empty($_SESSION['payment_success_toast'])): 
    $toast = $_SESSION['payment_success_toast'];
    unset($_SESSION['payment_success_toast']);
?>
<div class="toast-container position-fixed bottom-0 end-0 p-4" style="z-index: 9999;">
    <div id="paymentSuccessToast" class="toast payment-success-toast show" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="6000">
        <div class="toast-body d-flex align-items-center gap-3">
            <div class="toast-coins-animation">
                <i class="fa-solid fa-coins text-warning fs-3"></i>
            </div>
            <div>
                <div class="toast-title-text"><?=
                    $currentLang === 'ru' ? 'Баланс пополнен' :
                    ($currentLang === 'uk' ? 'Баланс поповнено' :
                    ($currentLang === 'pl' ? 'Saldo uzupelnione' : 'Balance credited'))
                ?></div>
                <div class="toast-body-text"><?=
                    $currentLang === 'ru' ? 'Зачислено' :
                    ($currentLang === 'uk' ? 'Зараховано' :
                    ($currentLang === 'pl' ? 'Zaksiegowano' : 'Credited'))
                ?> <strong><?= number_format($toast['amount'], 2) ?> Yu</strong></div>
            </div>
            <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<style>
    .payment-success-toast {
        background: rgba(15, 23, 42, 0.8) !important;
        backdrop-filter: blur(15px) !important;
        -webkit-backdrop-filter: blur(15px) !important;
        border: 1px solid rgba(0, 230, 118, 0.3) !important;
        border-radius: 16px !important;
        color: #ffffff !important;
        box-shadow: 0 10px 30px rgba(0, 230, 118, 0.15) !important;
        min-width: 280px;
        animation: toastSlideIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }
    .toast-title-text {
        font-weight: 700;
        font-size: 14px;
        color: #00e676;
    }
    .toast-body-text {
        font-size: 13px;
        color: rgba(255,255,255,0.8);
    }
    .toast-coins-animation {
        animation: toastBounce 1.5s ease infinite;
    }
    @keyframes toastSlideIn {
        0% { transform: translateY(50px) scale(0.9); opacity: 0; }
        100% { transform: translateY(0) scale(1); opacity: 1; }
    }
    @keyframes toastBounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-5px); }
    }
</style>

<!-- Audio confirmation play for immersive feel -->
<audio id="successSound" src="https://assets.mixkit.co/active_storage/sfx/2019/2019-84.wav" autoplay preload="auto"></audio>
<?php endif; ?>
