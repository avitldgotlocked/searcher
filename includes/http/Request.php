<?php

declare(strict_types=1);

namespace Searcher;

final class HttpRequest
{
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers = [],
        public readonly ?string $body = null,
        public readonly ?string $cookie = null,
        public readonly bool $direct = false,
    ) {
    }
}
