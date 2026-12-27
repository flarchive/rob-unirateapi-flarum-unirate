<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency;

use Throwable;

/** Turns "100 USD" + "EUR" into "92.50 EUR" using RateProvider. */
class Converter
{
    public function __construct(private RateProvider $rates)
    {
    }

    /**
     * Parse an amount with a currency code, e.g. "100 USD", "USD 1,250.50", "19.99usd".
     *
     * @return array{0:float,1:string}|null [amount, code] or null if it is not an amount
     */
    public static function parse(string $text): ?array
    {
        $text = trim(str_replace("\u{00A0}", ' ', $text));
        if (preg_match('/^([A-Za-z]{3})\s*([0-9][0-9.,\' ]*)$/', $text, $m)) {
            [$code, $number] = [$m[1], $m[2]];
        } elseif (preg_match('/^([0-9][0-9.,\' ]*?)\s*([A-Za-z]{3})$/', $text, $m)) {
            [$number, $code] = [$m[1], $m[2]];
        } else {
            return null;
        }
        $amount = self::number($number);

        return $amount === null ? null : [$amount, strtoupper($code)];
    }

    /** "1,234.5" / "1.234,5" / "1 234" / "1'234.50" -> float */
    public static function number(string $raw): ?float
    {
        $s = str_replace([' ', "'"], '', trim($raw));
        if ($s === '' || !preg_match('/^[0-9][0-9.,]*$/', $s)) {
            return null;
        }
        $lastDot = strrpos($s, '.');
        $lastComma = strrpos($s, ',');
        if ($lastDot !== false && $lastComma !== false) {
            // The later separator is the decimal one.
            $decimal = $lastDot > $lastComma ? '.' : ',';
            $thousands = $decimal === '.' ? ',' : '.';
            $s = str_replace($thousands, '', $s);
            $s = str_replace($decimal, '.', $s);
        } elseif ($lastComma !== false) {
            // "12,50" is a decimal comma; "1,250" or "1,250,000" are thousands.
            $s = preg_match('/^\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif ($lastDot !== false && substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    /** Converted amount as "92.50 EUR", or null when it cannot be computed (no key, API down, unknown code). */
    public function convertText(string $text, string $to): ?string
    {
        $to = strtoupper(trim($to));
        $parsed = self::parse($text);
        if ($parsed === null || !preg_match('/^[A-Z]{3}$/', $to)) {
            return null;
        }
        [$amount, $from] = $parsed;
        if ($from === $to) {
            return self::format($amount, $to);
        }
        try {
            $rates = $this->rates->rates($from);
        } catch (Throwable) {
            return null;
        }
        if (!isset($rates[$to])) {
            return null;
        }

        return self::format($amount * $rates[$to], $to);
    }

    public static function format(float $amount, string $code): string
    {
        $decimals = in_array($code, ['JPY', 'KRW', 'VND', 'CLP', 'ISK', 'HUF', 'IDR'], true) ? 0 : 2;

        return number_format($amount, $decimals, '.', ',') . ' ' . $code;
    }
}
