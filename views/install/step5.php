<?php
/**
 * Install wizard - Step 5: Installation complete
 * PHP 7.4+
 *
 * Author: untake
 * GitHub: https://github.com/untakebtw/awesome-cs2-cms
 * Discord: @yvw5
 */

$stepTextMap = [
    'en' => [
        'kicker' => 'Installation completed',
        'title' => 'Awesome is ready',
        'lead' => 'Installation complete. Your website is ready to use.',
        'desc' => 'You can now open the site, log into the admin panel and continue with modules, design and payment setup.',
        'github' => 'Developer GitHub',
        'discord' => 'Discord contact',
        'repo' => 'Project repository',
        'openSite' => 'Open website',
    ],
    'ru' => [
        'kicker' => 'Установка завершена',
        'title' => 'Awesome готов',
        'lead' => 'Установка завершена. Сайт уже готов к работе.',
        'desc' => 'Теперь можно открыть сайт, зайти в админку и продолжить настройку модулей, дизайна и платежей.',
        'github' => 'GitHub разработчика',
        'discord' => 'Контакт Discord',
        'repo' => 'Репозиторий проекта',
        'openSite' => 'Открыть сайт',
    ],
    'uk' => [
        'kicker' => 'Встановлення завершено',
        'title' => 'Awesome готовий',
        'lead' => 'Встановлення завершено. Сайт уже готовий до роботи.',
        'desc' => 'Тепер можна відкрити сайт, зайти в адмінку та продовжити налаштування модулів, дизайну й платежів.',
        'github' => 'GitHub розробника',
        'discord' => 'Discord контакт',
        'repo' => 'Репозиторій проєкту',
        'openSite' => 'Відкрити сайт',
    ],
    'pl' => [
        'kicker' => 'Instalacja zakonczona',
        'title' => 'Awesome jest gotowy',
        'lead' => 'Instalacja zakonczona. Twoja strona jest gotowa do pracy.',
        'desc' => 'Mozesz teraz otworzyc strone, wejsc do panelu admina i dalej konfigurowac moduly, design oraz platnosci.',
        'github' => 'GitHub autora',
        'discord' => 'Kontakt Discord',
        'repo' => 'Repozytorium projektu',
        'openSite' => 'Otworz strone',
    ],
];

$stepText = $stepTextMap[$currentLang] ?? $stepTextMap['en'];
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($il['title']) ?></title>
    <link rel="stylesheet" href="/css/styles/default.css">
    <link rel="stylesheet" href="/css/styles/install.css">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
</head>
<body class="install-body">
    <div class="install-container text-center">
        <?php $currentStep = 5; include __DIR__ . '/step_indicator.php'; ?>

        <div class="mb-4">
            <i class="fas fa-check-circle text-success install-finish-icon"></i>
        </div>

        <div class="install-language-kicker"><?= e($stepText['kicker']) ?></div>
        <h1 class="install-title install-finish-title"><?= e($stepText['title']) ?></h1>
        <p class="text-light fs-5 mb-3"><?= e($stepText['lead']) ?></p>
        <p class="install-desc mb-4"><?= e($stepText['desc']) ?></p>

        <div class="install-contact-grid mb-4">
            <a href="https://github.com/untakebtw" target="_blank" class="btn btn-outline-light btn-lg">
                <i class="fab fa-github me-2"></i> <?= e($stepText['github']) ?>
            </a>
            <a href="https://discord.com/users/1218298609850646580" target="_blank" rel="noopener" class="btn btn-outline-primary btn-lg" style="border-color: #5865F2; color: #5865F2;">
                <i class="fab fa-discord me-2"></i> <?= e($stepText['discord']) ?>
            </a>
            <a href="https://github.com/untakebtw/awesome-cs2-cms" target="_blank" class="btn btn-outline-warning btn-lg">
                <i class="fas fa-code-branch me-2"></i> <?= e($stepText['repo']) ?>
            </a>
        </div>

        <hr class="border-secondary my-4">

        <a href="/<?= e($currentLang) ?>/" class="btn btn-success btn-lg">
            <i class="fas fa-arrow-right me-2"></i> <?= e($stepText['openSite']) ?>
        </a>
    </div>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
