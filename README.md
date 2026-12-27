# UniRate Currency Converter for Flarum

Write a price in a post and every reader also sees it in another currency, at today's rate:

```
The ticket costs [currency=EUR]100 USD[/currency].
```

renders as

> The ticket costs 100 USD (≈ 93.46 EUR).

Rates come from [UniRate API](https://unirateapi.com) (free API key, 170+ currencies) and are cached, so the forum makes at most one API call per source currency per cache period (60 minutes by default). The conversion is added when a post is rendered, not when it is saved, so old posts always show the current rate.

## Install

```bash
composer require unirate/flarum-currency
```

Enable **UniRate Currency Converter** in the admin panel and paste your free API key from [unirateapi.com](https://unirateapi.com) into its settings.

Requires Flarum 2.x and PHP 8.3+ with `ext-curl`. No other packages are added to your forum.

## Usage

`[currency=<target code>]<amount> <source code>[/currency]`

| You write | Readers see |
|---|---|
| `[currency=EUR]100 USD[/currency]` | 100 USD (≈ 93.46 EUR) |
| `[currency=gbp]USD 1,250.50[/currency]` | USD 1,250.50 (≈ 934.71 GBP) |
| `[currency=JPY]12,50 EUR[/currency]` | 12,50 EUR (≈ 2,165 JPY) |

Converted figures above are examples; the real ones follow the current rate.

The amount can use `,` or `.` as decimal separator, and spaces, commas, dots or `'` as thousands separators. The code can come before or after the number.

If there is no API key, the API cannot be reached, or a code is unknown, the post shows the amount exactly as written, with no conversion and no error.

Style it with the `.UniRateCurrency` class in **Appearance → Custom CSS**.

## Settings

| Setting | Default | |
|---|---|---|
| UniRate API key | empty | free at [unirateapi.com](https://unirateapi.com) |
| Cache rates for (minutes) | 60 | one API call per source currency per period |

## Development

The tests need no Flarum install:

```bash
php tests/unit.php                           # parsing, caching, error mapping (mock HTTP)
php tests/integration.php /path/to/s9e/vendor/autoload.php   # the BBCode through s9e TextFormatter, the formatter Flarum uses
```

Set `UNIRATE_API_KEY` to add one live conversion to the integration run.

## Links

- UniRate API: https://unirateapi.com
- Other UniRate integrations and client libraries: https://github.com/UniRate-API

## License

MIT
