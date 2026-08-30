# Searcher

Searcher is a free and privacy respecting self-hostable meta-search engine written in PHP.

![Searcher Preview](github/searcher-preview.png)


## Features

- General, Images, News, and Forums search
- Wikipedia, weather, time, IP, and calculator queries
- Autocomplete
- Send requests through proxies to bypass restrictions
- Host configurable default settings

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
