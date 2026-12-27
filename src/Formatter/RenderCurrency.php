<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency\Formatter;

use s9e\TextFormatter\Renderer;
use s9e\TextFormatter\Utils;
use UniRate\FlarumCurrency\Converter;

/** Adds the converted amount to each [currency] tag before the post is rendered. */
class RenderCurrency
{
    public function __construct(private Converter $converter)
    {
    }

    public function __invoke(Renderer $renderer, mixed $context, string $xml): string
    {
        if (!str_contains($xml, '<' . ConfigureCurrency::TAG)) {
            return $xml;
        }

        return Utils::replaceAttributes($xml, ConfigureCurrency::TAG, function (array $attributes): array {
            unset($attributes['converted']);
            $converted = $this->converter->convertText((string) ($attributes['amount'] ?? ''), (string) ($attributes['currency'] ?? ''));
            if ($converted !== null) {
                $attributes['converted'] = $converted;
            }

            return $attributes;
        });
    }
}
