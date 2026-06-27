<?php
$siteName = $config['name'] ?? 'Awesome';
$supportEmail = trim((string)($config['support_email'] ?? 'support@example.com'));
$businessEmail = trim((string)($config['business_email'] ?? 'partners@example.com'));
$langCode = $currentLang ?? 'en';
$section = strtolower(trim((string)($_GET['section'] ?? 'offer')));
if (!in_array($section, ['offer', 'privacy', 'cookies', 'contacts'], true)) {
    $section = 'offer';
}

$tr = static function (array $map) use ($langCode): string {
    return (string)($map[$langCode] ?? $map['en'] ?? reset($map));
};

$sections = [
    'offer' => ['number' => '01', 'label' => $tr(['ru' => 'Оферта', 'uk' => 'Оферта', 'pl' => 'Oferta', 'en' => 'Offer'])],
    'privacy' => ['number' => '02', 'label' => $tr(['ru' => 'Конфиденциальность', 'uk' => 'Конфіденційність', 'pl' => 'Prywatnosc', 'en' => 'Privacy'])],
    'cookies' => ['number' => '03', 'label' => 'Cookies'],
    'contacts' => ['number' => '04', 'label' => $tr(['ru' => 'Контакты', 'uk' => 'Контакти', 'pl' => 'Kontakt', 'en' => 'Contacts'])],
];

$descriptions = [
    'offer' => $tr([
        'ru' => 'Условия покупки и использования цифровых услуг проекта.',
        'uk' => 'Умови купівлі та використання цифрових послуг проєкту.',
        'pl' => 'Warunki zakupu i korzystania z uslug cyfrowych projektu.',
        'en' => 'Terms for purchasing and using the project digital services.',
    ]),
    'privacy' => $tr([
        'ru' => 'Какие данные использует сайт и зачем они нужны.',
        'uk' => 'Які дані використовує сайт і навіщо вони потрібні.',
        'pl' => 'Jakie dane wykorzystuje strona i po co sa potrzebne.',
        'en' => 'What data the website uses and why it is needed.',
    ]),
    'cookies' => $tr([
        'ru' => 'Какие cookies использует сайт и как они работают.',
        'uk' => 'Які cookies використовує сайт і як вони працюють.',
        'pl' => 'Jakie cookies wykorzystuje strona i jak dzialaja.',
        'en' => 'Which cookies the website uses and how they work.',
    ]),
    'contacts' => $tr([
        'ru' => 'Каналы для поддержки и сотрудничества.',
        'uk' => 'Канали для підтримки та співпраці.',
        'pl' => 'Kanaly wsparcia i wspolpracy.',
        'en' => 'Support and partnership contact channels.',
    ]),
];

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = safeRequestAuthority('localhost');
$canonicalUrl = $scheme . '://' . $host . '/' . $currentLang . '/legal?section=' . $section;
$pageTitle = ($sections[$section]['label'] ?? 'Legal') . ' - ' . $siteName;
$pageDescription = $descriptions[$section] ?? '';
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/images/awesome/awesome_logo.png">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="robots" content="index,follow">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= e($scheme . '://' . $host) ?>/images/awesome/awesome_logo.png">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#000000">
    <link rel="manifest" href="/site.webmanifest">
    <?php foreach (($supportedLangs ?? []) as $alternateLang): ?>
        <link rel="alternate" hreflang="<?= e($alternateLang) ?>" href="<?= e($scheme . '://' . $host . '/' . $alternateLang . '/legal?section=' . rawurlencode($section)) ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= e($scheme . '://' . $host . '/' . ($config['lang'] ?? 'en') . '/legal?section=' . rawurlencode($section)) ?>">
    <link rel="stylesheet" href="/css/fontawesome/all.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/css/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/css/styles/default.css?v=awesome-dark-only-20260606c">
    <link rel="stylesheet" href="/css/styles/navbar.css?v=awesome-shell-20260617a">
    <link rel="stylesheet" href="/css/styles/footer.css?v=awesome-legal-20260617a">
    <link rel="stylesheet" href="/modules/legal/assets/css/legal.css?v=awesome-legal-20260617a">
</head>
<body class="bg-color d-flex flex-column min-vh-100" style="padding-bottom: 0;">
    <div class="flex-grow-1">
        <?php require ROOT_DIR . '/views/partials/navbar.php'; ?>

        <main class="legal-page">
            <div class="container">
                <section class="legal-hero">
                    <div class="legal-hero__eyebrow">LEGAL</div>
                    <h1><?= e($tr([
                        'ru' => 'Юридическая информация проекта',
                        'uk' => 'Юридична інформація проєкту',
                        'pl' => 'Informacje prawne projektu',
                        'en' => 'Project legal information',
                    ])) ?></h1>
                    <p><?= e($pageDescription) ?></p>
                </section>

                <div class="legal-layout">
                    <aside class="legal-sidebar">
                        <div class="legal-sidebar__title"><?= e($tr(['ru' => 'Разделы', 'uk' => 'Розділи', 'pl' => 'Sekcje', 'en' => 'Sections'])) ?></div>
                        <?php foreach ($sections as $sectionKey => $sectionMeta): ?>
                            <a href="/<?= e($currentLang) ?>/legal?section=<?= e($sectionKey) ?>" class="legal-sidebar__link <?= $section === $sectionKey ? 'is-active' : '' ?>">
                                <?= e($sectionMeta['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </aside>

                    <div class="legal-content">
                        <?php if ($section === 'offer'): ?>
                            <section class="legal-card">
                                <div class="legal-card__eyebrow"><?= e($tr(['ru' => 'Раздел 01', 'uk' => 'Розділ 01', 'pl' => 'Sekcja 01', 'en' => 'Section 01'])) ?></div>
                                <h2><?= e($tr(['ru' => 'Публичная оферта', 'uk' => 'Публічна оферта', 'pl' => 'Oferta publiczna', 'en' => 'Public offer'])) ?></h2>
                                <p><?= e($tr([
                                    'ru' => $siteName . ' предоставляет цифровые услуги проекта: виртуальный баланс, цифровые товары, доступ к функциям сайта и связанным сервисам.',
                                    'uk' => $siteName . " надає цифрові послуги проєкту: внутрішній баланс, цифрові товари, доступ до функцій сайту та пов'язаних сервісів.",
                                    'pl' => $siteName . ' udostepnia uslugi cyfrowe projektu: wewnetrzne saldo, produkty cyfrowe, dostep do funkcji strony i powiazanych serwisow.',
                                    'en' => $siteName . ' provides project digital services: virtual balance, digital goods, access to site features and related services.',
                                ])) ?></p>
                                <p><?= e($tr([
                                    'ru' => 'Оплата является добровольной. Перед покупкой пользователь сам проверяет описание товара, срок действия и способ выдачи.',
                                    'uk' => 'Оплата є добровільною. Перед купівлею користувач сам перевіряє опис товару, термін дії та спосіб видачі.',
                                    'pl' => 'Platnosc jest dobrowolna. Przed zakupem uzytkownik sam sprawdza opis produktu, czas dzialania i sposob wydania.',
                                    'en' => 'Payment is voluntary. Before purchase, the user reviews the product description, duration and delivery method.',
                                ])) ?></p>
                                <p><?= e($tr([
                                    'ru' => 'Возврат возможен только при подтвержденной технической ошибке, двойном списании или если оплаченная услуга не была зачислена.',
                                    'uk' => 'Повернення можливе лише при підтвердженій технічній помилці, подвійному списанні або якщо оплачена послуга не була зарахована.',
                                    'pl' => 'Zwrot jest mozliwy tylko przy potwierdzonym bledzie technicznym, podwojnej platnosci lub gdy oplacona usluga nie zostala dostarczona.',
                                    'en' => 'Refunds are possible only in case of a confirmed technical error, duplicate charge, or when the paid service was not delivered.',
                                ])) ?></p>
                            </section>
                        <?php elseif ($section === 'privacy'): ?>
                            <section class="legal-card">
                                <div class="legal-card__eyebrow"><?= e($tr(['ru' => 'Раздел 02', 'uk' => 'Розділ 02', 'pl' => 'Sekcja 02', 'en' => 'Section 02'])) ?></div>
                                <h2><?= e($tr(['ru' => 'Политика конфиденциальности', 'uk' => 'Політика конфіденційності', 'pl' => 'Polityka prywatnosci', 'en' => 'Privacy policy'])) ?></h2>
                                <p><?= e($tr([
                                    'ru' => 'Сайт хранит только те данные, которые нужны для входа, безопасности, покупок и работы модулей проекта.',
                                    'uk' => 'Сайт зберігає лише ті дані, які потрібні для входу, безпеки, покупок і роботи модулів проєкту.',
                                    'pl' => 'Strona przechowuje tylko dane potrzebne do logowania, bezpieczenstwa, zakupow i dzialania modulow projektu.',
                                    'en' => 'The website stores only the data required for sign-in, security, purchases and module operation.',
                                ])) ?></p>
                                <ul class="legal-list">
                                    <li><?= e($tr(['ru' => 'Данные Steam-профиля: SteamID, ник, аватар и ссылка на профиль.', 'uk' => 'Дані Steam-профілю: SteamID, нік, аватар і посилання на профіль.', 'pl' => 'Dane profilu Steam: SteamID, nick, avatar i link do profilu.', 'en' => 'Steam profile data: SteamID, nickname, avatar and profile link.'])) ?></li>
                                    <li><?= e($tr(['ru' => 'Технические данные: IP-адрес, user-agent, cookie-идентификатор и время действий на сайте.', 'uk' => 'Технічні дані: IP-адреса, user-agent, cookie-ідентифікатор і час дій на сайті.', 'pl' => 'Dane techniczne: adres IP, user-agent, identyfikator cookie i czas dzialan na stronie.', 'en' => 'Technical data: IP address, user-agent, cookie identifier and timestamps of actions on the site.'])) ?></li>
                                    <li><?= e($tr(['ru' => 'Платежные данные: сумма, валюта, способ оплаты, статусы транзакций и внешние идентификаторы платежа.', 'uk' => 'Платіжні дані: сума, валюта, спосіб оплати, статуси транзакцій і зовнішні ідентифікатори платежу.', 'pl' => 'Dane platnosci: kwota, waluta, metoda platnosci, statusy transakcji i zewnetrzne identyfikatory platnosci.', 'en' => 'Payment data: amount, currency, payment method, transaction statuses and external payment identifiers.'])) ?></li>
                                    <li><?= e($tr(['ru' => 'Сервисные данные: уведомления, история пополнений и служебные записи для защиты от злоупотреблений.', 'uk' => 'Службові дані: сповіщення, історія поповнень і службові записи для захисту від зловживань.', 'pl' => 'Dane serwisowe: powiadomienia, historia doladowan i wpisy techniczne do ochrony przed naduzyciami.', 'en' => 'Service data: notifications, deposit history and technical records used to protect against abuse.'])) ?></li>
                                </ul>
                            </section>
                        <?php elseif ($section === 'cookies'): ?>
                            <section class="legal-card">
                                <div class="legal-card__eyebrow"><?= e($tr(['ru' => 'Раздел 03', 'uk' => 'Розділ 03', 'pl' => 'Sekcja 03', 'en' => 'Section 03'])) ?></div>
                                <h2>Cookies</h2>
                                <p><?= e($tr([
                                    'ru' => 'Сайт использует обязательные и пользовательские cookies. Обязательные cookies нужны для авторизации, защиты и сохранения сессии.',
                                    'uk' => "Сайт використовує обов'язкові та користувацькі cookies. Обов'язкові cookies потрібні для авторизації, захисту і збереження сесії.",
                                    'pl' => 'Strona uzywa niezbednych i dodatkowych cookies. Niezbedne cookies sa potrzebne do logowania, ochrony i utrzymania sesji.',
                                    'en' => 'The website uses required and user-managed cookies. Required cookies are needed for authorization, security and session storage.',
                                ])) ?></p>
                                <ul class="legal-list">
                                    <li><strong>PHP session cookie</strong> <?= e($tr(['ru' => 'хранит активную сессию пользователя после входа.', 'uk' => 'зберігає активну сесію користувача після входу.', 'pl' => 'przechowuje aktywna sesje uzytkownika po zalogowaniu.', 'en' => 'stores the active user session after sign-in.'])) ?></li>
                                    <li><strong>awesome_vid</strong> <?= e($tr(['ru' => 'используется для статистики, анти-абуза и связи действий внутри сайта.', 'uk' => "використовується для статистики, анти-абюзу та зв'язку дій усередині сайту.", 'pl' => 'sluzy do statystyk, ochrony przed naduzyciami i laczenia dzialan w serwisie.', 'en' => 'is used for analytics, anti-abuse checks and linking actions inside the website.'])) ?></li>
                                    <li><strong>awesome_cookie_consent</strong> <?= e($tr(['ru' => 'сохраняет выбор пользователя по баннеру cookies.', 'uk' => 'зберігає вибір користувача щодо банера cookies.', 'pl' => 'zapisuje wybor uzytkownika dotyczacy cookies.', 'en' => 'stores the user choice from the cookie banner.'])) ?></li>
                                </ul>
                            </section>
                        <?php else: ?>
                            <section class="legal-card">
                                <div class="legal-card__eyebrow"><?= e($tr(['ru' => 'Раздел 04', 'uk' => 'Розділ 04', 'pl' => 'Sekcja 04', 'en' => 'Section 04'])) ?></div>
                                <h2><?= e($tr(['ru' => 'Контакты', 'uk' => 'Контакти', 'pl' => 'Kontakt', 'en' => 'Contacts'])) ?></h2>
                                <p><?= e($tr([
                                    'ru' => 'Здесь собраны каналы для поддержки и сотрудничества.',
                                    'uk' => 'Тут зібрані канали для підтримки та співпраці.',
                                    'pl' => 'Tutaj znajduja sie kanaly wsparcia i wspolpracy.',
                                    'en' => 'This section contains support and partnership contact channels.',
                                ])) ?></p>
                                <div class="legal-contact-grid">
                                    <div class="legal-contact-box">
                                        <strong><?= e($tr(['ru' => 'Поддержка', 'uk' => 'Підтримка', 'pl' => 'Wsparcie', 'en' => 'Support'])) ?></strong>
                                        <a href="mailto:<?= e($supportEmail) ?>"><?= e($supportEmail) ?></a>
                                    </div>
                                    <div class="legal-contact-box">
                                        <strong><?= e($tr(['ru' => 'Сотрудничество', 'uk' => 'Співпраця', 'pl' => 'Wspolpraca', 'en' => 'Partnerships'])) ?></strong>
                                        <a href="mailto:<?= e($businessEmail) ?>"><?= e($businessEmail) ?></a>
                                    </div>
                                </div>
                            </section>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <?php require ROOT_DIR . '/views/partials/footer.php'; ?>
    <script src="/js/bootstrap/bootstrap.bundle.min.js"></script>
</body>
</html>
