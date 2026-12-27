<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency;

use RuntimeException;

/**
 * Fetches all rates for one base currency from UniRate API
 * (https://unirateapi.com) and keeps them in the cache, so a forum makes at
 * most one API call per base currency per cache period.
 */
class RateProvider
{
    public const BASE_URL = 'https://api.unirateapi.com';
    public const VERSION = '0.1.0';

    /** @var callable(string): array{0:int,1:string} */
    private $transport;

    /** @var array<string,array<string,float>> */
    private array $memo = [];

    /**
     * @param callable(string): array{0:int,1:string}|null $transport fn(url) => [status, body]; for tests
     */
    public function __construct(
        private string $apiKey,
        private RateCache $cache,
        private int $ttlSeconds = 3600,
        ?callable $transport = null,
        private string $baseUrl = self::BASE_URL
    ) {
        $this->apiKey = trim($apiKey);
        $this->ttlSeconds = max(60, $ttlSeconds);
        $this->transport = $transport ?? [$this, 'curlGet'];
    }

    public function hasKey(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Rates for $base, e.g. ['EUR' => 0.92, ...].
     *
     * @return array<string,float>
     *
     * @throws RuntimeException when the API cannot be reached or answers with an error
     */
    public function rates(string $base): array
    {
        $base = strtoupper(trim($base));
        if (!preg_match('/^[A-Z]{3,5}$/', $base)) {
            throw new RuntimeException('Invalid currency code');
        }
        if (isset($this->memo[$base])) {
            return $this->memo[$base];
        }
        $key = 'unirate-currency.rates.' . $base;
        $cached = $this->cache->get($key);
        if ($cached !== null && $cached !== []) {
            return $this->memo[$base] = $cached;
        }
        if (!$this->hasKey()) {
            throw new RuntimeException('No UniRate API key configured');
        }

        $url = rtrim($this->baseUrl, '/') . '/api/rates?' . http_build_query(['api_key' => $this->apiKey, 'from' => $base]);
        [$status, $body] = ($this->transport)($url);
        if ($status !== 200) {
            throw new RuntimeException(self::statusMessage($status), $status);
        }
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['rates']) || !is_array($data['rates'])) {
            throw new RuntimeException('UniRate returned an unexpected response');
        }
        $rates = [];
        foreach ($data['rates'] as $code => $rate) {
            if (is_numeric($rate) && (float) $rate > 0) {
                $rates[strtoupper((string) $code)] = (float) $rate;
            }
        }
        if ($rates === []) {
            throw new RuntimeException('UniRate returned no rates for ' . $base);
        }
        $this->cache->put($key, $rates, $this->ttlSeconds);

        return $this->memo[$base] = $rates;
    }

    public static function statusMessage(int $status): string
    {
        return match ($status) {
            400 => 'Invalid request parameters',
            401 => 'Missing or invalid API key',
            403 => 'Endpoint requires a Pro subscription',
            404 => 'Currency not found or no data available',
            429 => 'Rate limit exceeded',
            503 => 'Service unavailable',
            default => 'UniRate API error (HTTP ' . $status . ')',
        };
    }

    /** @return array{0:int,1:string} */
    private function curlGet(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: unirate-flarum/' . self::VERSION,
            ],
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new RuntimeException('Could not reach UniRate API: ' . $error);
        }

        return [$status, (string) $body];
    }
}
