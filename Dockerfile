FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
COPY includes ./includes
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

FROM php:8.4-cli-alpine
RUN apk add --no-cache ca-certificates \
    && php -r "exit((extension_loaded('curl') && extension_loaded('dom')) ? 0 : 1);" \
    || (apk add --no-cache --virtual .build-deps $PHPIZE_DEPS libxml2-dev curl-dev \
        && docker-php-ext-install -j$(nproc) curl dom \
        && apk del .build-deps)
WORKDIR /app
COPY --from=vendor /app/vendor /app/vendor
COPY --from=vendor /app/includes /app/includes
COPY public /app/public
COPY templates /app/templates
COPY opensearch.xml.example /app/opensearch.xml.example
COPY docker /app/docker
COPY config /app/config
COPY bin /app/bin
ENV SEARCHER_WORKERS="16" \
    SEARCHER_CACHE_DIR="/tmp/searcher-cache" \
    SEARCHER_DEFAULT_PRIMARY="" \
    SEARCHER_DEFAULT_IMAGE_ENGINE="" \
    SEARCHER_DEFAULT_NEWS_ENGINE="" \
    SEARCHER_DEFAULT_FORUM_ENGINES="" \
    SEARCHER_DEFAULT_FALLBACK="" \
    SEARCHER_PROXY_ENABLED="" \
    SEARCHER_PROXIES="" \
    SEARCHER_PROXY_FILE=""
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1:8080/healthz.php || exit 1
ENTRYPOINT ["/bin/sh", "/app/docker/entrypoint.sh"]
