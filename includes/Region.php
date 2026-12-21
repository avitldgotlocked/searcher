<?php

declare(strict_types=1);

namespace Searcher;

final class Region
{
    public const DEFAULT = 'all';

    public const LIST = [
        'all' => ['No region', 'en', 'US', 'wt-wt', 'en-US'],
        'us-en' => ['United States', 'en', 'US', 'us-en', 'en-US'],
        'gb-en' => ['United Kingdom', 'en', 'GB', 'uk-en', 'en-GB'],
        'ca-en' => ['Canada (English)', 'en', 'CA', 'ca-en', 'en-CA'],
        'au-en' => ['Australia', 'en', 'AU', 'au-en', 'en-AU'],
        'in-en' => ['India', 'en', 'IN', 'in-en', 'en-IN'],
        'de-de' => ['Germany', 'de', 'DE', 'de-de', 'de-DE'],
        'at-de' => ['Austria', 'de', 'AT', 'at-de', 'de-AT'],
        'ch-de' => ['Switzerland (German)', 'de', 'CH', 'ch-de', 'de-CH'],
        'fr-fr' => ['France', 'fr', 'FR', 'fr-fr', 'fr-FR'],
        'es-es' => ['Spain', 'es', 'ES', 'es-es', 'es-ES'],
        'mx-es' => ['Mexico', 'es', 'MX', 'mx-es', 'es-MX'],
        'it-it' => ['Italy', 'it', 'IT', 'it-it', 'it-IT'],
        'nl-nl' => ['Netherlands', 'nl', 'NL', 'nl-nl', 'nl-NL'],
        'pl-pl' => ['Poland', 'pl', 'PL', 'pl-pl', 'pl-PL'],
        'pt-pt' => ['Portugal', 'pt', 'PT', 'pt-pt', 'pt-PT'],
        'br-pt' => ['Brazil', 'pt', 'BR', 'br-pt', 'pt-BR'],
        'se-sv' => ['Sweden', 'sv', 'SE', 'se-sv', 'sv-SE'],
        'no-no' => ['Norway', 'no', 'NO', 'no-no', 'nb-NO'],
        'dk-da' => ['Denmark', 'da', 'DK', 'dk-da', 'da-DK'],
        'fi-fi' => ['Finland', 'fi', 'FI', 'fi-fi', 'fi-FI'],
        'gr-el' => ['Greece', 'el', 'GR', 'gr-el', 'el-GR'],
        'ru-ru' => ['Russia', 'ru', 'RU', 'ru-ru', 'ru-RU'],
        'ua-uk' => ['Ukraine', 'uk', 'UA', 'ua-uk', 'uk-UA'],
        'tr-tr' => ['Turkey', 'tr', 'TR', 'tr-tr', 'tr-TR'],
        'jp-ja' => ['Japan', 'ja', 'JP', 'jp-jp', 'ja-JP'],
        'kr-ko' => ['South Korea', 'ko', 'KR', 'kr-kr', 'ko-KR'],
        'cn-zh' => ['China', 'zh', 'CN', 'cn-zh', 'zh-CN'],
        'tw-zh' => ['Taiwan', 'zh', 'TW', 'tw-tzh', 'zh-TW'],
    ];

    public static function normalize(string $id): string
    {
        $id = strtolower(trim($id));

        return isset(self::LIST[$id]) ? $id : self::DEFAULT;
    }

    public static function current(): string
    {
        return Settings::region();
    }

    public static function isWorldwide(?string $id = null): bool
    {
        return self::normalize($id ?? self::current()) === self::DEFAULT;
    }

    public static function label(?string $id = null): string
    {
        return self::LIST[self::normalize($id ?? self::current())][0];
    }

    public static function language(?string $id = null): string
    {
        return self::LIST[self::normalize($id ?? self::current())][1];
    }

    public static function country(?string $id = null): string
    {
        return self::LIST[self::normalize($id ?? self::current())][2];
    }

    public static function duckDuckGo(?string $id = null): string
    {
        return self::LIST[self::normalize($id ?? self::current())][3];
    }

    public static function bingMarket(?string $id = null): string
    {
        return self::LIST[self::normalize($id ?? self::current())][4];
    }

    public static function bingCookie(?string $id = null): string
    {
        $market = strtolower(self::bingMarket($id));

        return '_EDGE_S=mkt=' . $market . '; _EDGE_CD=m=' . $market . '&u=' . $market;
    }

    public static function labels(): array
    {
        $labels = [];
        foreach (self::LIST as $id => $row) {
            $labels[$id] = $row[0];
        }

        return $labels;
    }
}
