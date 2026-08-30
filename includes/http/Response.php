<?php

declare(strict_types=1);

namespace Searcher;

final class HttpResponse
{
    public function __construct(
        public readonly string $body,
        public readonly int $status,
        public readonly string $url,
        public readonly ?string $error = null,
        public readonly ?string $cookie = null,
    ) {
    }

    public function ok(): bool
    {
        return $this->error === null && $this->status >= 200 && $this->status < 400;
    }
}
