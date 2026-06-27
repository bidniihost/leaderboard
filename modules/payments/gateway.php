<?php
/**
 * Simulated Payment Gateway Page
 */
$txId = $_GET['tx'] ?? '';
$isRu = ($currentLang ?? 'en') === 'ru';
$gatewayUser = $_SESSION['steam_user'] ?? null;
$gatewaySteamId = preg_replace('/[^0-9]/', '', (string)($gatewayUser['steamid'] ?? ''));
$gatewayAdminId = preg_replace('/[^0-9]/', '', (string)($config['steamId'] ?? ''));
$isGatewayAdmin = $gatewaySteamId !== '' && $gatewayAdminId !== '' && hash_equals($gatewayAdminId, $gatewaySteamId);

if ($gatewaySteamId === '') {
    http_response_code(401);
    echo 'Unauthorized';
    exit;
}

require_once ROOT_DIR . '/modules/payments/providers.php';

// Load transaction details
$tx = null;
$method = null;
$providerMeta = resolvePaymentProviderMeta([], $currentLang ?? 'en');
if ($txId !== '') {
    try {
        $pdo = getPaymentsPdo($config);
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :id");
        $stmt->execute(['id' => $txId]);
        $tx = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($tx && !$isGatewayAdmin && !hash_equals($gatewaySteamId, (string)($tx['user_id'] ?? ''))) {
            $tx = null;
        }

        if ($tx) {
            $stmtM = $pdo->prepare("SELECT * FROM payment_methods WHERE id = :id");
            $stmtM->execute(['id' => $tx['payment_method_id']]);
            $method = $stmtM->fetch(PDO::FETCH_ASSOC);
            if ($method) {
                $providerMeta = resolvePaymentProviderMeta($method, $currentLang ?? 'en');
            }
        }
    } catch (Exception $e) {
        // Safe fallback
    }
}

if (!$tx) {
    http_response_code(404);
    echo "Transaction not found.";
    exit;
}
$methodProvider = strtolower(trim((string)($method['provider'] ?? 'manual')));
$canSimulatePayment = $isGatewayAdmin && in_array($methodProvider, ['manual', 'simulated'], true);
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrfMetaTag() ?>
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= $isRu ? 'Оплата' : 'Payment Checkout' ?> - <?= e($config['name']) ?></title>
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css">
    <style>
        body {
            background: linear-gradient(135deg, #0b0c10 0%, #1f2833 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-family: 'Inter', system-ui, sans-serif;
            overflow-x: hidden;
            position: relative;
        }

        .ambient-glow {
            position: absolute;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(0, 168, 204, 0.15) 0%, rgba(0,0,0,0) 70%);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            pointer-events: none;
            z-index: 1;
        }

        .gateway-card {
            background: rgba(31, 40, 51, 0.45);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 40px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 2;
        }

        .gateway-logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .gateway-logo img {
            height: 48px;
            filter: drop-shadow(0 0 10px rgba(0, 168, 204, 0.4));
        }

        .gateway-title {
            font-size: 20px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 30px;
            color: #e5e5e5;
            letter-spacing: 0.5px;
        }

        .amount-display {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            margin-bottom: 25px;
        }

        .amount-val {
            font-size: 32px;
            font-weight: 800;
            color: #00e5ff;
        }

        .amount-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.4);
            margin-top: 5px;
        }

        .details-list {
            margin-bottom: 30px;
        }

        .details-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 14px;
        }

        .details-item:last-child {
            border-bottom: none;
        }

        .details-label {
            color: rgba(255,255,255,0.5);
        }

        .details-val {
            font-weight: 600;
            color: #ffffff;
        }

        .btn-pay {
            width: 100%;
            background: linear-gradient(135deg, #00b4db 0%, #0083b0 100%);
            border: none;
            border-radius: 14px;
            padding: 15px;
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(0, 180, 219, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(0, 180, 219, 0.4);
        }

        .btn-pay:active {
            transform: translateY(1px);
        }

        .btn-pay::after {
            content: '';
            position: absolute;
            top: 0; left: -50%; width: 200%; height: 100%;
            background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.2) 50%, rgba(255,255,255,0) 100%);
            transform: skewX(-25deg);
            transition: 0.75s;
            opacity: 0;
        }

        .btn-pay:hover::after {
            left: 125%;
            opacity: 1;
        }

        .btn-cancel {
            display: block;
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.4);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .btn-cancel:hover {
            color: #ff5252;
        }

        /* Success screen overlay */
        .success-overlay {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            background: #0f1319;
            border-radius: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease;
            z-index: 10;
            padding: 30px;
        }

        .success-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: rgba(0, 230, 118, 0.1);
            border: 2px solid #00e676;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            color: #00e676;
            margin-bottom: 20px;
            animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes scaleIn {
            0% { transform: scale(0); }
            100% { transform: scale(1); }
        }

        .success-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #ffffff;
        }

        .success-desc {
            font-size: 14px;
            color: rgba(255,255,255,0.6);
            text-align: center;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="ambient-glow"></div>

    <div class="gateway-card">
        <!-- Success Screen Overlay -->
        <div class="success-overlay" id="successOverlay">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            <div class="success-title"><?= $isRu ? 'Успешно!' : 'Payment Success!' ?></div>
            <div class="success-desc"><?= $isRu ? 'Ваш баланс успешно пополнен. Перенаправление на главную...' : 'Your balance has been topped up. Redirecting back...' ?></div>
        </div>

        <div class="gateway-logo">
            <img src="<?= e($providerMeta['image'] ?: '/images/awesome/awesome_logo.png') ?>" alt="<?= e($providerMeta['title'] ?? 'Logo') ?>">
        </div>

        <div class="gateway-title">
            <?= $canSimulatePayment ? ($isRu ? 'Тестовая оплата администратора' : 'Administrator test payment') : ($isRu ? 'Ожидает подтверждения' : 'Awaiting confirmation') ?>
        </div>

        <div class="amount-display">
            <div class="amount-val"><?= number_format($tx['amount'], 2) ?> <?= e($tx['currency_code']) ?></div>
            <div class="amount-label"><?= $isRu ? 'К Оплате' : 'Amount to Pay' ?></div>
        </div>

        <div class="details-list">
            <div class="details-item">
                <span class="details-label"><?= $isRu ? 'ID Транзакции' : 'Transaction ID' ?></span>
                <span class="details-val"><?= e($tx['id']) ?></span>
            </div>
            <div class="details-item">
                <span class="details-label"><?= $isRu ? 'Пользователь (SteamID)' : 'User (SteamID)' ?></span>
                <span class="details-val"><?= e($tx['user_id']) ?></span>
            </div>
            <div class="details-item">
                <span class="details-label"><?= $isRu ? 'Метод Оплаты' : 'Payment Method' ?></span>
                <span class="details-val"><?= e($method['name'] ?? 'Gateway') ?></span>
            </div>
            <div class="details-item">
                <span class="details-label"><?= $isRu ? 'Будет зачислено' : 'Will Credit' ?></span>
                <span class="details-val" style="color: #00e676;"><?= number_format($tx['final_yu'], 2) ?> Yu</span>
            </div>
        </div>

        <?php if ($canSimulatePayment): ?>
            <button class="btn-pay" id="btnPay" onclick="processPayment()">
                <i class="fas fa-shield-halved me-2"></i><?= $isRu ? 'Подтвердить тестовую оплату' : 'Confirm test payment' ?>
            </button>
        <?php else: ?>
            <div class="text-center text-white-50 mb-3"><?= $isRu ? 'Платёж должен подтвердить провайдер или администратор.' : 'The payment must be confirmed by the provider or an administrator.' ?></div>
        <?php endif; ?>

        <a href="/" class="btn-cancel"><?= $isRu ? 'Отменить платеж' : 'Cancel and return' ?></a>
    </div>

    <!-- Coins audio effect for high UX fidelity -->
    <audio id="coinSound" src="https://assets.mixkit.co/active_storage/sfx/2019/2019-84.wav" preload="auto"></audio>

    <?php if ($canSimulatePayment): ?>
    <script>
        function processPayment() {
            const btn = document.getElementById('btnPay');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i><?= $isRu ? "Обработка..." : "Processing..." ?>';

            fetch('/api/payments/complete-simulated', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    transaction_id: '<?= e($tx['id']) ?>'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Play coins sound
                    try {
                        document.getElementById('coinSound').play();
                    } catch(e) {}

                    // Show success screen
                    document.getElementById('successOverlay').classList.add('active');

                    // Redirect back after 2.5 seconds
                    setTimeout(() => {
                        window.location.href = '/?payment=success&tx=<?= e($tx['id']) ?>';
                    }, 2500);
                } else {
                    alert(data.message || 'Payment failed');
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-shield-halved me-2"></i><?= $isRu ? "Подтвердить и Оплатить" : "Confirm & Pay" ?>';
                }
            })
            .catch(err => {
                console.error(err);
                alert('Connection error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-shield-halved me-2"></i><?= $isRu ? "Подтвердить и Оплатить" : "Confirm & Pay" ?>';
            });
        }
    </script>
    <?php endif; ?>
</body>
</html>
