# Self-host with Docker

Docker is the intended way to run Searcher on a server. It listens on port **8080**.

## 1. Copy the project onto the host

```bash
git clone https://sourceror.xyz/avitld/searcher 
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
SEARCHER_DEFAULT_REGION=gb-en
SEARCHER_DEFAULT_EXTRA_ENGINES=yahoo,wiby
```

Allowed ids: general `yahoo`, `wiby`, `google_cse`, `searchmysite`, `baidu`, `naver`, `duckduckgo`; images `bing`, `google_cse`, `baidu`; news `bing`, `google_news`; forums `reddit`, `quora`, `hackernews`, `stackoverflow`. Forum ids are comma-separated.

`SEARCHER_DEFAULT_FALLBACK` is the general engine used when the primary source is blocked, errors, or returns no results. It defaults to DuckDuckGo if unset. Visitors can change it in Settings. If it is the same as the primary engine, no second request is made.

`SEARCHER_DEFAULT_REGION` takes a region id from the Settings page (for example `us-en`, `gb-en`, `de-de`, `jp-ja`); blank means worldwide. `SEARCHER_DEFAULT_EXTRA_ENGINES` turns combined search on by default: the engines you list are queried in parallel with the primary one, and the results are merged and ranked together. It is off if unset. Visitors can switch it on or off and pick the engines in Settings.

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

## 5. Optional tuning

All optional; the defaults suit a small public instance.

```
SEARCHER_WORKERS=16                # concurrent PHP worker processes
SEARCHER_CACHE_TTL=600             # seconds to cache results, infoboxes and suggestions; 0 turns query caching off
SEARCHER_IMAGE_PROXY=1             # serve result images through this instance (0 = browsers load them directly)
SEARCHER_IMAGE_PROXY_CONCURRENCY=8 # images fetched at the same time; always kept two below SEARCHER_WORKERS
SEARCHER_SECRET=change-me          # signs image-proxy URLs, encrypts the cache and keys rate limits; generated and stored in the cache dir if unset
SEARCHER_RATE_LIMIT_SEARCH=30      # searches per minute per visitor IP (0 = unlimited)
SEARCHER_RATE_LIMIT_SUGGEST=120    # autocomplete requests per minute per IP
SEARCHER_RATE_LIMIT_IMAGES=600     # proxied images per minute per IP
SEARCHER_GOOGLE_CSE_CX=            # your own Google Programmable Search Engine id instead of the shared default
SEARCHER_STACKEXCHANGE_KEY=        # Stack Exchange API key (the anonymous quota is 300 requests/day per IP)
SEARCHER_TRANSLATE=1               # translation answers (0 = off)
SEARCHER_LIBRETRANSLATE_URL=       # your own LibreTranslate server instead of MyMemory
SEARCHER_LIBRETRANSLATE_KEY=       # its API key, if it needs one
```

Cached data lives in `/tmp/searcher-cache` inside the container (`SEARCHER_CACHE_DIR` changes it). Entries are encrypted with a key derived from the server secret and the query, so neither queries nor results can be read from the cache files alone. Set `SEARCHER_CACHE_TTL=0` to keep results off the disk entirely. The directory must be writable even then: the image proxy stops working without it, because it keeps its limits there. Rate-limit buckets store an HMAC of the visitor IP, never the IP itself.

The image proxy only serves links this server signed, which expire within 12 hours. It refuses private and local addresses, unusual ports, files over 10 MB and anything that is not a real image. With outbound proxies on, images go through them too, but image host names are still looked up on your server so private addresses can be refused.

Searches such as `translate good morning to spanish` send that text to [MyMemory](https://mymemory.translated.net/), which needs no key but has a daily limit per server. Set `SEARCHER_LIBRETRANSLATE_URL` to use your own [LibreTranslate](https://libretranslate.com/) server.

Behind a reverse proxy, the visitor IP is taken from `X-Forwarded-For` only when the direct connection comes from a private or loopback address (your proxy), using the right-most public address in the header.

## 6. Start it

```bash
docker compose up --build -d
```

The container always listens on **8080 inside Docker**. On the host, that is published as `127.0.0.1:${SEARCHER_PORT:-8080}`.

If something else already uses host port 8080, set a free port in `.env`:

```
SEARCHER_PORT=8081
```

Keep `SEARCHER_HOST` as the public `https://...` origin, not `http://127.0.0.1:8081`. If you put a reverse proxy in front, forward `X-Forwarded-Proto: https` so preference cookies are marked Secure. After HTTPS is on, restart the container so `opensearch.xml` is written with the `https://` host.

## 7. Check it

The container has a Docker health check against `/healthz.php`. Add `?engines=1` to see per-engine success and failure counts (no queries are stored).

To test every engine with a live search from the server's IP:

```bash
docker compose exec searcher php bin/health.php            # or: php bin/health.php "some query" -e duckduckgo
```

Engines that report `BLOCKED` or `FAIL` are refusing this server's IP; pick other defaults or enable proxies.

## 8. Update

```bash
git pull
docker compose up --build -d
```

## Notes

- Local development without Docker is still `composer install --no-dev` then `php -S localhost:8080 -t public`. Run `composer install --no-dev` again after updating so new classes are found. Set `PHP_CLI_SERVER_WORKERS=4` to serve requests concurrently (not supported on Windows, where images load one at a time). In that mode, edit `public/opensearch.xml` yourself if you need OpenSearch.
