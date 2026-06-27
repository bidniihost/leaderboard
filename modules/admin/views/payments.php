<?php
/**
 * Admin payments management page.
 */
header('Content-Type: text/html; charset=UTF-8');

$isRu = ($currentLang ?? 'en') === 'ru';
$currentLangNormalized = $currentLang ?? 'en';

$tl = static function (array $map) use ($currentLangNormalized): string {
    return (string)($map[$currentLangNormalized] ?? $map['en'] ?? reset($map) ?? '');
};

$adminActivePage = 'payments';
require_once ROOT_DIR . '/modules/payments/providers.php';

try {
    $pdo = getPaymentsPdo($config);
    initSiteDatabase($pdo);
    initPaymentsDatabase($pdo);
    updateAutoRatesIfDue($pdo, $_SESSION['steam_user']['personaname'] ?? 'admin');
    // Fetch stats
    $totalCredited = (float)$pdo->query("SELECT SUM(final_yu) FROM transactions WHERE status = 'success'")->fetchColumn();
    $activeCurrs = (int)$pdo->query("SELECT COUNT(*) FROM currencies")->fetchColumn();
    $promosCount = (int)$pdo->query("SELECT COUNT(*) FROM promocodes")->fetchColumn();
    $txPending = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending'")->fetchColumn();
    $txSuccess = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'success'")->fetchColumn();
    
    // Fetch current settings
    $baseName = getPaymentSetting($pdo, 'base_currency_name', 'Yoom');
    $baseSymbol = getPaymentSetting($pdo, 'base_currency_symbol', 'Yu');
    $usdToYu = (float)getPaymentSetting($pdo, 'usd_to_yu_base_rate', '40.0');
    $systemMarkup = (float)getPaymentSetting($pdo, 'system_markup_percent', '10.0');
    $lastAutoSyncAt = trim(getPaymentSetting($pdo, 'auto_rates_last_sync_at', ''));
    $infoInstructions = getPaymentSetting($pdo, 'info_instructions', '');
    $aifoSettings = getPaymentSettingsMap($pdo, [
        'aifo_shop_id',
        'aifo_secret_key',
        'aifo_checkout_base',
        'payment_success_webhook_url',
        'payment_success_webhook_role_id',
    ]);
    $aifoShopId = $aifoSettings['aifo_shop_id'] ?? '';
    $aifoSecretKey = $aifoSettings['aifo_secret_key'] ?? '';
    $aifoCheckoutBase = $aifoSettings['aifo_checkout_base'] ?? 'https://aifo.pro/pay';
    $paymentSuccessWebhookUrl = $aifoSettings['payment_success_webhook_url'] ?? '';
    $paymentSuccessWebhookRoleId = $aifoSettings['payment_success_webhook_role_id'] ?? '';

    $anypaySettings = getPaymentSettingsMap($pdo, [
        'anypay_api_id',
        'anypay_api_key',
        'anypay_project_id',
        'anypay_secret_key',
    ]);
    $anypayApiId = $anypaySettings['anypay_api_id'] ?? '';
    $anypayApiKey = $anypaySettings['anypay_api_key'] ?? ($anypaySettings['anypay_secret_key'] ?? '');
    $anypayProjectId = $anypaySettings['anypay_project_id'] ?? '';
    $anypaySecretKey = $anypaySettings['anypay_secret_key'] ?? $anypayApiKey;

    // Fetch lists
    $currenciesList = $pdo->query("SELECT * FROM currencies ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $paymentMethodsList = $pdo->query("
        SELECT 
            pm.*,
            GROUP_CONCAT(DISTINCT c.code ORDER BY c.code SEPARATOR ', ') as currency_codes,
            GROUP_CONCAT(DISTINCT CONCAT(c.code, ' (', c.name, ')') ORDER BY c.code SEPARATOR ', ') as currency_labels
        FROM payment_methods pm
        LEFT JOIN payment_method_currencies pmc ON pmc.payment_method_id = pm.id
        LEFT JOIN currencies c ON c.id = pmc.currency_id
        WHERE pm.name NOT IN ('CryptoBot', 'Binance Pay', 'Stripe (Cards)', 'PayPal', 'FreeKassa')
        GROUP BY pm.id
        ORDER BY pm.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($paymentMethodsList as &$paymentMethod) {
        $paymentMethod['currency_ids'] = getPaymentMethodCurrencyIds($pdo, (int)$paymentMethod['id']);
        $paymentMethod['provider_meta'] = resolvePaymentProviderMeta($paymentMethod, $currentLang);
    }
    unset($paymentMethod);
    $promocodesList = $pdo->query("SELECT * FROM promocodes ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $presetsList = $pdo->query("SELECT * FROM ready_sums ORDER BY sort_order ASC, amount ASC")->fetchAll(PDO::FETCH_ASSOC);
    $transactionsList = $pdo->query("
        SELECT t.*, pm.name as payment_name, pm.provider as payment_provider
        FROM transactions t
        LEFT JOIN payment_methods pm ON t.payment_method_id = pm.id
        ORDER BY t.created_at DESC 
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($transactionsList as &$transaction) {
        $transaction['provider_meta'] = resolvePaymentProviderMeta([
            'name' => $transaction['payment_name'] ?? '',
            'provider' => $transaction['payment_provider'] ?? '',
        ], $currentLang);
    }
    unset($transaction);
    $rateHistoryList = $pdo->query("SELECT * FROM currency_rate_history ORDER BY created_at DESC LIMIT 30")->fetchAll(PDO::FETCH_ASSOC);
    $autoSyncCurrenciesCount = count(array_filter($currenciesList, static function (array $currency): bool {
        return (int)($currency['auto_update'] ?? 0) === 1;
    }));
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage();
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($isRu ? 'Настройка баланса и валют' : 'Payments & Currencies Settings') ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/css/styles/footer.css?v=awesome-legal-20260617c">
    <link rel="stylesheet" href="/modules/admin/assets/css/admin.css?v=admin-final-20260614g">
    <style>
        .nav-tabs {
            border-bottom: 2px solid rgba(255, 255, 255, 0.05);
            margin-bottom: 25px;
        }
        .nav-tabs .nav-link {
            color: rgba(255, 255, 255, 0.6);
            border: none;
            background: rgba(255, 255, 255, 0.02);
            font-weight: 600;
            padding: 12px 20px;
            transition: all 0.3s ease;
            position: relative;
            border-radius: 10px 10px 0 0;
        }
        .nav-tabs .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.04);
        }
        .nav-tabs .nav-link.active {
            color: #f5f5f5;
            background: rgba(255, 255, 255, 0.035);
            border: none;
        }
        .nav-tabs .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2px;
            background: rgba(255, 255, 255, 0.85);
            box-shadow: none;
        }
        .tab-content {
            background: rgba(24, 24, 24, 0.96);
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 16px;
            padding: 30px;
        }
        .admin-form-group {
            margin-bottom: 20px;
        }
        .admin-form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: rgba(255,255,255,0.7);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .admin-form-group:has(#meth_anypay_secret_key) {
            display: none;
        }
        .aifo-method-settings .aifo-method-help:has(code[style*="display:none"]) {
            display: none;
        }
        #methodModal .modal-dialog {
            width: min(1240px, calc(100vw - 40px));
            max-width: min(1240px, calc(100vw - 40px));
            margin: clamp(24px, 6vh, 56px) auto;
        }
        #methodModal .modal-content {
            border-radius: 26px;
            overflow: hidden;
            background:
                radial-gradient(circle at top right, rgba(89, 255, 221, 0.08), transparent 28%),
                radial-gradient(circle at top left, rgba(255, 255, 255, 0.045), transparent 20%),
                linear-gradient(180deg, rgba(38, 38, 42, 0.985), rgba(24, 24, 28, 0.995));
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 34px 90px rgba(0,0,0,.48);
        }
        #methodModal .modal-body {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(420px, .95fr);
            grid-auto-rows: min-content;
            align-items: start;
            gap: 18px 18px;
            max-height: calc(100vh - 210px);
            overflow: auto;
            padding: 24px;
            background:
                linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0));
        }
        #currencyModal .modal-content,
        #integrationModal .modal-content,
        #promoModal .modal-content,
        #presetModal .modal-content,
        #instructionsEditorModal .modal-content {
            border-radius: 22px;
            border: 1px solid rgba(255,255,255,0.1);
            background:
                radial-gradient(circle at top right, rgba(89, 255, 221, 0.05), transparent 24%),
                linear-gradient(180deg, rgba(36, 36, 40, 0.985), rgba(22, 22, 25, 0.995));
            box-shadow: 0 28px 72px rgba(0,0,0,.44);
        }
        #currencyModal .modal-header,
        #integrationModal .modal-header,
        #promoModal .modal-header,
        #presetModal .modal-header,
        #instructionsEditorModal .modal-header {
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        #currencyModal .modal-footer,
        #integrationModal .modal-footer,
        #promoModal .modal-footer,
        #presetModal .modal-footer,
        #instructionsEditorModal .modal-footer {
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        #methodModal .modal-body > .admin-form-group,
        #methodModal .modal-body > .row,
        #methodModal .modal-body > .admin-toggle {
            grid-column: 1;
        }
        #methodModal .admin-form-group:has(#meth_name),
        #methodModal .method-preview-card:has(.method-preview-logo--legacy) {
            display: none !important;
        }
        #methodModal .admin-form-group:has(#meth_icon) {
            grid-column: 1;
            grid-row: 1;
        }
        #methodModal .admin-form-group:has(#meth_icon) > label {
            display: none;
        }
        #methodModal #aifoMethodSettings,
        #methodModal #anypayMethodSettings {
            grid-column: 2;
            grid-row: 1 / span 6;
            align-self: start;
            margin: 0;
        }
        #methodModal .row:has(#meth_min) {
            grid-column: 1;
            grid-row: 2;
        }
        #methodModal .admin-form-group:has(#meth_currency) {
            grid-column: 1;
            grid-row: 3;
        }
        #methodModal .admin-form-group:has(#meth_fee) {
            grid-column: 1;
            grid-row: 4;
        }
        #methodModal .admin-toggle:has(#meth_active) {
            grid-column: 1;
            grid-row: 5;
            align-self: start;
            margin: 0 !important;
            padding: 14px 16px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 16px;
            background: rgba(255,255,255,.035);
        }
        #methodModal .modal-footer {
            position: sticky;
            bottom: 0;
            background: rgba(20, 20, 20, 0.96);
            backdrop-filter: blur(12px);
        }
        #methodModal .aifo-method-help {
            line-height: 1.45;
        }
        #methodModal .aifo-method-help code {
            display: block;
            margin-top: 6px;
            white-space: normal;
            overflow-wrap: anywhere;
        }
        .method-provider-summary {
            display: grid;
            grid-template-columns: 96px minmax(0, 1fr);
            gap: 12px;
            align-items: center;
            padding: 16px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 20px;
            background: linear-gradient(135deg, rgba(255,255,255,.05), rgba(255,255,255,.025));
        }
        .method-provider-summary__logo {
            display: grid;
            place-items: center;
            min-height: 72px;
            border-radius: 16px;
            background: rgba(0,0,0,.18);
            border: 1px solid rgba(255,255,255,.08);
        }
        .method-provider-summary__copy {
            display: grid;
            gap: 4px;
        }
        .method-provider-summary__copy span,
        .method-helper-text {
            color: rgba(255,255,255,.58);
            font-size: 12px;
            font-weight: 700;
        }
        .method-provider-summary__copy strong {
            color: #fff;
            font-size: 20px;
            font-weight: 950;
        }
        .method-provider-summary__copy small {
            color: rgba(255,255,255,.62);
            line-height: 1.45;
        }
        .method-helper-text {
            margin: -4px 0 10px;
            line-height: 1.4;
        }
        .method-limits-inline {
            display: none !important;
        }
        #methodModal .row:has(#meth_min) {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin: 0;
        }
        #methodModal .row:has(#meth_min) > [class*="col-"] {
            width: auto;
            padding: 0;
        }
        .aifo-method-settings,
        .anypay-method-settings {
            margin: 0;
            padding: 18px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,.08);
            background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.025));
        }
        .anypay-method-settings {
            border-color: rgba(255,255,255,.08);
            background:
                radial-gradient(circle at top right, rgba(255,255,255,.05), transparent 34%),
                linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.025));
        }
        .aifo-method-head,
        .anypay-method-head {
            align-items: flex-start;
            margin-bottom: 14px;
        }
        .aifo-method-head a,
        .anypay-method-head a {
            min-height: 42px;
            padding: 0 14px;
            border-radius: 14px;
        }
        .anypay-method-head a {
            background: linear-gradient(135deg, #f2f3f5, #ffffff);
            color: #111318;
        }
        @media (max-width: 980px) {
            #methodModal .modal-body {
                grid-template-columns: 1fr;
            }
            #methodModal .modal-body > * {
                grid-column: 1 !important;
                grid-row: auto !important;
            }
            .method-provider-summary,
            #methodModal .row:has(#meth_min) {
                grid-template-columns: 1fr;
            }
        }
        .admin-input {
            width: 100%;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 12px 16px;
            color: #ffffff;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .admin-input:focus {
            outline: none;
            border-color: rgba(242, 211, 160, 0.55);
            box-shadow: 0 0 8px rgba(242, 211, 160, 0.15);
            background: rgba(255, 255, 255, 0.05);
        }
        select.admin-input {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background: rgba(255, 255, 255, 0.03) !important;
            color: #fff !important;
        }
        select.admin-input option {
            background: #171a21;
            color: #fff;
        }
        .form-check-input {
            background-color: rgba(255,255,255,0.05);
            border-color: rgba(255,255,255,0.1);
        }
        .form-check-input:checked {
            background-color: #f2d3a0;
            border-color: #f2d3a0;
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .admin-table th {
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            color: rgba(255,255,255,0.5);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .admin-table td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
        }
        .admin-table tr:hover td {
            background: rgba(255, 255, 255, 0.01);
        }
        .btn-action {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(255, 255, 255, 0.03);
            color: rgba(255, 255, 255, 0.6);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .btn-action:hover {
            color: #ffffff;
            border-color: rgba(255, 255, 255, 0.2);
        }
        .btn-action-edit:hover {
            background: rgba(0, 229, 255, 0.1);
            color: #00e5ff;
            border-color: #00e5ff;
        }
        .btn-action-delete:hover {
            background: rgba(255, 82, 82, 0.1);
            color: #ff5252;
            border-color: #ff5252;
        }
        .btn-action-success:hover {
            background: rgba(0, 230, 118, 0.1);
            color: #00e676;
            border-color: #00e676;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-success {
            background: rgba(0, 230, 118, 0.1);
            color: #00e676;
            border: 1px solid rgba(0, 230, 118, 0.2);
        }
        .status-pending {
            background: rgba(255, 179, 0, 0.1);
            color: #ffb300;
            border: 1px solid rgba(255, 179, 0, 0.2);
        }
        .modal-content {
            background: #1f2833;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            color: #ffffff;
        }
        .modal-header {
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .modal-footer {
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        .aifo-method-settings {
            margin: 12px 0 18px;
            padding: 14px;
            border: 1px solid rgba(35, 228, 255, .18);
            border-radius: 14px;
            background: rgba(35, 228, 255, .055);
        }
        .aifo-method-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .aifo-method-head strong,
        .aifo-method-head span {
            display: block;
        }
        .aifo-method-head span,
        .aifo-method-help {
            color: rgba(255,255,255,.62);
            font-size: 12px;
        }
        .aifo-method-head a {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            padding: 0 12px;
            border-radius: 12px;
            background: linear-gradient(135deg, #23e4ff, #56f0b0);
            color: #061015;
            font-weight: 900;
            text-decoration: none;
            white-space: nowrap;
        }
        .aifo-method-help {
            margin-bottom: 12px;
            line-height: 1.5;
        }
        .aifo-method-help code {
            display: block;
            margin-top: 6px;
            color: #56f0b0;
            white-space: normal;
            word-break: break-all;
        }
        .payment-api-card {
            margin: 18px 0 20px;
            padding: 18px 20px;
            border-radius: 18px;
            border: 1px solid rgba(255,255,255,.08);
            background: linear-gradient(180deg, rgba(255,255,255,.035), rgba(255,255,255,.02));
        }
        .payment-api-card--compact {
            margin-top: 0;
        }
        .payment-api-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.2fr) minmax(260px, .8fr);
            gap: 16px;
        }
        .payment-api-card h5 {
            margin: 4px 0 10px;
            font-size: 18px;
            color: #fff;
        }
        .payment-api-card p,
        .payment-api-card li {
            color: rgba(255,255,255,.74);
        }
        .payment-api-card p {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        .payment-api-list {
            margin: 0;
            padding-left: 18px;
            display: grid;
            gap: 8px;
        }
        .payment-api-meta {
            display: grid;
            gap: 12px;
        }
        .payment-api-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 14px;
            background: rgba(255,255,255,.045);
            border: 1px solid rgba(255,255,255,.08);
            color: rgba(255,255,255,.9);
            font-size: 13px;
            font-weight: 700;
        }
        .payment-api-links {
            display: grid;
            gap: 8px;
        }
        .payment-api-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 11px 12px;
            border-radius: 14px;
            border: 1px solid rgba(255,255,255,.08);
            background: rgba(255,255,255,.03);
            color: rgba(255,255,255,.88);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
        }
        .payment-api-link small {
            color: rgba(255,255,255,.55);
            font-weight: 600;
        }
        .payment-api-link:hover {
            border-color: rgba(255,255,255,.16);
            background: rgba(255,255,255,.05);
            color: #fff;
        }
        .payment-api-note {
            margin-top: 12px;
            color: rgba(255,255,255,.62);
            font-size: 12px;
            line-height: 1.55;
        }
        @media (max-width: 992px) {
            .payment-api-grid {
                grid-template-columns: 1fr;
            }
        }
        .integration-picker {
            display: grid;
            gap: 12px;
        }
        .integration-select-trigger,
        .integration-option {
            width: 100%;
            display: grid;
            grid-template-columns: 46px minmax(0, 1fr) auto;
            align-items: center;
            gap: 12px;
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 16px;
            background: rgba(255,255,255,.055);
            color: #fff;
            padding: 12px;
            text-align: left;
        }
        .integration-select-trigger:hover,
        .integration-option:hover,
        .integration-option.active {
            border-color: rgba(35,228,255,.45);
            background: rgba(35,228,255,.09);
        }
        .integration-icon {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: rgba(255,255,255,.06);
            color: rgba(255,255,255,.82);
            font-size: 20px;
        }
        .payment-brand-logo,
        .integration-logo,
        .transaction-brand-logo,
        .method-preview-logo {
            display: block;
            object-fit: contain;
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
        }
        .payment-brand-logo,
        .transaction-brand-logo {
            width: 48px;
            height: 32px;
            padding: 5px 7px;
            border-radius: 8px;
        }
        .integration-logo {
            width: 46px;
            height: 46px;
            padding: 8px;
            border-radius: 14px;
        }
        .method-preview-logo {
            width: 100%;
            max-width: 160px;
            height: 60px;
            padding: 10px 14px;
            border-radius: 12px;
        }
        .method-preview-card {
            margin-bottom: 18px;
            padding: 14px;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 14px;
            background: rgba(255,255,255,.04);
        }
        .admin-input.admin-input--multiselect {
            display: none;
        }
        .currency-chip-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(116px, 1fr));
            gap: 8px;
        }
        .currency-chip {
            position: relative;
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 46px;
            padding: 10px 12px;
            border-radius: 13px;
            border: 1px solid rgba(255,255,255,.08);
            background: rgba(255,255,255,.035);
            color: #fff;
            cursor: pointer;
            transition: border-color .18s ease, background .18s ease, transform .18s ease;
        }
        .currency-chip:hover {
            transform: translateY(-1px);
            border-color: rgba(255,255,255,.14);
            background: rgba(255,255,255,.05);
        }
        .currency-chip input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .currency-chip__check {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,.22);
            background: rgba(255,255,255,.04);
            flex-shrink: 0;
        }
        .currency-chip__copy {
            display: grid;
            gap: 2px;
        }
        .currency-chip__copy strong {
            font-size: 13px;
        }
        .currency-chip__copy span {
            color: rgba(255,255,255,.56);
            font-size: 10px;
            font-weight: 700;
        }
        .currency-chip.is-selected {
            border-color: rgba(242,211,160,.34);
            background: rgba(242,211,160,.09);
        }
        .currency-chip.is-selected .currency-chip__check {
            border-color: rgba(242,211,160,.7);
            background: linear-gradient(135deg, #fff4dd, #f2d3a0);
            box-shadow: 0 0 0 4px rgba(242,211,160,.08);
        }
        .integration-title {
            display: block;
            font-weight: 950;
        }
        .integration-subtitle {
            display: block;
            margin-top: 2px;
            color: rgba(255,255,255,.58);
            font-size: 12px;
        }
        .integration-options {
            display: none;
            gap: 10px;
        }
        .integration-options.open {
            display: grid;
        }
        .payment-empty-state {
            display: grid;
            place-items: center;
            gap: 10px;
            padding: 28px 14px;
            color: rgba(255,255,255,.62);
            text-align: center;
        }
        .payment-empty-state i {
            color: #23e4ff;
            font-size: 28px;
        }
        .payment-status-toggle {
            border: 0;
            border-radius: 999px;
            padding: 5px 10px;
            color: #fff;
            font-size: 12px;
            font-weight: 900;
        }
        .payment-status-toggle.is-active {
            background: rgba(34, 197, 94, .22);
            color: #42f27a;
        }
        .payment-status-toggle.is-disabled {
            background: rgba(255, 255, 255, .08);
            color: rgba(255,255,255,.62);
        }
        .anypay-method-settings {
            margin: 0;
            padding: 14px;
            border: 1px solid rgba(255, 133, 35, 0.18);
            border-radius: 14px;
            background: rgba(255, 133, 35, 0.055);
        }
        #methodModal .aifo-method-settings,
        #methodModal .anypay-method-settings {
            border-radius: 18px;
            padding: 14px;
        }
        #methodModal .aifo-method-head {
            align-items: flex-start;
            margin-bottom: 10px;
        }
        #methodModal .aifo-method-head strong {
            font-size: 16px;
        }
        #methodModal .aifo-method-head span {
            margin-top: 2px;
            line-height: 1.35;
        }
        #methodModal .aifo-method-head a {
            flex-shrink: 0;
            padding: 10px 14px;
            border-radius: 12px;
            white-space: nowrap;
        }
        #methodModal .aifo-method-help {
            max-height: 128px;
            overflow: auto;
            padding: 10px 12px;
            border-radius: 14px;
            background: rgba(0,0,0,.14);
            border: 1px solid rgba(255,255,255,.07);
        }
        #methodModal .aifo-method-help + .aifo-method-help {
            margin-top: 8px;
        }
        #methodModal .aifo-method-settings > .row,
        #methodModal .anypay-method-settings > .row {
            margin-top: 10px;
        }
        #methodModal .aifo-method-settings .admin-form-group,
        #methodModal .anypay-method-settings .admin-form-group {
            margin-bottom: 10px;
        }
        .anypay-method-head a {
            background: linear-gradient(135deg, #ff8523, #ffb300);
            color: #fff;
            font-weight: 900;
        }
    </style>
</head>
<body class="admin-page admin-payments-page">
<div class="container mt-4 mb-5">
        <div class="admin-hero">
            <div class="admin-hero__eyebrow"><?= e($isRu ? 'Финансы' : 'Finance') ?></div>
            <h1><?= e($isRu ? 'Балансы и Валюты' : 'Balances & Currencies') ?></h1>
            <p><?= e($isRu ? 'Настройка внутренней валюты, курсов обмена, промокодов, платежных методов и просмотр логов транзакций.' : 'Configure base currency, exchange rates, promocodes, payment methods and inspect logs.') ?></p>
        </div>

        <?php require ROOT_DIR . '/modules/admin/partials/nav.php'; ?>

        <!-- Stats Grid -->
        <div class="admin-metric-grid">
            <div class="admin-metric-card position-relative">
                <span class="admin-info-dot" data-bs-toggle="tooltip" title="<?= e($isRu ? 'Сумма всех успешных пополнений в базовой валюте сайта.' : 'Total amount of all successful deposits in the site base currency.') ?>">i</span>
                <div class="admin-metric-card__icon"><i class="fas fa-coins text-warning"></i></div>
                <div class="admin-metric-card__value"><?= number_format($totalCredited, 2) ?> <?= e($baseSymbol) ?></div>
                <div class="admin-metric-card__label"><?= e($isRu ? 'Зачислено всего' : 'Total credited') ?></div>
                <div class="admin-metric-card__hint"><?= e($isRu ? 'По успешным транзакциям' : 'Based on success status') ?></div>
            </div>
            <div class="admin-metric-card position-relative">
                <span class="admin-info-dot" data-bs-toggle="tooltip" title="<?= e($isRu ? 'Сколько валют сейчас доступно для отображения и оплаты.' : 'How many currencies are currently available for display and payment.') ?>">i</span>
                <div class="admin-metric-card__icon"><i class="fas fa-earth-americas text-info"></i></div>
                <div class="admin-metric-card__value"><?= $activeCurrs ?></div>
                <div class="admin-metric-card__label"><?= e($isRu ? 'Активных валют' : 'Active currencies') ?></div>
                <div class="admin-metric-card__hint"><?= e($isRu ? 'Включая базовую' : 'Including system base') ?></div>
            </div>
            <div class="admin-metric-card position-relative">
                <span class="admin-info-dot" data-bs-toggle="tooltip" title="<?= e($isRu ? 'Количество активных или сохранённых промокодов для бонусов при пополнении.' : 'Number of active or saved promo codes for deposit bonuses.') ?>">i</span>
                <div class="admin-metric-card__icon"><i class="fas fa-ticket text-success"></i></div>
                <div class="admin-metric-card__value"><?= $promosCount ?></div>
                <div class="admin-metric-card__label"><?= e($isRu ? 'Промокодов' : 'Promo codes') ?></div>
                <div class="admin-metric-card__hint"><?= e($isRu ? 'Для бонусов при пополнении' : 'For purchase incentives') ?></div>
            </div>
            <div class="admin-metric-card position-relative">
                <span class="admin-info-dot" data-bs-toggle="tooltip" title="<?= e($isRu ? 'Успешные и ожидающие транзакции пополнения.' : 'Successful and pending top-up transactions.') ?>">i</span>
                <div class="admin-metric-card__icon"><i class="fas fa-receipt text-primary"></i></div>
                <div class="admin-metric-card__value"><?= $txSuccess ?> <span class="fs-6 text-muted">/ <?= $txPending ?></span></div>
                <div class="admin-metric-card__label"><?= e($isRu ? 'Транзакции (Усп / Ожид)' : 'Transactions (Succ / Pend)') ?></div>
                <div class="admin-metric-card__hint"><?= e($isRu ? 'Попытки пополнений' : 'Deposit attempts') ?></div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs" id="paymentsTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings-pane" type="button" role="tab"><?= e($isRu ? 'Настройки' : 'Settings') ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="currencies-tab" data-bs-toggle="tab" data-bs-target="#currencies-pane" type="button" role="tab"><?= e($isRu ? 'Валюты' : 'Currencies') ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="methods-tab" data-bs-toggle="tab" data-bs-target="#methods-pane" type="button" role="tab"><?= e($isRu ? 'Платежные системы' : 'Payment Methods') ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="promocodes-tab" data-bs-toggle="tab" data-bs-target="#promocodes-pane" type="button" role="tab"><?= e($isRu ? 'Промокоды' : 'Promo Codes') ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="presets-tab" data-bs-toggle="tab" data-bs-target="#presets-pane" type="button" role="tab"><?= e($isRu ? 'Быстрые суммы' : 'Presets') ?></button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="transactions-tab" data-bs-toggle="tab" data-bs-target="#transactions-pane" type="button" role="tab"><?= e($isRu ? 'История транзакций' : 'Transactions') ?></button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="paymentsTabsContent">
            
            <!-- 1. SETTINGS TAB -->
            <div class="tab-pane fade show active" id="settings-pane" role="tabpanel">
                <form id="settingsForm" onsubmit="saveSettings(event)">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="admin-form-group">
                                <label><?= e($isRu ? 'Название базовой валюты' : 'Base Currency Name') ?></label>
                                <input type="text" name="base_currency_name" class="admin-input" value="<?= e($baseName) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="admin-form-group">
                                <label><?= e($isRu ? 'Сокращение (Символ)' : 'Base Currency Symbol') ?></label>
                                <input type="text" name="base_currency_symbol" class="admin-input" value="<?= e($baseSymbol) ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="admin-form-group">
                                <label><?= e($isRu ? 'Базовый курс USD к внутр. валюте' : 'USD to Base Rate') ?></label>
                                <input type="number" step="0.0001" name="usd_to_yu_base_rate" class="admin-input" value="<?= e($usdToYu) ?>" required>
                                <div class="form-text text-muted"><?= e($isRu ? 'Например, 1 USD = 40 Yu. Остальные валюты пересчитываются от этого курса через API примерно раз в час.' : 'Example: 1 USD = 40 Yu. Other currencies are recalculated from this value via API roughly once per hour.') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="admin-form-group">
                                <label><?= e($isRu ? 'Глобальная наценка системы (%)' : 'Global System Markup (%)') ?></label>
                                <input type="number" step="0.01" name="system_markup_percent" class="admin-input" value="<?= e($systemMarkup) ?>" required>
                                <div class="form-text text-muted"><?= e($isRu ? 'Процент наценки, добавляемый к автоматическим курсам валют.' : 'Fee markup percentage added to automated currency rates.') ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="payment-api-card">
                        <div class="payment-api-grid">
                            <div>
                                <div class="admin-card__eyebrow"><?= e($tl([
                                    'ru' => 'Курсы валют',
                                    'uk' => 'Курси валют',
                                    'pl' => 'Kursy walut',
                                    'en' => 'Exchange rates',
                                ])) ?></div>
                                <h5><?= e($tl([
                                    'ru' => 'Откуда сайт берет курсы и как работает автообновление',
                                    'uk' => 'Звідки сайт бере курси і як працює автооновлення',
                                    'pl' => 'Skad strona bierze kursy i jak dziala autoaktualizacja',
                                    'en' => 'Where rates come from and how auto sync works',
                                ])) ?></h5>
                                <p><?= e($tl([
                                    'ru' => 'Сайт не берет курс из платежек. Он запрашивает публичный курс USD у внешнего API, а потом пересчитывает выбранные валюты в вашу внутреннюю валюту сайта.',
                                    'uk' => 'Сайт не бере курс із платіжок. Він запитує публічний курс USD у зовнішнього API, а потім перераховує вибрані валюти у вашу внутрішню валюту сайту.',
                                    'pl' => 'Strona nie pobiera kursu z platnosci. Pobiera publiczny kurs USD z zewnetrznego API, a potem przelicza wybrane waluty na wewnetrzna walute strony.',
                                    'en' => 'The site does not take rates from payment gateways. It requests the public USD rate from an external API and then recalculates selected currencies into your site balance currency.',
                                ])) ?></p>
                                <ul class="payment-api-list">
                                    <li><?= e($tl([
                                        'ru' => 'Вы вручную задаете опорный курс: сколько стоит 1 USD во внутренней валюте сайта.',
                                        'uk' => 'Ви вручну задаєте опорний курс: скільки коштує 1 USD у внутрішній валюті сайту.',
                                        'pl' => 'Recznie ustawiasz kurs bazowy: ile kosztuje 1 USD w wewnetrznej walucie strony.',
                                        'en' => 'You manually set the anchor rate: how much 1 USD costs in the internal site currency.',
                                    ])) ?></li>
                                    <li><?= e($tl([
                                        'ru' => 'Для валют с включенным автообновлением система примерно раз в час подтягивает свежие курсы и пересчитывает rate_to_base.',
                                        'uk' => 'Для валют з увімкненим автооновленням система приблизно раз на годину підтягує свіжі курси та перераховує rate_to_base.',
                                        'pl' => 'Dla walut z wlaczona autoaktualizacja system mniej wiecej raz na godzine pobiera swieze kursy i przelicza rate_to_base.',
                                        'en' => 'For currencies with auto sync enabled, the system fetches fresh rates roughly once per hour and recalculates rate_to_base.',
                                    ])) ?></li>
                                    <li><?= e($tl([
                                        'ru' => 'К авто-курсу добавляется глобальная наценка системы и наценка конкретной валюты.',
                                        'uk' => 'До авто-курсу додається глобальна націнка системи та націнка конкретної валюти.',
                                        'pl' => 'Do auto-kursu dodawana jest globalna marza systemu oraz marza konkretnej waluty.',
                                        'en' => 'The auto rate then gets the global system markup plus the per-currency markup.',
                                    ])) ?></li>
                                    <li><?= e($tl([
                                        'ru' => 'Если у валюты автообновление выключено, ее курс остается полностью ручным.',
                                        'uk' => 'Якщо у валюти автооновлення вимкнене, її курс залишається повністю ручним.',
                                        'pl' => 'Jesli autoaktualizacja waluty jest wylaczona, jej kurs pozostaje calkowicie reczny.',
                                        'en' => 'If auto sync is disabled for a currency, its rate stays fully manual.',
                                    ])) ?></li>
                                </ul>
                            </div>
                            <div class="payment-api-meta">
                                <span class="payment-api-pill">
                                    <i class="fas fa-clock"></i>
                                    <?= e($tl([
                                        'ru' => 'Последняя синхронизация: ',
                                        'uk' => 'Остання синхронізація: ',
                                        'pl' => 'Ostatnia synchronizacja: ',
                                        'en' => 'Last sync: ',
                                    ])) ?><?= e($lastAutoSyncAt !== '' ? $lastAutoSyncAt : $tl([
                                        'ru' => 'еще не выполнялась',
                                        'uk' => 'ще не виконувалась',
                                        'pl' => 'jeszcze nie byla uruchamiana',
                                        'en' => 'not run yet',
                                    ])) ?>
                                </span>
                                <span class="payment-api-pill">
                                    <i class="fas fa-coins"></i>
                                    <?= e($tl([
                                        'ru' => 'Автообновляемых валют: ',
                                        'uk' => 'Валют з автооновленням: ',
                                        'pl' => 'Walut z autoaktualizacja: ',
                                        'en' => 'Auto-sync currencies: ',
                                    ])) ?><?= (int)$autoSyncCurrenciesCount ?>
                                </span>
                                <div class="payment-api-links">
                                    <a class="payment-api-link" href="https://open.er-api.com/v6/latest/USD" target="_blank" rel="noopener noreferrer">
                                        <span>open.er-api.com</span>
                                        <small><?= e($tl([
                                            'ru' => 'основной источник',
                                            'uk' => 'основне джерело',
                                            'pl' => 'glowne zrodlo',
                                            'en' => 'primary source',
                                        ])) ?></small>
                                    </a>
                                    <a class="payment-api-link" href="https://api.exchangerate-api.com/v4/latest/USD" target="_blank" rel="noopener noreferrer">
                                        <span>api.exchangerate-api.com</span>
                                        <small><?= e($tl([
                                            'ru' => 'резервный источник',
                                            'uk' => 'резервне джерело',
                                            'pl' => 'zrodlo zapasowe',
                                            'en' => 'fallback source',
                                        ])) ?></small>
                                    </a>
                                </div>
                                <div class="payment-api-note"><?= e($tl([
                                    'ru' => 'Если админ нажимает "Обновить курсы", синхронизация запускается сразу. Все изменения пишутся в историю обновления курсов ниже.',
                                    'uk' => 'Якщо адмін натискає "Оновити курси", синхронізація запускається одразу. Усі зміни записуються в історію оновлення курсів нижче.',
                                    'pl' => 'Jesli admin kliknie "Synchronizuj kursy", synchronizacja uruchomi sie od razu. Wszystkie zmiany trafiaja do historii kursow ponizej.',
                                    'en' => 'If the admin clicks "Sync Rates Now", synchronization starts immediately. Every change is written to the update history below.',
                                ])) ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="admin-form-group">
                        <label><?= e($isRu ? 'Инструкции в окне пополнения (HTML)' : 'Deposit Modal Helper Text (HTML)') ?></label>
                        <textarea name="info_instructions" id="settings_info_instructions" class="admin-input d-none" rows="6"><?= e($infoInstructions) ?></textarea>
                        <div class="aifo-method-settings" style="margin-top: 0;">
                            <div class="aifo-method-head">
                                <div>
                                    <strong><?= e($isRu ? 'Редактор инструкции' : 'Instruction editor') ?></strong>
                                    <span><?= e($isRu ? 'Откроется отдельное модальное окно, где удобнее редактировать HTML и сразу видеть структуру.' : 'Open a separate modal to edit HTML in a clearer way.') ?></span>
                                </div>
                                <button type="button" class="admin-btn" onclick="openInstructionsEditor()">
                                    <i class="fas fa-pen-to-square me-2"></i><?= e($isRu ? 'Открыть редактор' : 'Open editor') ?>
                                </button>
                            </div>
                            <div class="aifo-method-help mb-0">
                                <?= e($isRu ? 'Этот текст показывается в модальном окне помощи на втором шаге пополнения.' : 'This text is shown inside the helper modal on deposit step 2.') ?>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="admin-btn mt-3"><i class="fas fa-save me-2"></i><?= e($isRu ? 'Сохранить настройки' : 'Save Settings') ?></button>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="admin-form-group">
                                <label><?= e($isRu ? 'Webhook после пополнения' : 'Webhook after successful top-up') ?></label>
                                <input type="url" name="payment_success_webhook_url" class="admin-input" value="<?= e($paymentSuccessWebhookUrl) ?>" placeholder="https://discord.com/api/webhooks/...">
                                <div class="form-text text-muted"><?= e($isRu ? 'Сюда придет уведомление о платежке, сумме, SteamID и сумме зачисления.' : 'This webhook receives the gateway, amount, SteamID and credited balance after a successful payment.') ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="admin-form-group">
                                <label><?= e($isRu ? 'ID роли для упоминания' : 'Role ID for mention') ?></label>
                                <input type="text" name="payment_success_webhook_role_id" class="admin-input" value="<?= e($paymentSuccessWebhookRoleId) ?>" placeholder="123456789012345678">
                                <div class="form-text text-muted"><?= e($isRu ? 'Необязательно. Если заполнить, вебхук упомянет эту роль.' : 'Optional. If provided, the webhook will mention this Discord role.') ?></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- 2. CURRENCIES TAB -->
            <div class="tab-pane fade" id="currencies-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><?= e($isRu ? 'Внешние валюты' : 'External Currencies') ?></h4>
                    <div>
                        <button class="admin-btn me-2" onclick="triggerRatesUpdate()" title="<?= e($tl([
                            'ru' => 'Сразу запрашивает свежие курсы по USD и пересчитывает валюты с включенным автообновлением.',
                            'uk' => 'Одразу запитує свіжі курси по USD і перераховує валюти з увімкненим автооновленням.',
                            'pl' => 'Od razu pobiera swieze kursy wzgledem USD i przelicza waluty z wlaczona autoaktualizacja.',
                            'en' => 'Immediately fetches fresh USD rates and recalculates currencies with auto sync enabled.',
                        ])) ?>"><i class="fas fa-arrows-rotate me-2"></i><?= e($isRu ? 'Обновить курсы' : 'Sync Rates Now') ?></button>
                        <button class="admin-btn" onclick="openCurrencyModal()"><i class="fas fa-plus me-2"></i><?= e($isRu ? 'Добавить валюту' : 'Add Currency') ?></button>
                    </div>
                </div>
                <div class="payment-api-card payment-api-card--compact">
                    <div class="payment-api-grid">
                        <div>
                            <div class="admin-card__eyebrow"><?= e($tl([
                                'ru' => 'Памятка для админа',
                                'uk' => "Пам'ятка для адміна",
                                'pl' => 'Notatka dla admina',
                                'en' => 'Admin note',
                            ])) ?></div>
                            <h5><?= e($tl([
                                'ru' => 'Когда автообновление сработает, а когда нет',
                                'uk' => 'Коли автооновлення спрацює, а коли ні',
                                'pl' => 'Kiedy autoaktualizacja zadziala, a kiedy nie',
                                'en' => 'When auto sync works and when it does not',
                            ])) ?></h5>
                            <ul class="payment-api-list">
                                <li><?= e($tl([
                                    'ru' => 'Работает только у валют, где включен переключатель "Автоматическое обновление курса через API".',
                                    'uk' => 'Працює лише для валют, де увімкнено перемикач "Автоматичне оновлення курсу через API".',
                                    'pl' => 'Dziala tylko dla walut, w ktorych wlaczono przelacznik "Automatyczna aktualizacja kursu przez API".',
                                    'en' => 'It works only for currencies with the "Auto sync exchange rate via API" switch enabled.',
                                ])) ?></li>
                                <li><?= e($tl([
                                    'ru' => 'Если API временно недоступно, старый курс просто остается как есть и сайт не падает.',
                                    'uk' => 'Якщо API тимчасово недоступне, старий курс просто залишається як є і сайт не падає.',
                                    'pl' => 'Jesli API jest chwilowo niedostepne, stary kurs po prostu zostaje bez zmian i strona nie przestaje dzialac.',
                                    'en' => 'If the API is temporarily unavailable, the old rate simply stays unchanged and the site keeps working.',
                                ])) ?></li>
                                <li><?= e($tl([
                                    'ru' => 'История ниже показывает, какой курс менялся, на сколько и кем был запущен апдейт.',
                                    'uk' => 'Історія нижче показує, який курс змінювався, на скільки і ким був запущений апдейт.',
                                    'pl' => 'Historia ponizej pokazuje, ktory kurs sie zmienil, o ile i kto uruchomil aktualizacje.',
                                    'en' => 'The history below shows which rate changed, by how much, and who triggered the update.',
                                ])) ?></li>
                            </ul>
                        </div>
                        <div class="payment-api-meta">
                            <span class="payment-api-pill">
                                <i class="fas fa-dollar-sign"></i>
                                <?= e($tl([
                                    'ru' => 'Опорный курс сейчас: 1 USD = ',
                                    'uk' => 'Опорний курс зараз: 1 USD = ',
                                    'pl' => 'Kurs bazowy teraz: 1 USD = ',
                                    'en' => 'Current anchor rate: 1 USD = ',
                                ])) ?><?= number_format($usdToYu, 4) ?> <?= e($baseSymbol) ?>
                            </span>
                            <span class="payment-api-pill">
                                <i class="fas fa-percent"></i>
                                <?= e($tl([
                                    'ru' => 'Глобальная наценка системы: ',
                                    'uk' => 'Глобальна націнка системи: ',
                                    'pl' => 'Globalna marza systemu: ',
                                    'en' => 'Global system markup: ',
                                ])) ?><?= number_format($systemMarkup, 2) ?>%
                            </span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th><?= e($isRu ? 'Код' : 'Code') ?></th>
                                <th><?= e($isRu ? 'Название' : 'Name') ?></th>
                                <th><?= e($isRu ? 'Курс (1 ед. = Х Yu)' : 'Rate (1 unit = X Yu)') ?></th>
                                <th><?= e($isRu ? 'Авто-обновление' : 'Auto Sync') ?></th>
                                <th><?= e($isRu ? 'Наценка %' : 'Markup %') ?></th>
                                <th><?= e($isRu ? 'Обновлено' : 'Updated') ?></th>
                                <th><?= e($isRu ? 'Действия' : 'Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($currenciesList as $c): ?>
                                <tr>
                                    <td><?= $c['id'] ?></td>
                                    <td><strong><?= e($c['code']) ?></strong></td>
                                    <td><?= e($c['name']) ?></td>
                                    <td>1 <?= e($c['code']) ?> = <?= number_format($c['rate_to_base'], 4) ?> <?= e($baseSymbol) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $c['auto_update'] ? 'success' : 'secondary' ?>">
                                            <?= $c['auto_update'] ? ($isRu ? 'Да' : 'Yes') : ($isRu ? 'Нет' : 'No') ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($c['markup_percent'], 2) ?>%</td>
                                    <td><small><?= e($c['updated_at'] ?? $c['created_at'] ?? '-') ?></small></td>
                                    <td>
                                        <button class="btn-action btn-action-edit me-1" onclick="editCurrency(<?= e(json_encode($c)) ?>)"><i class="fas fa-edit"></i></button>
                                        <button class="btn-action btn-action-delete" onclick="deleteCurrency(<?= $c['id'] ?>)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h5 class="mt-5 mb-3"><?= e($isRu ? 'История изменений курсов' : 'Exchange Rate Update History') ?></h5>
                <div class="table-responsive">
                    <table class="admin-table text-muted" style="font-size:12px;">
                        <thead>
                            <tr>
                                <th><?= e($isRu ? 'Валюта' : 'Currency') ?></th>
                                <th><?= e($isRu ? 'Старый курс' : 'Old Rate') ?></th>
                                <th><?= e($isRu ? 'Новый курс' : 'New Rate') ?></th>
                                <th><?= e($isRu ? 'Кем обновлено' : 'Updated By') ?></th>
                                <th><?= e($isRu ? 'Дата' : 'Date') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rateHistoryList as $h): ?>
                                <tr>
                                    <td><strong><?= e($h['currency_code']) ?></strong></td>
                                    <td><?= number_format($h['old_rate'], 4) ?></td>
                                    <td><?= number_format($h['new_rate'], 4) ?></td>
                                    <td><?= e($h['updated_by']) ?></td>
                                    <td><?= $h['created_at'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. PAYMENT METHODS TAB -->
            <div class="tab-pane fade" id="methods-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><?= e($isRu ? 'Платежные системы' : 'Payment Methods') ?></h4>
                    <button class="admin-btn" onclick="openIntegrationModal()"><i class="fas fa-plus me-2"></i><?= e($isRu ? 'Добавить интеграцию' : 'Add integration') ?></button>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th><?= e($isRu ? 'Логотип' : 'Icon') ?></th>
                                <th><?= e($isRu ? 'Название' : 'Name') ?></th>
                                <th><?= e($isRu ? 'Валюта' : 'Currency') ?></th>
                                <th><?= e($isRu ? 'Комиссия %' : 'Fee %') ?></th>
                                <th><?= e($isRu ? 'Лимиты (Min / Max)' : 'Limits (Min / Max)') ?></th>
                                <th><?= e($isRu ? 'Статус' : 'Status') ?></th>
                                <th><?= e($isRu ? 'Действия' : 'Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($paymentMethodsList)): ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="payment-empty-state">
                                            <i class="fas fa-plug-circle-plus"></i>
                                            <strong><?= e($isRu ? 'Платежные системы не подключены' : 'No payment methods connected') ?></strong>
                                            <span><?= e($isRu ? 'Нажми "Добавить интеграцию" и подключи AIFO.PRO.' : 'Click "Add integration" and connect AIFO.PRO.') ?></span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($paymentMethodsList as $m): ?>
                                <tr>
                                    <td><?= $m['id'] ?></td>
                                    <td><img src="<?= e(($m['provider_meta']['image'] ?? '') ?: '/images/awesome/awesome_logo.png') ?>" alt="<?= e($m['name']) ?>" class="payment-brand-logo"></td>
                                    <td><strong><?= e($m['name']) ?></strong></td>
                                    <td><?= e($m['currency_labels'] ?: '-') ?></td>
                                    <td><?= number_format($m['fee_percent'], 2) ?>%</td>
                                    <td><?= number_format($m['min_amount'], 2) ?> / <?= number_format($m['max_amount'], 2) ?> <?= e($m['currency_codes'] ?: '') ?></td>
                                    <td>
                                        <button type="button" class="payment-status-toggle <?= $m['is_active'] ? 'is-active' : 'is-disabled' ?>" onclick="toggleMethodStatus(<?= (int)$m['id'] ?>)">
                                            <?= $m['is_active'] ? ($isRu ? 'Активен' : 'Active') : ($isRu ? 'Отключен' : 'Disabled') ?>
                                        </button>
                                    </td>
                                    <td>
                                        <button class="btn-action btn-action-edit me-1" onclick="editMethod(<?= e(json_encode($m)) ?>)"><i class="fas fa-edit"></i></button>
                                        <?php if (!in_array(($m['provider'] ?? 'manual'), ['aifo', 'anypay'])): ?>
                                            <button class="btn-action btn-action-delete" onclick="deleteMethod(<?= $m['id'] ?>)"><i class="fas fa-trash"></i></button>
                                        <?php else: ?>
                                            <button class="btn-action" type="button" disabled title="<?= e($isRu ? 'Системную интеграцию можно только отключить' : 'System integration can only be disabled') ?>"><i class="fas fa-lock"></i></button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. PROMO CODES TAB -->
            <div class="tab-pane fade" id="promocodes-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><?= e($isRu ? 'Промокоды' : 'Promo Codes') ?></h4>
                    <button class="admin-btn" onclick="openPromoModal()"><i class="fas fa-plus me-2"></i><?= e($isRu ? 'Добавить промокод' : 'Add Promocode') ?></button>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= e($isRu ? 'Код' : 'Code') ?></th>
                                <th><?= e($isRu ? 'Бонус %' : 'Bonus %') ?></th>
                                <th><?= e($isRu ? 'Бонус Flat' : 'Bonus Flat') ?></th>
                                <th><?= e($isRu ? 'Мин. сумма' : 'Min Deposit') ?></th>
                                <th><?= e($isRu ? 'Использования' : 'Activations') ?></th>
                                <th><?= e($isRu ? 'Истекает' : 'Expires At') ?></th>
                                <th><?= e($isRu ? 'Действия' : 'Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($promocodesList as $p): ?>
                                <tr>
                                    <td><strong class="text-success"><?= e($p['code']) ?></strong></td>
                                    <td><?= number_format($p['bonus_percent'], 2) ?>%</td>
                                    <td><?= number_format($p['bonus_flat'], 2) ?> <?= e($baseSymbol) ?></td>
                                    <td><?= number_format($p['min_amount'], 2) ?> <?= e($baseSymbol) ?></td>
                                    <td><?= $p['used_activations'] ?> / <?= $p['max_activations'] > 0 ? $p['max_activations'] : '∞' ?></td>
                                    <td><?= $p['expires_at'] ? e($p['expires_at']) : '—' ?></td>
                                    <td>
                                        <button class="btn-action btn-action-edit me-1" onclick="editPromo(<?= e(json_encode($p)) ?>)"><i class="fas fa-edit"></i></button>
                                        <button class="btn-action btn-action-delete" onclick="deletePromo(<?= $p['id'] ?>)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 5. PRESETS (READY SUMS) TAB -->
            <div class="tab-pane fade" id="presets-pane" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4><?= e($isRu ? 'Кнопки готовых сумм' : 'Ready Sums Presets') ?></h4>
                    <button class="admin-btn" onclick="openPresetModal()"><i class="fas fa-plus me-2"></i><?= e($isRu ? 'Добавить сумму' : 'Add Preset') ?></button>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th><?= e($isRu ? 'Сумма' : 'Amount') ?></th>
                                <th><?= e($isRu ? 'Популярный' : 'Is Popular') ?></th>
                                <th><?= e($isRu ? 'Порядок' : 'Sort Order') ?></th>
                                <th><?= e($isRu ? 'Действия' : 'Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($presetsList as $pr): ?>
                                <tr>
                                    <td><strong><?= number_format($pr['amount'], 2) ?> <?= e($baseSymbol) ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?= $pr['is_popular'] ? 'success' : 'secondary' ?>">
                                            <?= $pr['is_popular'] ? ($isRu ? 'Да' : 'Yes') : ($isRu ? 'Нет' : 'No') ?>
                                        </span>
                                    </td>
                                    <td><?= $pr['sort_order'] ?></td>
                                    <td>
                                        <button class="btn-action btn-action-edit me-1" onclick="editPreset(<?= e(json_encode($pr)) ?>)"><i class="fas fa-edit"></i></button>
                                        <button class="btn-action btn-action-delete" onclick="deletePreset(<?= $pr['id'] ?>)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 6. TRANSACTIONS TAB -->
            <div class="tab-pane fade" id="transactions-pane" role="tabpanel">
                <div class="admin-table-toolbar">
                    <div>
                        <div class="admin-card__eyebrow"><?= e($isRu ? 'Логи пополнений' : 'Deposit logs') ?></div>
                        <h4><?= e($isRu ? 'История пополнений баланса' : 'Balance Deposits History') ?></h4>
                    </div>
                    <button type="button" class="admin-soft-btn admin-soft-btn--danger" onclick="deleteUnsuccessfulTransactions()">
                        <i class="fas fa-broom me-2"></i><?= e($isRu ? 'Удалить все неуспешные' : 'Delete unsuccessful') ?>
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>SteamID</th>
                                <th><?= e($isRu ? 'Сумма' : 'Cost') ?></th>
                                <th><?= e($isRu ? 'Система' : 'Gateway') ?></th>
                                <th><?= e($isRu ? 'Промокод' : 'Promo') ?></th>
                                <th><?= e($isRu ? 'Зачислено' : 'Coins Credited') ?></th>
                                <th><?= e($isRu ? 'Статус' : 'Status') ?></th>
                                <th><?= e($isRu ? 'Дата' : 'Date') ?></th>
                                <th><?= e($isRu ? 'Действия' : 'Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactionsList as $t): ?>
                                <tr>
                                    <td><small class="text-muted"><?= e($t['id']) ?></small></td>
                                    <td><code><?= e($t['user_id']) ?></code></td>
                                    <td><strong><?= number_format($t['amount'], 2) ?> <?= e($t['currency_code']) ?></strong></td>
                                    <td><div class="d-flex align-items-center gap-2"><img src="<?= e(($t['provider_meta']['image'] ?? '') ?: '/images/awesome/awesome_logo.png') ?>" alt="<?= e($t['payment_name']) ?>" class="transaction-brand-logo"><span><?= e($t['payment_name']) ?></span></div></td>
                                    <td><?= $t['promo_code'] ? '<span class="text-success">' . e($t['promo_code']) . '</span>' : '-' ?></td>
                                    <td><strong class="text-info"><?= number_format($t['final_yu'], 2) ?> Yu</strong></td>
                                    <td>
                                        <span class="status-pill status-<?= e($t['status']) ?>">
                                            <?= e($t['status']) ?>
                                        </span>
                                    </td>
                                    <td><small><?= $t['created_at'] ?></small></td>
                                    <td>
                                        <?php if ($t['status'] === 'pending'): ?>
                                            <button class="btn-action btn-action-success me-1" onclick="completeTransaction('<?= e($t['id']) ?>')" title="<?= e($isRu ? 'Зачислить вручную' : 'Credit manually') ?>"><i class="fas fa-check"></i></button>
                                        <?php endif; ?>
                                        <button class="btn-action btn-action-delete" onclick="deleteTransaction('<?= e($t['id']) ?>')" title="<?= e($isRu ? 'Удалить транзакцию из истории' : 'Delete transaction from history') ?>"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- MODALS FOR DYNAMIC ADDS/EDITS -->
    <!-- 1. Currency Modal -->
    <div class="modal fade" id="currencyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="currencyForm" onsubmit="saveCurrency(event)">
                    <input type="hidden" name="id" id="curr_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="currModalTitle"><?= e($isRu ? 'Валюта' : 'Currency') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Название' : 'Name') ?></label>
                            <input type="text" name="name" id="curr_name" class="admin-input" required placeholder="Grivna">
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Код валюты (3 буквы)' : 'Currency Code (3 letters)') ?></label>
                            <input type="text" name="code" id="curr_code" class="admin-input" required maxlength="3" placeholder="UAH">
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Курс к базовой валюте (1 ед. = Х Yu)' : 'Rate to Base (1 unit = X Yu)') ?></label>
                            <input type="number" step="0.000001" name="rate_to_base" id="curr_rate" class="admin-input" required placeholder="1.0">
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Процент наценки (%)' : 'Markup Percentage (%)') ?></label>
                            <input type="number" step="0.01" name="markup_percent" id="curr_markup" class="admin-input" value="0.00" required>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="auto_update" id="curr_auto" value="1">
                            <label class="form-check-label" for="curr_auto">
                                <?= e($isRu ? 'Автоматическое обновление курса через API' : 'Auto sync exchange rate via API') ?>
                            </label>
                        </div>
                        <div class="form-text text-muted">
                            <?= e($tl([
                                'ru' => 'Включайте только для валют, которые должны пересчитываться автоматически. Источник курса: USD API -> ваш базовый курс USD -> наценки системы и валюты.',
                                'uk' => 'Вмикайте лише для валют, які мають перераховуватися автоматично. Джерело курсу: USD API -> ваш базовий курс USD -> націнки системи та валюти.',
                                'pl' => 'Włączaj tylko dla walut, które mają być przeliczane automatycznie. Źródło kursu: API USD -> twój bazowy kurs USD -> marża systemu i waluty.',
                                'en' => 'Enable only for currencies that should be recalculated automatically. Rate source: USD API -> your base USD rate -> system and currency markups.',
                            ])) ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-btn bg-secondary" data-bs-dismiss="modal"><?= e($isRu ? 'Отмена' : 'Cancel') ?></button>
                        <button type="submit" class="admin-btn"><?= e($isRu ? 'Сохранить' : 'Save') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 2. Integration Picker Modal -->
    <div class="modal fade" id="integrationModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><?= e($isRu ? 'Добавить платежную интеграцию' : 'Add payment integration') ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="integration-picker">
                        <button type="button" class="integration-select-trigger" onclick="toggleIntegrationOptions()">
                            <span class="integration-icon"><i class="fas fa-layer-group"></i></span>
                            <span>
                                <span class="integration-title" id="integrationSelectedTitle"><?= e($isRu ? 'Выберите платежную систему' : 'Choose payment system') ?></span>
                                <span class="integration-subtitle" id="integrationSelectedSubtitle"><?= e($isRu ? 'Список содержит только реально доступные интеграции' : 'Only real available integrations are shown') ?></span>
                            </span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="integration-options" id="integrationOptions">
                            <button type="button" class="integration-option" data-provider="aifo" onclick="chooseIntegration('aifo')">
                                <img src="/modules/payments/img/aifo.png" alt="AIFO.PRO" class="integration-logo">
                                <span>
                                    <span class="integration-title">AIFO.PRO</span>
                                    <span class="integration-subtitle"><?= e($isRu ? 'Приоритетный вариант: реальные карты, криптовалюта и Stripe через AIFO. Рабочий checkout и callback.' : 'Priority option: real cards, crypto and Stripe via AIFO. Working checkout and callback.') ?></span>
                                    <span class="integration-subtitle"><?= e($isRu ? 'Для быстрого подключения рекомендуем начать с AIFO.PRO.' : 'For the fastest setup, we recommend starting with AIFO.PRO.') ?></span>
                                </span>
                                <i class="fas fa-check"></i>
                            </button>
                            <button type="button" class="integration-option" data-provider="anypay" onclick="chooseIntegration('anypay')">
                                <img src="/modules/payments/img/anypay.svg" alt="AnyPay" class="integration-logo">
                                <span>
                                    <span class="integration-title">AnyPay.io</span>
                                    <span class="integration-subtitle"><?= e($isRu ? 'Тоже рекомендуем как рабочую альтернативу: карты РФ, СБП, СНГ и криптовалюта.' : 'Also recommended as a solid alternative: RU cards, SBP, CIS and crypto.') ?></span>
                                    <span class="integration-subtitle"><?= e($isRu ? 'Резервный вариант без скидок. Обычное подключение через AnyPay.' : 'Backup option without discounts. Standard AnyPay setup.') ?></span>
                                </span>
                                <i class="fas fa-check"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="admin-btn bg-secondary" data-bs-dismiss="modal"><?= e($isRu ? 'Отмена' : 'Cancel') ?></button>
                    <button type="button" class="admin-btn" onclick="continueIntegrationSetup()"><?= e($isRu ? 'Продолжить' : 'Continue') ?></button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Method Modal -->
    <div class="modal fade" id="methodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="methodForm" onsubmit="saveMethod(event)">
                    <input type="hidden" name="id" id="meth_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="methModalTitle"><?= e($isRu ? 'Способ оплаты' : 'Payment Method') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Название' : 'Name') ?></label>
                            <input type="hidden" name="name" id="meth_name" value="">
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Иконка (класс FontAwesome)' : 'Icon (FontAwesome class)') ?></label>
                            <input type="hidden" name="icon" id="meth_icon" value="fa-solid fa-credit-card">
                            <div class="method-provider-summary">
                                <div class="method-provider-summary__logo">
                                    <img src="/images/awesome/awesome_logo.png" alt="" id="meth_preview_logo" class="method-preview-logo">
                                </div>
                                <div class="method-provider-summary__copy">
                                    <span><?= e($isRu ? 'Платежная система' : 'Payment system') ?></span>
                                    <strong id="meth_provider_title">Payment method</strong>
                                    <small><?= e($isRu ? 'Название фиксированное, чтобы не путать игроков и историю транзакций.' : 'The name is fixed to keep players and transaction history clear.') ?></small>
                                </div>
                            </div>
                            <div class="method-preview-card">
                            <img src="/images/awesome/awesome_logo.png" alt="" class="method-preview-logo method-preview-logo--legacy">
                            </div>
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Валюта платежной системы' : 'Payment Currency') ?></label>
                            <select name="currency_ids[]" id="meth_currency" class="admin-input admin-input--multiselect" multiple required>
                                <?php foreach ($currenciesList as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= e($c['code']) ?> (<?= e($c['name']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <div class="method-helper-text"><?= e($isRu ? 'Можно выбрать несколько валют. AIFO отправляет запрос в UAH, AnyPay обычно в RUB, а сайт показывает игроку сумму через свои курсы.' : 'You can select multiple currencies. AIFO sends requests in UAH, AnyPay usually in RUB, and the site displays the amount through its own rates.') ?></div>
                            <div class="currency-chip-grid" id="methodCurrencyGrid">
                                <?php foreach ($currenciesList as $c): ?>
                                    <label class="currency-chip" data-currency-id="<?= (int)$c['id'] ?>">
                                        <input type="checkbox" value="<?= (int)$c['id'] ?>">
                                        <span class="currency-chip__check"></span>
                                        <span class="currency-chip__copy">
                                            <strong><?= e($c['code']) ?></strong>
                                            <span><?= e($c['name']) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Комиссия системы (%)' : 'Payment Fee (%)') ?></label>
                            <input type="number" step="0.01" name="fee_percent" id="meth_fee" class="admin-input" required value="0.00">
                            <div class="method-limits-inline">
                                <div>
                                    <label><?= e($isRu ? 'Мин. сумма' : 'Min amount') ?></label>
                                    <input type="number" step="0.01" data-old-name="min_amount" id="meth_min_inline_old" class="admin-input" value="1.00" disabled>
                                </div>
                                <div>
                                    <label><?= e($isRu ? 'Макс. сумма' : 'Max amount') ?></label>
                                    <input type="number" step="0.01" data-old-name="max_amount" id="meth_max_inline_old" class="admin-input" value="10000.00" disabled>
                                </div>
                            </div>
                        </div>
                        <div class="admin-form-group" style="display:none;">
                            <label><?= e($isRu ? 'Провайдер' : 'Provider') ?></label>
                            <select name="provider" id="meth_provider" class="admin-input" onchange="toggleProviderSettings()">
                                <option value="manual"><?= e($isRu ? 'Пользовательский способ' : 'Custom method') ?></option>
                                <option value="aifo">AIFO.PRO</option>
                                <option value="anypay">AnyPay.io</option>
                            </select>
                        </div>
                        <div id="aifoMethodSettings" class="aifo-method-settings" style="display: none;">
                            <div class="aifo-method-head">
                                <div>
                                    <strong>AIFO.PRO</strong>
                                    <span><?= e($isRu ? 'Реальная интеграция для украинских карт, криптовалюты и Stripe.' : 'Real integration for Ukrainian cards, crypto and Stripe.') ?></span>
                                </div>
                                <a href="/go/aifo" target="_blank" rel="noopener"><i class="fas fa-plug me-2"></i><?= e($isRu ? 'Зарегистрироваться в AIFO' : 'Register in AIFO') ?></a>
                            </div>
                            <div class="aifo-method-help">
                                <?= e($isRu ? 'Сначала зарегистрируйтесь через кнопку выше. Потом создайте кассу в AIFO и скопируйте Shop ID и секретный ключ. В кабинете AIFO укажи Callback URL на адрес ниже. Success URL можно поставить на главную страницу сайта, например https://ваш-сайт/ru — сайт сам поймёт успешный возврат и зачислит баланс.' : 'Register first using the button above. Then create a shop in AIFO and copy Shop ID and the secret key. In the AIFO cabinet set Callback URL to the address below. You can set Success URL to your site home page, for example https://your-site/en — the site will detect the successful return and credit the balance.') ?>
                                <code><?= e(((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . safeRequestAuthority('localhost') . '/api/payments/aifo/callback') ?></code>
                                <?= e($isRu ? 'Ниже пример кода верификации AIFO. Сейчас он уже добавлен в views/partials/footer.php как временный скрытый HTML-блок, чтобы не был виден пользователям. После успешной верификации в AIFO этот код можно удалить.' : 'Below is an example of the AIFO verification code. It is already added to views/partials/footer.php as a temporary hidden HTML block so users do not see it. After successful AIFO verification, you can remove this code.') ?>
                                <code><?= e('<a href="https://aifo.pro" data-aifo-verification="1nIQwpVi"><img src="https://aifo.pro/app/public/img/logob.png" alt="AIFO"></a>') ?></code>
                            </div>
                            <div class="aifo-method-help">
                                <?= e($isRu ? 'Для подтверждения сайта AnyPay метатег добавлен в head главной страницы: modules/home/view.php. Замените только значение content на код из своего проекта AnyPay, откройте главную страницу сайта и нажмите Подтвердить в AnyPay.' : 'For AnyPay site verification, the meta tag is added to the home page head: modules/home/view.php. Replace only the content value with the code from your AnyPay project, open the site home page, then click Verify in AnyPay.') ?>
                                <code style="display:none;"><?= e('<meta name="anypay-verification" content="78ce8cb937a99f4c8e12d32dfb82">') ?></code>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="admin-form-group">
                                        <label>Shop ID</label>
                                        <input type="text" id="meth_aifo_shop_id" class="admin-input" value="<?= e($aifoShopId) ?>" placeholder="123">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="admin-form-group">
                                        <label><?= e($isRu ? 'Секретный ключ кассы' : 'Checkout secret key') ?></label>
                                        <input type="password" id="meth_aifo_secret_key" class="admin-input" value="<?= e($aifoSecretKey) ?>" placeholder="kassa_secretkey">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="admin-form-group">
                                        <label>Checkout URL</label>
                                        <input type="url" id="meth_aifo_checkout_base" class="admin-input" value="<?= e($aifoCheckoutBase) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="anypayMethodSettings" class="anypay-method-settings" style="display: none;">
                            <div class="aifo-method-head anypay-method-head">
                                <div>
                                    <strong>AnyPay.io</strong>
                                    <span><?= e($isRu ? 'Профессиональный прием платежей для игровых проектов.' : 'Professional payment processing for game projects.') ?></span>
                                </div>
                                <a href="/go/anypay" target="_blank" rel="noopener"><i class="fas fa-rocket me-2"></i><?= e($isRu ? 'Перейти к регистрации' : 'Open registration') ?></a>
                            </div>
                            <div class="aifo-method-help">
                                <?= e($isRu ? 'Создайте проект, укажите URL сайта и настройте URL оповещения (IPN):' : 'Create a project, set your site URL and configure the IPN/notification URL:') ?>
                                <code><?= e(((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . safeRequestAuthority('localhost') . '/api/payments/anypay/callback') ?></code>
                                <br>
                                <?= e($isRu ? 'Подтверждение сайта: метатег AnyPay уже добавлен в head главной страницы, файл modules/home/view.php. Для другого сайта замените только content на код из своего проекта AnyPay.' : 'Site verification: the AnyPay meta tag is already added to the home page head, file modules/home/view.php. For another site, replace only content with the code from your AnyPay project.') ?>
                                <code><?= e('<meta name="anypay-verification" content="78ce8cb937a99f4c8e12d32dfb82">') ?></code>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="admin-form-group">
                                        <label>ID Проекта (Project ID)</label>
                                        <input type="text" id="meth_anypay_project_id" class="admin-input" value="<?= e($anypayProjectId) ?>" placeholder="12345">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="admin-form-group">
                                        <label>API ID</label>
                                        <input type="text" id="meth_anypay_api_id" class="admin-input" value="<?= e($anypayApiId) ?>" placeholder="12345">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="admin-form-group">
                                        <label>API KEY</label>
                                        <input type="password" id="meth_anypay_api_key" class="admin-input" value="<?= e($anypayApiKey) ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="admin-form-group">
                                        <label><?= e($isRu ? 'Секретный ключ' : 'Secret key') ?></label>
                                        <input type="hidden" id="meth_anypay_secret_key" value="<?= e($anypaySecretKey) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="admin-form-group">
                                    <label><?= e($isRu ? 'Мин. сумма' : 'Min Amount') ?></label>
                                    <input type="number" step="0.01" name="min_amount" id="meth_min" class="admin-input" required value="1.00">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="admin-form-group">
                                    <label><?= e($isRu ? 'Макс. сумма' : 'Max Amount') ?></label>
                                    <input type="number" step="0.01" name="max_amount" id="meth_max" class="admin-input" required value="10000.00">
                                </div>
                            </div>
                        </div>
                        <label class="admin-toggle mb-3">
                            <input type="checkbox" name="is_active" id="meth_active" value="1" checked>
                            <span class="admin-toggle__thumb"></span>
                            <span class="admin-toggle__label">
                                <?= e($isRu ? 'Активен' : 'Active') ?>
                            </span>
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-btn bg-secondary" data-bs-dismiss="modal"><?= e($isRu ? 'Отмена' : 'Cancel') ?></button>
                        <button type="submit" class="admin-btn"><?= e($isRu ? 'Сохранить' : 'Save') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 3. Promo Modal -->
    <div class="modal fade" id="promoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="promoForm" onsubmit="savePromo(event)">
                    <input type="hidden" name="id" id="promo_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="promoModalTitle"><?= e($isRu ? 'Промокод' : 'Promo Code') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Код' : 'Code') ?></label>
                            <input type="text" name="code" id="promo_code" class="admin-input" required placeholder="AWESOME10">
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="admin-form-group">
                                    <label><?= e($isRu ? 'Бонус (%)' : 'Bonus (%)') ?></label>
                                    <input type="number" step="0.01" name="bonus_percent" id="promo_bp" class="admin-input" required value="0.00">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="admin-form-group">
                                    <label><?= e($isRu ? 'Бонус (Фикс. сумма)' : 'Bonus (Flat amount)') ?></label>
                                    <input type="number" step="0.01" name="bonus_flat" id="promo_bf" class="admin-input" required value="0.00">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6">
                                <div class="admin-form-group">
                                    <label><?= e($isRu ? 'Мин. сумма' : 'Min Deposit') ?></label>
                                    <input type="number" step="0.01" name="min_amount" id="promo_min" class="admin-input" required value="0.00">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="admin-form-group">
                                    <label><?= e($isRu ? 'Макс. активаций' : 'Max Activations') ?></label>
                                    <input type="number" name="max_activations" id="promo_max" class="admin-input" required value="0">
                                    <div class="form-text text-muted"><?= e($isRu ? '0 для безлимита' : '0 for unlimited') ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Дата истечения' : 'Expiration Date') ?></label>
                            <input type="datetime-local" name="expires_at" id="promo_expires" class="admin-input">
                        </div>
                        <label class="admin-toggle">
                            <input type="checkbox" name="is_public" id="promo_public" value="1">
                            <span class="admin-toggle__thumb"></span>
                            <span class="admin-toggle__label"><?= e($isRu ? 'Показывать промокод на сайте' : 'Show promo code on the site') ?></span>
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-btn bg-secondary" data-bs-dismiss="modal"><?= e($isRu ? 'Отмена' : 'Cancel') ?></button>
                        <button type="submit" class="admin-btn"><?= e($isRu ? 'Сохранить' : 'Save') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 4. Preset Modal -->
    <div class="modal fade" id="presetModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="presetForm" onsubmit="savePreset(event)">
                    <input type="hidden" name="id" id="preset_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="presetModalTitle"><?= e($isRu ? 'Готовая сумма' : 'Ready Sum Preset') ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Сумма' : 'Amount') ?></label>
                            <input type="number" name="amount" id="preset_amount" class="admin-input" required placeholder="1000">
                        </div>
                        <div class="admin-form-group">
                            <label><?= e($isRu ? 'Порядок сортировки' : 'Sort Order') ?></label>
                            <input type="number" name="sort_order" id="preset_sort" class="admin-input" required value="0">
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="is_popular" id="preset_pop" value="1">
                            <label class="form-check-label" for="preset_pop">
                                <?= e($isRu ? 'Популярное предложение (выделение)' : 'Popular offer (highlight)') ?>
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="admin-btn bg-secondary" data-bs-dismiss="modal"><?= e($isRu ? 'Отмена' : 'Cancel') ?></button>
                        <button type="submit" class="admin-btn"><?= e($isRu ? 'Сохранить' : 'Save') ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="instructionsEditorModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title"><?= e($isRu ? 'Инструкции в окне пополнения' : 'Deposit helper instructions') ?></h5>
                        <div class="form-text text-muted mb-0"><?= e($isRu ? 'Этот HTML будет показан пользователю во вспомогательном модальном окне на шаге выбора платежной системы.' : 'This HTML will be shown in the helper modal on the payment-method step.') ?></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <textarea id="instructionsEditorTextarea" class="admin-input" rows="12"><?= e($infoInstructions) ?></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="admin-btn bg-secondary" data-bs-dismiss="modal"><?= e($isRu ? 'Закрыть' : 'Close') ?></button>
                    <button type="button" class="admin-btn" onclick="applyInstructionsEditor()"><?= e($isRu ? 'Применить' : 'Apply') ?></button>
                </div>
            </div>
        </div>
    </div>
    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables for modals
        let currencyModal, integrationModal, methodModal, promoModal, presetModal, instructionsEditorModal;
        let selectedIntegrationProvider = '';

        document.addEventListener('DOMContentLoaded', () => {
            currencyModal = new bootstrap.Modal(document.getElementById('currencyModal'));
            integrationModal = new bootstrap.Modal(document.getElementById('integrationModal'));
            methodModal = new bootstrap.Modal(document.getElementById('methodModal'));
            promoModal = new bootstrap.Modal(document.getElementById('promoModal'));
            presetModal = new bootstrap.Modal(document.getElementById('presetModal'));
            instructionsEditorModal = new bootstrap.Modal(document.getElementById('instructionsEditorModal'));
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
        });

        // 1. Save Settings
        function saveSettings(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());

            fetch('/api/admin/payments/settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    alert('<?= $isRu ? "Настройки успешно сохранены!" : "Settings saved successfully!" ?>');
                    window.location.reload();
                } else {
                    alert(res.message || 'Error saving settings');
                }
            });
        }

        // 2. Currencies Management
        function openCurrencyModal() {
            document.getElementById('currencyForm').reset();
            document.getElementById('curr_id').value = '';
            document.getElementById('currModalTitle').innerText = '<?= $isRu ? "Добавить валюту" : "Add Currency" ?>';
            currencyModal.show();
        }

        function editCurrency(c) {
            document.getElementById('curr_id').value = c.id;
            document.getElementById('curr_name').value = c.name;
            document.getElementById('curr_code').value = c.code;
            document.getElementById('curr_rate').value = c.rate_to_base;
            document.getElementById('curr_markup').value = c.markup_percent;
            document.getElementById('curr_auto').checked = c.auto_update == 1;
            document.getElementById('currModalTitle').innerText = '<?= $isRu ? "Редактировать валюту" : "Edit Currency" ?>';
            currencyModal.show();
        }

        function saveCurrency(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            data.auto_update = document.getElementById('curr_auto').checked ? 1 : 0;

            fetch('/api/admin/payments/currencies?action=save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    currencyModal.hide();
                    window.location.reload();
                } else {
                    alert(res.message);
                }
            });
        }

        function deleteCurrency(id) {
            if (!confirm('<?= $isRu ? "Вы уверены, что хотите удалить валюту?" : "Are you sure you want to delete this currency?" ?>')) return;
            fetch('/api/admin/payments/currencies?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) window.location.reload();
            });
        }

        function triggerRatesUpdate() {
            fetch('/api/admin/payments/settings', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    base_currency_name: '<?= e($baseName) ?>',
                    base_currency_symbol: '<?= e($baseSymbol) ?>',
                    usd_to_yu_base_rate: '<?= e($usdToYu) ?>',
                    system_markup_percent: '<?= e($systemMarkup) ?>',
                    info_instructions: `<?= e($infoInstructions) ?>`
                })
            })
            .then(res => res.json())
            .then(res => {
                alert('<?= $isRu ? "Курсы успешно обновлены через API!" : "Rates successfully synchronized via API!" ?>');
                window.location.reload();
            });
        }

        // 3. Payment Methods Management
        function openIntegrationModal() {
            selectedIntegrationProvider = '';
            document.getElementById('integrationSelectedTitle').textContent = '<?= $isRu ? "Выберите платежную систему" : "Choose payment system" ?>';
            document.getElementById('integrationSelectedSubtitle').textContent = '<?= $isRu ? "Список содержит только реально доступные интеграции" : "Only real available integrations are shown" ?>';
            document.getElementById('integrationOptions').classList.remove('open');
            document.querySelectorAll('.integration-option').forEach(item => item.classList.remove('active'));
            integrationModal.show();
        }

        function toggleIntegrationOptions() {
            document.getElementById('integrationOptions').classList.toggle('open');
        }

        function chooseIntegration(provider) {
            selectedIntegrationProvider = provider;
            document.querySelectorAll('.integration-option').forEach(item => item.classList.toggle('active', item.dataset.provider === provider));
            if (provider === 'aifo') {
                document.getElementById('integrationSelectedTitle').textContent = 'AIFO.PRO';
                document.getElementById('integrationSelectedSubtitle').textContent = '<?= $isRu ? "Приоритет: карты, крипта и Stripe" : "Priority: cards, crypto and Stripe" ?>';
            } else if (provider === 'anypay') {
                document.getElementById('integrationSelectedTitle').textContent = 'AnyPay.io';
                document.getElementById('integrationSelectedSubtitle').textContent = '<?= $isRu ? "Альтернатива: РФ, СБП, СНГ, крипта" : "Alternative: RU, SBP, CIS, crypto" ?>';
            }
            document.getElementById('integrationOptions').classList.remove('open');
        }

        function openInstructionsEditor() {
            const source = document.getElementById('settings_info_instructions');
            const editor = document.getElementById('instructionsEditorTextarea');
            if (source && editor) editor.value = source.value;
            instructionsEditorModal.show();
        }

        function applyInstructionsEditor() {
            const source = document.getElementById('settings_info_instructions');
            const editor = document.getElementById('instructionsEditorTextarea');
            if (source && editor) source.value = editor.value;
            instructionsEditorModal.hide();
        }

        function continueIntegrationSetup() {
            if (!selectedIntegrationProvider) {
                alert('<?= $isRu ? "Выберите интеграцию" : "Choose an integration" ?>');
                return;
            }
            integrationModal.hide();
            openMethodModal(selectedIntegrationProvider);
        }

        function toggleProviderSettings() {
            const provider = document.getElementById('meth_provider').value;
            const aifoBox = document.getElementById('aifoMethodSettings');
            const anypayBox = document.getElementById('anypayMethodSettings');
            
            if (aifoBox) aifoBox.style.display = provider === 'aifo' ? 'block' : 'none';
            if (anypayBox) anypayBox.style.display = provider === 'anypay' ? 'block' : 'none';
            updateMethodPreview(provider);
        }

        function setMultiSelectValues(select, values) {
            const normalized = (values || []).map(value => String(value));
            [...select.options].forEach(option => {
                option.selected = normalized.includes(String(option.value));
            });
            document.querySelectorAll('#methodCurrencyGrid .currency-chip').forEach(chip => {
                const input = chip.querySelector('input');
                const active = normalized.includes(String(input?.value || ''));
                if (input) input.checked = active;
                chip.classList.toggle('is-selected', active);
            });
        }

        function getMultiSelectValues(select) {
            const chipValues = [...document.querySelectorAll('#methodCurrencyGrid .currency-chip input:checked')].map(input => input.value);
            if (chipValues.length > 0) {
                return chipValues;
            }
            return [...select.selectedOptions].map(option => option.value);
        }

        function bindCurrencyChips() {
            document.querySelectorAll('#methodCurrencyGrid .currency-chip').forEach(chip => {
                chip.addEventListener('click', event => {
                    if (event.target.tagName === 'INPUT') return;
                    event.preventDefault();
                    const input = chip.querySelector('input');
                    if (!input) return;
                    input.checked = !input.checked;
                    const values = [...document.querySelectorAll('#methodCurrencyGrid .currency-chip input:checked')].map(item => item.value);
                    setMultiSelectValues(document.getElementById('meth_currency'), values);
                });
            });
        }

        function updateMethodPreview(provider) {
            const preview = document.getElementById('meth_preview_logo');
            const providerTitle = document.getElementById('meth_provider_title');
            if (!preview) return;
            if (provider === 'aifo') {
                preview.src = '/modules/payments/img/aifo.png';
                preview.alt = '';
                preview.setAttribute('aria-label', 'AIFO.PRO');
                if (providerTitle) providerTitle.textContent = 'AIFO.PRO';
                return;
            }
            if (provider === 'anypay') {
                preview.src = '/modules/payments/img/anypay.svg';
                preview.alt = '';
                preview.setAttribute('aria-label', 'AnyPay');
                if (providerTitle) providerTitle.textContent = 'AnyPay.io';
                return;
            }
            preview.src = '/images/awesome/awesome_logo.png';
            preview.alt = '';
            preview.setAttribute('aria-label', 'Preview');
            if (providerTitle) providerTitle.textContent = '<?= $isRu ? "Свой способ оплаты" : "Custom payment method" ?>';
        }

        function openMethodModal(provider) {
            provider = provider || 'manual';
            document.getElementById('methodForm').reset();
            document.getElementById('meth_id').value = '';
            document.getElementById('meth_provider').value = provider;
            document.getElementById('meth_provider').disabled = (provider === 'aifo' || provider === 'anypay');
            if (provider === 'aifo') {
                document.getElementById('meth_name').value = 'AIFO.PRO';
                document.getElementById('meth_icon').value = 'fa-solid fa-building-columns';
                document.getElementById('meth_fee').value = '2.00';
                document.getElementById('meth_min').value = '10.00';
                document.getElementById('meth_max').value = '50000.00';
                const uah = [...document.getElementById('meth_currency').options].find(option => option.textContent.trim().startsWith('UAH'));
                if (uah) setMultiSelectValues(document.getElementById('meth_currency'), [uah.value]);
                document.getElementById('methModalTitle').innerText = '<?= $isRu ? "Подключить AIFO.PRO" : "Connect AIFO.PRO" ?>';
            } else if (provider === 'anypay') {
                document.getElementById('meth_name').value = 'AnyPay.io';
                document.getElementById('meth_icon').value = 'fa-solid fa-wallet';
                document.getElementById('meth_fee').value = '3.00';
                document.getElementById('meth_min').value = '50.00';
                document.getElementById('meth_max').value = '100000.00';
                const rub = [...document.getElementById('meth_currency').options].find(option => option.textContent.trim().startsWith('RUB'));
                if (rub) setMultiSelectValues(document.getElementById('meth_currency'), [rub.value]);
                document.getElementById('methModalTitle').innerText = '<?= $isRu ? "Подключить AnyPay.io" : "Connect AnyPay.io" ?>';
            } else {
                document.getElementById('methModalTitle').innerText = '<?= $isRu ? "Добавить способ оплаты" : "Add Payment Method" ?>';
            }
            toggleProviderSettings();
            methodModal.show();
        }

        function editMethod(m) {
            document.getElementById('meth_id').value = m.id;
            document.getElementById('meth_name').value = m.name;
            document.getElementById('meth_icon').value = m.icon;
            setMultiSelectValues(document.getElementById('meth_currency'), m.currency_ids || (m.currency_id ? [m.currency_id] : []));
            document.getElementById('meth_fee').value = m.fee_percent;
            document.getElementById('meth_min').value = m.min_amount;
            document.getElementById('meth_max').value = m.max_amount;
            document.getElementById('meth_provider').value = m.provider || 'manual';
            document.getElementById('meth_provider').disabled = ['aifo', 'anypay'].includes(m.provider || 'manual');
            document.getElementById('meth_active').checked = m.is_active == 1;
            document.getElementById('methModalTitle').innerText = '<?= $isRu ? "Редактировать способ оплаты" : "Edit Payment Method" ?>';
            toggleProviderSettings();
            methodModal.show();
        }

        function saveMethod(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            data.currency_ids = getMultiSelectValues(document.getElementById('meth_currency'));
            data.currency_id = data.currency_ids[0] || '';
            data.is_active = document.getElementById('meth_active').checked ? 1 : 0;
            data.provider = document.getElementById('meth_provider').value || 'manual';
            if (data.provider === 'anypay') {
                const legacySecret = document.getElementById('meth_anypay_secret_key');
                const apiKeyInput = document.getElementById('meth_anypay_api_key');
                if (legacySecret && apiKeyInput && !legacySecret.value.trim() && apiKeyInput.value.trim()) {
                    legacySecret.value = apiKeyInput.value.trim();
                }
            }
            if (data.provider === 'aifo') {
                const uah = [...document.getElementById('meth_currency').options].find(option => option.textContent.trim().startsWith('UAH'));
                if (uah) {
                    data.currency_ids = [uah.value];
                    data.currency_id = uah.value;
                    setMultiSelectValues(document.getElementById('meth_currency'), [uah.value]);
                }
                const shopId = document.getElementById('meth_aifo_shop_id').value.trim();
                const secret = document.getElementById('meth_aifo_secret_key').value.trim();
                if (!shopId || !secret) {
                    alert('<?= $isRu ? "Для AIFO укажи Shop ID и секретный ключ кассы" : "AIFO requires Shop ID and checkout secret key" ?>');
                    return;
                }
            }

            if (data.provider === 'anypay') {
                const rub = [...document.getElementById('meth_currency').options].find(option => option.textContent.trim().startsWith('RUB'));
                if (rub) {
                    data.currency_ids = [rub.value];
                    data.currency_id = rub.value;
                    setMultiSelectValues(document.getElementById('meth_currency'), [rub.value]);
                }
                const projId = document.getElementById('meth_anypay_project_id').value.trim();
                const secret = document.getElementById('meth_anypay_secret_key').value.trim();
                if (!projId || !secret) {
                    alert('<?= $isRu ? "Для AnyPay укажи ID проекта и секретный ключ" : "AnyPay requires Project ID and secret key" ?>');
                    return;
                }
            }

            if (data.provider === 'anypay') {
                const apiId = document.getElementById('meth_anypay_api_id')?.value.trim() || '';
                const apiKey = document.getElementById('meth_anypay_api_key')?.value.trim() || document.getElementById('meth_anypay_secret_key').value.trim();
                if (!apiId || !apiKey) {
                    alert('<?= $isRu ? "Для AnyPay укажи API ID и API KEY" : "AnyPay requires API ID and API KEY" ?>');
                    return;
                }
            }

            const saveAifoConfig = () => {
                if (data.provider !== 'aifo') return Promise.resolve({success: true});
                return fetch('/api/admin/payments/aifo/settings', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        aifo_enabled: data.is_active,
                        aifo_shop_id: document.getElementById('meth_aifo_shop_id').value,
                        aifo_secret_key: document.getElementById('meth_aifo_secret_key').value,
                        aifo_checkout_base: document.getElementById('meth_aifo_checkout_base').value
                    })
                }).then(res => res.json());
            };

            const saveAnypayConfig = () => {
                if (data.provider !== 'anypay') return Promise.resolve({success: true});
                return fetch('/api/admin/payments/anypay/settings', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        anypay_enabled: data.is_active,
                        anypay_project_id: document.getElementById('meth_anypay_project_id').value,
                        anypay_api_id: document.getElementById('meth_anypay_api_id')?.value || '',
                        anypay_api_key: document.getElementById('meth_anypay_api_key')?.value || '',
                        anypay_secret_key: document.getElementById('meth_anypay_secret_key').value
                    })
                }).then(res => res.json());
            };

            saveAifoConfig().then(aifoRes => {
                if (!aifoRes.success) throw new Error(aifoRes.message || 'AIFO settings error');
                return saveAnypayConfig();
            }).then(anyRes => {
                if (!anyRes.success) throw new Error(anyRes.message || 'AnyPay settings error');
                return fetch('/api/admin/payments/methods?action=save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
                });
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    methodModal.hide();
                    window.location.reload();
                } else {
                    alert(res.message);
                }
            })
            .catch(err => {
                alert(err.message || 'Error');
            });
        }

        function deleteMethod(id) {
            if (!confirm('<?= $isRu ? "Удалить этот способ оплаты?" : "Delete this payment method?" ?>')) return;
            fetch('/api/admin/payments/methods?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) window.location.reload();
                else alert(res.message || 'Error');
            });
        }

        function toggleMethodStatus(id) {
            fetch('/api/admin/payments/methods?action=toggle-status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) window.location.reload();
                else alert(res.message || 'Error');
            });
        }

        // 4. Promo Codes
        function openPromoModal() {
            document.getElementById('promoForm').reset();
            document.getElementById('promo_id').value = '';
            document.getElementById('promo_public').checked = false;
            document.getElementById('promoModalTitle').innerText = '<?= $isRu ? "Добавить промокод" : "Add Promo Code" ?>';
            promoModal.show();
        }

        function editPromo(p) {
            document.getElementById('promo_id').value = p.id;
            document.getElementById('promo_code').value = p.code;
            document.getElementById('promo_bp').value = p.bonus_percent;
            document.getElementById('promo_bf').value = p.bonus_flat;
            document.getElementById('promo_min').value = p.min_amount;
            document.getElementById('promo_max').value = p.max_activations;
            document.getElementById('promo_public').checked = Number(p.is_public || 0) === 1;
            document.getElementById('promo_expires').value = p.expires_at ? p.expires_at.replace(' ', 'T') : '';
            document.getElementById('promoModalTitle').innerText = '<?= $isRu ? "Редактировать промокод" : "Edit Promo Code" ?>';
            promoModal.show();
        }

        function savePromo(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());

            fetch('/api/admin/payments/promocodes?action=save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    promoModal.hide();
                    window.location.reload();
                } else {
                    alert(res.message);
                }
            });
        }

        function deletePromo(id) {
            if (!confirm('<?= $isRu ? "Удалить этот промокод?" : "Delete this promo code?" ?>')) return;
            fetch('/api/admin/payments/promocodes?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) window.location.reload();
            });
        }

        // 5. Presets
        function openPresetModal() {
            document.getElementById('presetForm').reset();
            document.getElementById('preset_id').value = '';
            document.getElementById('presetModalTitle').innerText = '<?= $isRu ? "Добавить готовый пресет" : "Add Preset" ?>';
            presetModal.show();
        }

        function editPreset(pr) {
            document.getElementById('preset_id').value = pr.id;
            document.getElementById('preset_amount').value = pr.amount;
            document.getElementById('preset_sort').value = pr.sort_order;
            document.getElementById('preset_pop').checked = pr.is_popular == 1;
            document.getElementById('presetModalTitle').innerText = '<?= $isRu ? "Редактировать пресет" : "Edit Preset" ?>';
            presetModal.show();
        }

        function savePreset(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData.entries());
            data.is_popular = document.getElementById('preset_pop').checked ? 1 : 0;

            fetch('/api/admin/payments/presets?action=save', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    presetModal.hide();
                    window.location.reload();
                } else {
                    alert(res.message);
                }
            });
        }

        function deletePreset(id) {
            if (!confirm('<?= $isRu ? "Удалить этот пресет?" : "Delete this preset?" ?>')) return;
            fetch('/api/admin/payments/presets?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) window.location.reload();
            });
        }

        // 6. Complete Transaction Manually
        function completeTransaction(transaction_id) {
            if (!confirm('<?= $isRu ? "Вы действительно хотите принудительно зачислить средства по этой транзакции?" : "Are you sure you want to manually credit this transaction?" ?>')) return;
            fetch('/api/admin/payments/transactions/complete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transaction_id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    alert('<?= $isRu ? "Средства успешно начислены!" : "Funds credited successfully!" ?>');
                    window.location.reload();
                } else {
                    alert(res.message);
                }
            });
        }

        function deleteTransaction(transaction_id) {
            if (!confirm('<?= $isRu ? "Удалить эту транзакцию из истории? Баланс пользователя не изменится." : "Delete this transaction from history? User balance will not change." ?>')) return;
            fetch('/api/admin/payments/transactions/delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ transaction_id })
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    window.location.reload();
                } else {
                    alert(res.message || 'Error');
                }
            });
        }

        function deleteUnsuccessfulTransactions() {
            if (!confirm('<?= $isRu ? "Удалить все транзакции, которые не имеют статус success? Успешные транзакции останутся." : "Delete every transaction that is not success? Successful transactions will stay." ?>')) return;
            fetch('/api/admin/payments/transactions/delete-unsuccessful', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({})
            })
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    alert('<?= $isRu ? "Удалено транзакций: " : "Deleted transactions: " ?>' + (res.deleted || 0));
                    window.location.reload();
                } else {
                    alert(res.message || 'Error');
                }
            });
        }
        chooseIntegration = function(provider) {
            selectedIntegrationProvider = provider;
            document.querySelectorAll('.integration-option').forEach(item => item.classList.toggle('active', item.dataset.provider === provider));
            if (provider === 'aifo') {
                document.getElementById('integrationSelectedTitle').textContent = 'AIFO.PRO';
                document.getElementById('integrationSelectedSubtitle').textContent = '<?= $isRu ? "Украинские карты, Криптовалюта, STRIPE" : "Ukrainian cards, Crypto, STRIPE" ?>';
            } else if (provider === 'anypay') {
                document.getElementById('integrationSelectedTitle').textContent = 'AnyPay.io';
                document.getElementById('integrationSelectedSubtitle').textContent = '<?= $isRu ? "Карты, SBP, СНГ, Криптовалюта" : "Cards, SBP, CIS, Crypto" ?>';
            }
            document.getElementById('integrationOptions').classList.remove('open');
        };

        document.addEventListener('DOMContentLoaded', () => {
            bindCurrencyChips();
            const iconInput = document.getElementById('meth_icon');
            const iconLabel = iconInput ? iconInput.closest('.admin-form-group')?.querySelector('label') : null;
            if (iconLabel) iconLabel.textContent = '';
            const currencySelect = document.getElementById('meth_currency');
            const currencyLabel = currencySelect ? currencySelect.closest('.admin-form-group')?.querySelector('label') : null;
            if (currencyLabel) currencyLabel.textContent = '<?= $isRu ? "Валюты для отображения игроку" : "Currencies shown to players" ?>';
            const optionCards = document.querySelectorAll('.integration-option');
            if (optionCards[0]) {
                const subtitles = optionCards[0].querySelectorAll('.integration-subtitle');
                subtitles.forEach((node, index) => {
                    node.textContent = index === 0
                        ? '<?= $isRu ? "Украинские карты, Криптовалюта, STRIPE." : "Ukrainian cards, Crypto, STRIPE." ?>'
                        : '';
                });
            }
            if (optionCards[1]) {
                const subtitles = optionCards[1].querySelectorAll('.integration-subtitle');
                subtitles.forEach((node, index) => {
                    node.textContent = index === 0
                        ? '<?= $isRu ? "Карты, SBP, СНГ, Криптовалюта." : "Cards, SBP, CIS, Crypto." ?>'
                        : '';
                });
            }
            const aifoInfo = document.querySelector('#aifoMethodSettings .aifo-method-head span');
            if (aifoInfo) aifoInfo.textContent = '<?= $isRu ? "Украинские карты, Криптовалюта, STRIPE." : "Ukrainian cards, Crypto, STRIPE." ?>';
            const anypayInfo = document.querySelector('#anypayMethodSettings .aifo-method-head span');
            if (anypayInfo) anypayInfo.textContent = '<?= $isRu ? "Карты, SBP, СНГ, Криптовалюта." : "Cards, SBP, CIS, Crypto." ?>';
        });
    </script>
</body>
</html>
