# Searcher

Searcher is a free and privacy respecting self-hostable meta-search engine written in PHP.

![Searcher Preview](github/searcher-preview.png)


## Features

- General, Images, News, and Forums search
- Optional combined search: pick several web engines and get one ranked result list
- Time filters (past day, week, month, year) and region/language settings
- Image proxy, so image hosts never see your IP
- Quick answers: Wikipedia, weather, time, IP, calculator, unit and currency conversion, translation, dictionary, colors, passwords and UUIDs
- `!bang` shortcuts to other sites and tabs
- Autocomplete, including browser search-bar suggestions
- Settings stored in your browser, with a link to move them to another device
- Send requests through proxies to bypass restrictions
- Host configurable defaults, encrypted caching, rate limits, and a health check

## Instances

| URL |
| --- |
| [search.avitld.xyz](https://search.avitld.xyz) |

## Quick start

PHP 8.1+ with curl and dom:

```bash
composer install --no-dev
php -S localhost:8080 -t public
```

Open http://localhost:8080

See [SELFHOST.md](SELFHOST.md) for a full guide on self-hosting with Docker.

## Legacy

This project is a spiritual successor to my old project from years ago called [SearchTLD](https://github.com/avitld/searchtld)
