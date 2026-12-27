<?php

declare(strict_types=1);

namespace UniRate\FlarumCurrency\Formatter;

use s9e\TextFormatter\Configurator;

/**
 * Adds [currency=EUR]100 USD[/currency]. The content is kept as written; the
 * conversion is added at render time (see RenderCurrency), so old posts always
 * show the current rate.
 */
class ConfigureCurrency
{
    public const TAG = 'CURRENCY';

    public function __invoke(Configurator $config): void
    {
        if ($config->BBCodes->exists('CURRENCY')) {
            return;
        }
        $config->BBCodes->addCustom(
            '[CURRENCY={ALNUM} amount={TEXT2;useContent}]{TEXT}[/CURRENCY]',
            '<span class="UniRateCurrency">{TEXT}<xsl:if test="@converted"> (≈&#160;<xsl:value-of select="@converted"/>)</xsl:if></span>'
        );
    }
}
