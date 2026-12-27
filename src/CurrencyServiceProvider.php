<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Cache\Repository;

class CurrencyServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(RateProvider::class, function ($container) {
            /** @var SettingsRepositoryInterface $settings */
            $settings = $container->make(SettingsRepositoryInterface::class);
            $minutes = (int) $settings->get('unirate-currency.cache_minutes', 60);

            return new RateProvider(
                (string) $settings->get('unirate-currency.api_key', ''),
                new FlarumCache($container->make(Repository::class)),
                max(1, $minutes) * 60
            );
        });
    }
}
