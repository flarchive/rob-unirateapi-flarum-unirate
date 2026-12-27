<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency;

use Illuminate\Contracts\Cache\Repository;

/** RateCache on top of Flarum's cache store. */
class FlarumCache implements RateCache
{
    public function __construct(private Repository $cache)
    {
    }

    public function get(string $key): ?array
    {
        $value = $this->cache->get($key);

        return is_array($value) ? $value : null;
    }

    public function put(string $key, array $rates, int $seconds): void
    {
        $this->cache->put($key, $rates, $seconds);
    }
}
