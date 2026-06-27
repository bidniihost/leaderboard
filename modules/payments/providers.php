<?php
/**
 * Payment provider catalog and UI metadata.
 */

function getPaymentProviderCatalog(): array
{
    return [
        'aifo' => [
            'key' => 'aifo',
            'title' => 'AIFO.PRO',
            'badge_ru' => 'Приоритет',
            'badge_en' => 'Priority',
            'hint_ru' => 'Украинские карты, криптовалюта, STRIPE',
            'hint_en' => 'Ukrainian cards, Crypto, STRIPE',
            'image' => '/modules/payments/img/aifo.png',
        ],
        'anypay' => [
            'key' => 'anypay',
            'title' => 'AnyPay.io',
            'badge_ru' => '',
            'badge_en' => '',
            'hint_ru' => 'Карты, SBP, СНГ, криптовалюта',
            'hint_en' => 'Cards, SBP, CIS, Crypto',
            'image' => '/modules/payments/img/anypay.svg',
        ],
        'default' => [
            'key' => 'default',
            'title' => 'Payment',
            'badge_ru' => 'Способ оплаты',
            'badge_en' => 'Payment method',
            'hint_ru' => 'Стандартный способ оплаты',
            'hint_en' => 'Standard payment method',
            'image' => '',
        ],
    ];
}

function resolvePaymentProviderMeta(array $method, string $lang = 'en'): array
{
    $catalog = getPaymentProviderCatalog();
    $provider = strtolower(trim((string)($method['provider'] ?? '')));
    $name = strtolower(trim((string)($method['name'] ?? '')));

    if ($provider === '' || !isset($catalog[$provider])) {
        if (str_contains($name, 'aifo')) {
            $provider = 'aifo';
        } elseif (str_contains($name, 'anypay')) {
            $provider = 'anypay';
        } else {
            $provider = 'default';
        }
    }

    $item = $catalog[$provider] ?? $catalog['default'];
    $isRu = strtolower($lang) === 'ru';

    return [
        'key' => $item['key'],
        'title' => $method['name'] ?? $item['title'],
        'badge' => $isRu ? $item['badge_ru'] : $item['badge_en'],
        'hint' => $isRu ? $item['hint_ru'] : $item['hint_en'],
        'image' => $item['image'],
    ];
}
