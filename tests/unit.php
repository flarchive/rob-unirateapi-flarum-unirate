<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use UniRate\FlarumCurrency\Converter;
use UniRate\FlarumCurrency\RateProvider;

// --- parsing -------------------------------------------------------------
check('parse 100 USD', Converter::parse('100 USD') === [100.0, 'USD']);
check('parse USD 1,250.50', Converter::parse('USD 1,250.50') === [1250.5, 'USD']);
check('parse 19.99usd', Converter::parse('19.99usd') === [19.99, 'USD']);
check('parse 1.234,56 EUR', Converter::parse('1.234,56 EUR') === [1234.56, 'EUR']);
check('parse 12,50 EUR (decimal comma)', Converter::parse('12,50 EUR') === [12.5, 'EUR']);
check('parse 1 000 000 JPY', Converter::parse('1 000 000 JPY') === [1000000.0, 'JPY']);
check("parse CHF 1'234.50", Converter::parse("CHF 1'234.50") === [1234.5, 'CHF']);
check('reject text', Converter::parse('hello world') === null);
check('reject missing code', Converter::parse('100') === null);
check('reject script', Converter::parse('<script>1 USD') === null);

// --- formatting ----------------------------------------------------------
check('format 2 decimals', Converter::format(1234.5, 'EUR') === '1,234.50 EUR');
check('format JPY 0 decimals', Converter::format(15123.6, 'JPY') === '15,124 JPY');

// --- provider + conversion with a mock transport --------------------------
$calls = [];
$transport = function (string $url) use (&$calls): array {
    $calls[] = $url;

    return [200, '{"rates":{"EUR":0.92,"GBP":"0.79","BAD":"x","JPY":151.2}}'];
};
$cache = new ArrayCache();
$provider = new RateProvider('key&1', $cache, 1800, $transport);
$converter = new Converter($provider);
check('convert 100 USD to EUR', $converter->convertText('100 USD', 'eur') === '92.00 EUR');
check('convert string rate', $converter->convertText('10 USD', 'GBP') === '7.90 GBP');
check('one API call for many conversions', count($calls) === 1);
check('url has encoded key, base, and the right host', $calls[0] === 'https://api.unirateapi.com/api/rates?api_key=key%261&from=USD');
check('cached for the ttl', ($cache->ttls['unirate-currency.rates.USD'] ?? 0) === 1800);
check('non-numeric rate dropped', !isset($cache->items['unirate-currency.rates.USD']['BAD']));
check('unknown target gives null', $converter->convertText('100 USD', 'XYZ') === null);
check('same currency needs no call', $converter->convertText('5 USD', 'USD') === '5.00 USD' && count($calls) === 1);

// a second provider reuses the shared cache (another request in the same forum)
$calls2 = 0;
$p2 = new RateProvider('key', $cache, 3600, function () use (&$calls2): array {
    $calls2++;

    return [500, ''];
});
check('second request served from cache', (new Converter($p2))->convertText('1 USD', 'JPY') === '151 JPY' && $calls2 === 0);

// --- error handling ----------------------------------------------------------
foreach ([400 => 'Invalid request parameters', 401 => 'Missing or invalid API key', 403 => 'Endpoint requires a Pro subscription', 404 => 'Currency not found or no data available', 429 => 'Rate limit exceeded', 503 => 'Service unavailable'] as $status => $msg) {
    $p = new RateProvider('key', new ArrayCache(), 3600, fn () => [$status, '{}']);
    try {
        $p->rates('USD');
        check("status $status raises", false);
    } catch (RuntimeException $e) {
        check("status $status message", $e->getMessage() === $msg && $e->getCode() === $status);
    }
    check("status $status -> convertText null", (new Converter($p))->convertText('1 USD', 'EUR') === null);
}
$noKey = new RateProvider('  ', new ArrayCache(), 3600, function (): array {
    throw new LogicException('must not be called');
});
check('no key: no call, null result', (new Converter($noKey))->convertText('1 USD', 'EUR') === null);
$badJson = new RateProvider('k', new ArrayCache(), 3600, fn () => [200, '<html>']);
check('bad JSON -> null', (new Converter($badJson))->convertText('1 USD', 'EUR') === null);
check('invalid base rejected before any call', (new Converter($noKey))->convertText('1 U$D', 'EUR') === null);
check('ttl floor of 60s', (function () {
    $c = new ArrayCache();
    (new RateProvider('k', $c, 5, fn () => [200, '{"rates":{"EUR":1}}']))->rates('usd');

    return $c->ttls['unirate-currency.rates.USD'] === 60;
})());

done();
