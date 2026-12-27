<?php

declare(strict_types=1);

use Flarum\Extend;
use UniRate\FlarumCurrency\CurrencyServiceProvider;
use UniRate\FlarumCurrency\Formatter\ConfigureCurrency;
use UniRate\FlarumCurrency\Formatter\RenderCurrency;

return [
    (new Extend\Frontend('admin'))
        ->js(__DIR__ . '/js/dist/admin.js'),

    new Extend\Locales(__DIR__ . '/locale'),

    (new Extend\Settings())
        ->default('unirate-currency.api_key', '')
        ->default('unirate-currency.cache_minutes', 60),

    (new Extend\ServiceProvider())
        ->register(CurrencyServiceProvider::class),

    (new Extend\Formatter())
        ->configure(ConfigureCurrency::class)
        ->render(RenderCurrency::class),
];
