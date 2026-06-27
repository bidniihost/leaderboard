<?php
/**
 * Install wizard - Step 2: Project settings
 * PHP 7.4+
 *
 * Author: untake
 * GitHub: https://github.com/untakebtw/awesome-cs2-cms
 * Discord: @yvw5
 */

$stepTextMap = [
    'en' => [
        'kicker' => 'Brand and search preview',
        'desc' => 'Set the project name and the text users will see in the browser tab and search results.',
        'pageTitle' => 'Page title (browser tab)',
        'pageTitlePlaceholder' => 'Awesome Local',
        'pageTitleHint' => 'This title appears in the browser tab and bookmarks.',
        'metaDescription' => 'Meta description for search',
        'metaDescriptionPlaceholder' => 'CS2 website with skins, shop, leaderboard and punishment pages.',
        'metaDescriptionHint' => 'Shown by search engines under the page title.',
        'navbarName' => 'Navbar brand name',
        'navbarNamePlaceholder' => 'Awesome Local',
        'navbarNameHint' => 'Displayed in the top navigation across the whole website.',
    ],
    'ru' => [
        'kicker' => 'Бренд и поиск',
        'desc' => 'Задайте название проекта и тексты, которые будут видны во вкладке браузера и в поисковой выдаче.',
        'pageTitle' => 'Название страницы (title)',
        'pageTitlePlaceholder' => 'Awesome Local',
        'pageTitleHint' => 'Этот заголовок виден во вкладке браузера и закладках.',
        'metaDescription' => 'Описание для поисковиков',
        'metaDescriptionPlaceholder' => 'CS2 сайт со скинами, магазином, лидербордом и наказаниями.',
        'metaDescriptionHint' => 'Показывается в поисковой выдаче под заголовком страницы.',
        'navbarName' => 'Название в навбаре',
        'navbarNamePlaceholder' => 'Awesome Local',
        'navbarNameHint' => 'Отображается в верхней навигации по всему сайту.',
    ],
    'uk' => [
        'kicker' => 'Бренд і пошуковий вигляд',
        'desc' => 'Задайте назву проєкту та тексти, які буде видно у вкладці браузера й результатах пошуку.',
        'pageTitle' => 'Назва сторінки (title)',
        'pageTitlePlaceholder' => 'Awesome Local',
        'pageTitleHint' => 'Цей заголовок видно у вкладці браузера та закладках.',
        'metaDescription' => 'Опис для пошуку',
        'metaDescriptionPlaceholder' => 'CS2 сайт зі скінами, магазином, лідербордом і покараннями.',
        'metaDescriptionHint' => 'Показується у видачі пошукових систем під заголовком сторінки.',
        'navbarName' => 'Назва в навбарі',
        'navbarNamePlaceholder' => 'Awesome Local',
        'navbarNameHint' => 'Відображається у верхній навігації по всьому сайту.',
    ],
    'pl' => [
        'kicker' => 'Marka i podglad w wyszukiwarce',
        'desc' => 'Ustaw nazwe projektu oraz teksty widoczne w karcie przegladarki i wynikach wyszukiwania.',
        'pageTitle' => 'Tytul strony (title)',
        'pageTitlePlaceholder' => 'Awesome Local',
        'pageTitleHint' => 'Ten tytul jest widoczny na karcie przegladarki i w zakladkach.',
        'metaDescription' => 'Opis do wyszukiwarki',
        'metaDescriptionPlaceholder' => 'Strona CS2 ze skinami, sklepem, leaderboardem i karami.',
        'metaDescriptionHint' => 'Pokazywany w wynikach wyszukiwania pod tytulem strony.',
        'navbarName' => 'Nazwa w navbarze',
        'navbarNamePlaceholder' => 'Awesome Local',
        'navbarNameHint' => 'Wyswietlana w gornej nawigacji na calej stronie.',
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
    <div class="install-container">
        <?php $currentStep = 2; include __DIR__ . '/step_indicator.php'; ?>

        <div class="install-language-kicker"><?= e($stepText['kicker']) ?></div>
        <h2 class="install-title"><?= e($il['projectSettings']) ?></h2>
        <p class="install-desc"><?= e($stepText['desc']) ?></p>

        <form id="installForm">
            <div class="install-form-stack">
                <div class="install-field-card">
                    <label class="form-label"><i class="fas fa-heading me-2"></i><?= e($stepText['pageTitle']) ?></label>
                    <input type="text" class="form-control" id="pageTitle" placeholder="<?= e($stepText['pageTitlePlaceholder']) ?>" required>
                    <small class="text-muted"><?= e($stepText['pageTitleHint']) ?></small>
                </div>

                <div class="install-field-card">
                    <label class="form-label"><i class="fas fa-search me-2"></i><?= e($stepText['metaDescription']) ?></label>
                    <textarea class="form-control" id="metaDescription" rows="3" placeholder="<?= e($stepText['metaDescriptionPlaceholder']) ?>"></textarea>
                    <small class="text-muted"><?= e($stepText['metaDescriptionHint']) ?></small>
                </div>

                <div class="install-field-card">
                    <label class="form-label"><i class="fas fa-bars me-2"></i><?= e($stepText['navbarName']) ?></label>
                    <input type="text" class="form-control" id="navbarName" placeholder="<?= e($stepText['navbarNamePlaceholder']) ?>" required>
                    <small class="text-muted"><?= e($stepText['navbarNameHint']) ?></small>
                </div>
            </div>

            <div class="install-actions d-flex justify-content-between mt-4">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='/<?= e($currentLang) ?>/install'">
                    <i class="fas fa-arrow-left me-2"></i> <?= e($il['back']) ?>
                </button>
                <button type="button" class="btn btn-primary" onclick="submitForm()">
                    <?= e($il['next']) ?> <i class="fas fa-arrow-right ms-2"></i>
                </button>
            </div>
        </form>
    </div>

    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        const savedData = JSON.parse(localStorage.getItem('install_data') || '{}');

        if (savedData.pageTitle) document.getElementById('pageTitle').value = savedData.pageTitle;
        if (savedData.metaDescription) document.getElementById('metaDescription').value = savedData.metaDescription;
        if (savedData.navbarName) document.getElementById('navbarName').value = savedData.navbarName;

        function submitForm() {
            const pageTitle = document.getElementById('pageTitle').value.trim();
            const metaDescription = document.getElementById('metaDescription').value.trim();
            const navbarName = document.getElementById('navbarName').value.trim();

            if (!pageTitle || !navbarName) {
                alert('<?= e($il['fieldsRequired']) ?>');
                return;
            }

            const data = Object.assign({}, savedData, {
                pageTitle: pageTitle,
                metaDescription: metaDescription,
                navbarName: navbarName,
                projectName: navbarName
            });

            localStorage.setItem('install_data', JSON.stringify(data));
            window.location.href = '/<?= e($currentLang) ?>/install/step3';
        }
    </script>
</body>
</html>
