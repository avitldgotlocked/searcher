# Self-host with Docker

Docker is the intended way to run Searcher on a server. It listens on port **8080**.

## 1. Copy the project onto the host

```bash
git clone https://github.com/avitldgotlocked/searcher 
cd searcher
```

## 2. Set your public URL

```bash
cp .env.example .env
```

Edit `.env` and set `SEARCHER_HOST` to the origin people will type in the browser, with no trailing slash:

```
SEARCHER_HOST=https://search.example.com
```

`search.example.com` also works; https is assumed if you omit the scheme. This value is written into `opensearch.xml` when the container starts so browsers can add the site as a search engine.

## 3. Optional engine defaults

These apply to first-time visitors. Saving Settings writes cookies that override them. Omit a variable (or leave it blank) to keep the built-in default: Google CSE for general, Bing for news, images follow the general engine when that engine has an image index, and forums use every forum source.

```
SEARCHER_DEFAULT_PRIMARY=duckduckgo
SEARCHER_DEFAULT_IMAGE_ENGINE=bing
SEARCHER_DEFAULT_NEWS_ENGINE=google_news
SEARCHER_DEFAULT_FORUM_ENGINES=reddit,hackernews
SEARCHER_DEFAULT_FALLBACK=duckduckgo
```

Allowed ids: general `yahoo`, `wiby`, `google_cse`, `searchmysite`, `baidu`, `naver`, `duckduckgo`; images `bing`, `google_cse`, `baidu`; news `bing`, `google_news`; forums `reddit`, `quora`, `hackernews`, `stackoverflow`. Forum ids are comma-separated.

`SEARCHER_DEFAULT_FALLBACK` is the general engine used when the primary source is blocked, errors, or returns no results. It defaults to DuckDuckGo if unset. Visitors can change it in Settings. If it is the same as the primary engine, no second request is made.

You can put the same variables in `docker-compose.yml` instead of `.env`. Local `php -S` reads them from the process environment if you export them.

## 4. Optional outbound proxies

Off until you enable them. Used only for requests the app makes to search engines. `SEARCHER_PROXY_ENABLED=0` forces direct connections even if a list is present.

```
SEARCHER_PROXY_ENABLED=1
SEARCHER_PROXIES=http://user:pass@proxy.example:8080,socks5h://127.0.0.1:1080
```

Or copy `config/proxies.txt.example` to `config/proxies.txt` (one URL per line). You can put `enabled=1` in that file instead of setting the env flag. Point `SEARCHER_PROXY_FILE` at another path if you do not use the default file.

In Docker, mount the file by adding this under the `searcher` service in `docker-compose.yml`:

```
volumes:
  - ./config/proxies.txt:/app/config/proxies.txt:ro
```

Schemes: `http`, `https`, `socks4`, `socks4a`, `socks5`, `socks5h`. Prefer `socks5h` so DNS goes through the proxy. Several URLs rotate per request. Proxy credentials stay on the host; they are not a visitor setting.

## 5. Start it

```bash
docker compose up --build -d
```

The container always listens on **8080 inside Docker**. On the host, that is published as `127.0.0.1:${SEARCHER_PORT:-8080}`.

If something else already uses host port 8080, set a free port in `.env`:

```
SEARCHER_PORT=8081
```

Keep `SEARCHER_HOST` as the public `https://...` origin, not `http://127.0.0.1:8081`. If you put a reverse proxy in front, forward `X-Forwarded-Proto: https` so preference cookies are marked Secure. After HTTPS is on, restart the container so `opensearch.xml` is written with the `https://` host.

## 6. Update

```bash
git pull
docker compose up --build -d
```

## Notes

- Local development without Docker is still `composer install --no-dev` then `php -S localhost:8080 -t public`. In that mode, edit `public/opensearch.xml` yourself if you need OpenSearch.
