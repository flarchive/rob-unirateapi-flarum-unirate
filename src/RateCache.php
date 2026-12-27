<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency;

/** Minimal cache contract, so the rate logic can be tested without Flarum. */
interface RateCache
{
    /** @return array<string,float>|null */
    public function get(string $key): ?array;

    /** @param array<string,float> $rates */
    public function put(string $key, array $rates, int $seconds): void;
}
