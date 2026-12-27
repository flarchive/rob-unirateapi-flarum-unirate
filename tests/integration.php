<?php

declare(strict_types=1);

// Runs the BBCode through the real s9e TextFormatter (the library Flarum uses).
// Needs `composer require s9e/text-formatter` in a scratch dir; pass its autoload path as argv[1].
require $argv[1];
require __DIR__ . '/bootstrap.php';

use s9e\TextFormatter\Configurator;
use UniRate\FlarumCurrency\Converter;
use UniRate\FlarumCurrency\Formatter\ConfigureCurrency;
use UniRate\FlarumCurrency\Formatter\RenderCurrency;
use UniRate\FlarumCurrency\RateProvider;

$configurator = new Configurator();
$configurator->rendering->engine = 'PHP'; // what Flarum uses
(new ConfigureCurrency())($configurator);
(new ConfigureCurrency())($configurator); // idempotent
extract($configurator->finalize());

$xml = $parser->parse('Price: [currency=EUR]100 USD[/currency] and [currency=gbp]USD 20[/currency] and [currency=EUR]soon[/currency] <b>x</b>');
check('stored XML keeps the tag', substr_count($xml, '<CURRENCY') === 3);

$rates = new RateProvider('k', new ArrayCache(), 3600, fn () => [200, '{"rates":{"EUR":0.92,"GBP":0.79}}']);
$render = new RenderCurrency(new Converter($rates));
$html = str_replace("\u{00A0}", " ", $renderer->render($render($renderer, null, $xml)));
check('converted EUR shown', str_contains($html, '<span class="UniRateCurrency">100 USD (≈ 92.00 EUR)</span>'));
check('converted GBP shown', str_contains($html, '<span class="UniRateCurrency">USD 20 (≈ 15.80 GBP)</span>'));
check('non-amount left alone', str_contains($html, '<span class="UniRateCurrency">soon</span>'));
check('html escaped', str_contains($html, '&lt;b&gt;x&lt;/b&gt;'));

// API down: posts still render, just without the conversion
$down = new RenderCurrency(new Converter(new RateProvider('k', new ArrayCache(), 3600, fn () => [503, ''])));
$html2 = str_replace("\u{00A0}", " ", $renderer->render($down($renderer, null, $xml)));
check('API down: amount as written', str_contains($html2, '<span class="UniRateCurrency">100 USD</span>') && !str_contains($html2, '≈'));

// a stale "converted" attribute in stored XML is never trusted
$forged = str_replace('<CURRENCY ', '<CURRENCY converted="1 BTC" ', $xml);
$html3 = str_replace("\u{00A0}", " ", $renderer->render($down($renderer, null, $forged)));
check('stored converted attribute ignored', !str_contains($html3, 'BTC'));

// XSS: user content in the attribute is escaped by the template
$xml4 = $parser->parse('[currency=EUR]<img src=x onerror=alert(1)> 1 USD[/currency]');
$html4 = str_replace("\u{00A0}", " ", $renderer->render($render($renderer, null, $xml4)));
check('no raw html from content', !str_contains($html4, '<img'));

if (getenv('UNIRATE_API_KEY')) {
    $live = new RenderCurrency(new Converter(new RateProvider(getenv('UNIRATE_API_KEY'), new ArrayCache())));
    $html5 = str_replace("\u{00A0}", ' ', $renderer->render($live($renderer, null, $parser->parse('[currency=EUR]100 USD[/currency]'))));
    check('live conversion', (bool) preg_match('/100 USD \(≈ [0-9.,]+ EUR\)/u', $html5));
    echo "live: ", strip_tags($html5), "\n";
}

done();
