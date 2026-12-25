<?php

declare(strict_types=1);

namespace Searcher;

use Composer\CaBundle\CaBundle;

final class HttpClient
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
    private const ACCEPT_HTML = 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7';
    private const SEC_CH_UA = '"Google Chrome";v="131", "Chromium";v="131", "Not_A Brand";v="24"';
    private const TIMEOUT_SECONDS = 20;
    private const CONNECT_TIMEOUT_SECONDS = 8;

    private array $cookieJar = [];

    private ProxyConfig $proxies;

    private bool $scheduling = false;

    public function __construct(?ProxyConfig $proxies = null)
    {
        $this->proxies = $proxies ?? ProxyConfig::fromEnvironment();
    }

    public function send(HttpRequest $request): HttpResponse
    {
        $handle = $this->createHandle($request);
        if ($this->scheduling && \Fiber::getCurrent() !== null) {
            $body = \Fiber::suspend($handle);
        } else {
            $body = curl_exec($handle);
        }

        return $this->toResponse($handle, $body);
    }

    public function pause(int $microseconds): void
    {
        if ($this->scheduling && \Fiber::getCurrent() !== null) {
            \Fiber::suspend(microtime(true) + $microseconds / 1000000);

            return;
        }

        usleep($microseconds);
    }

    public function parallel(array $tasks, ?callable $enough = null): array
    {
        if ($this->scheduling) {
            throw new \LogicException('Parallel requests cannot be nested.');
        }

        $multi = curl_multi_init();
        $started = microtime(true);
        $fibers = [];
        $settled = [];
        $active = [];
        $sleeping = [];
        $this->scheduling = true;

        $advance = static function (int|string $id, mixed $value = null) use (&$fibers, &$settled, &$active, &$sleeping, $multi): void {
            $fiber = $fibers[$id];
            try {
                $signal = $fiber->isStarted() ? $fiber->resume($value) : $fiber->start();
            } catch (\Throwable $error) {
                $settled[$id] = ['value' => null, 'error' => $error];

                return;
            }
            if ($fiber->isTerminated()) {
                $settled[$id] = ['value' => $fiber->getReturn(), 'error' => null];
            } elseif ($signal instanceof \CurlHandle) {
                $active[spl_object_id($signal)] = [$id, $signal];
                curl_multi_add_handle($multi, $signal);
            } else {
                $sleeping[$id] = (float) $signal;
            }
        };

        try {
            foreach ($tasks as $id => $task) {
                $fibers[$id] = new \Fiber($task);
                $advance($id);
            }

            while (count($settled) < count($fibers)) {
                if ($enough !== null && $enough($settled, microtime(true) - $started)) {
                    break;
                }

                foreach ($sleeping as $id => $wakeAt) {
                    if ($wakeAt <= microtime(true)) {
                        unset($sleeping[$id]);
                        $advance($id);
                    }
                }

                if ($active === []) {
                    if ($sleeping !== []) {
                        usleep(5000);
                    }
                    continue;
                }

                curl_multi_exec($multi, $running);
                $finished = false;
                while (($info = curl_multi_info_read($multi)) !== false) {
                    $finished = true;
                    $handle = $info['handle'];
                    [$id] = $active[spl_object_id($handle)];
                    unset($active[spl_object_id($handle)]);
                    $body = $info['result'] === CURLE_OK ? (string) curl_multi_getcontent($handle) : false;
                    curl_multi_remove_handle($multi, $handle);
                    $advance($id, $body);
                }
                if (!$finished && curl_multi_select($multi, $sleeping === [] ? 0.1 : 0.02) === -1) {
                    usleep(5000);
                }
            }
        } finally {
            foreach ($active as [, $handle]) {
                curl_multi_remove_handle($multi, $handle);
            }
            curl_multi_close($multi);
            $this->scheduling = false;
        }

        $outcomes = [];
        foreach (array_keys($tasks) as $id) {
            $outcomes[$id] = $settled[$id] ?? ['value' => null, 'error' => new \RuntimeException('Timed out.')];
        }

        return $outcomes;
    }

    public function headersFor(HttpRequest $request): array
    {
        $api = $this->looksLikeApi($request);
        $referer = $this->headerValue($request->headers, 'referer') ?? $this->originReferer($request->url);
        $fetchSite = $this->secFetchSite($request->url, $referer);

        $defaults = [
            'User-Agent: ' . self::USER_AGENT,
            'Accept: ' . self::ACCEPT_HTML,
            'Accept-Language: en-US,en;q=0.9',
            'Cache-Control: max-age=0',
            'Connection: keep-alive',
            'sec-ch-ua: ' . self::SEC_CH_UA,
            'sec-ch-ua-mobile: ?0',
            'sec-ch-ua-platform: "Windows"',
            'Sec-Fetch-Dest: ' . ($api ? 'empty' : 'document'),
            'Sec-Fetch-Mode: ' . ($api ? 'cors' : 'navigate'),
            'Sec-Fetch-Site: ' . $fetchSite,
        ];

        if (!$api) {
            $defaults[] = 'Sec-Fetch-User: ?1';
            $defaults[] = 'Upgrade-Insecure-Requests: 1';
        }

        if ($referer !== null && $referer !== '') {
            $defaults[] = 'Referer: ' . $referer;
        }

        return $this->mergeHeaders($defaults, $request->headers);
    }

    private function createHandle(HttpRequest $request)
    {
        $handle = curl_init($request->url);
        if ($handle === false) {
            throw new \RuntimeException('Unable to initialize HTTP client.');
        }

        $httpVersion = defined('CURL_HTTP_VERSION_2TLS')
            ? CURL_HTTP_VERSION_2TLS
            : CURL_HTTP_VERSION_1_1;

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => self::TIMEOUT_SECONDS,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_HTTPHEADER => $this->headersFor($request),
            CURLOPT_ENCODING => '',
            CURLOPT_CAINFO => CaBundle::getSystemCaRootBundlePath(),
            CURLOPT_HTTP_VERSION => $httpVersion,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_AUTOREFERER => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        $method = strtoupper($request->method);
        if ($method === 'POST' || $request->body !== null) {
            $options[CURLOPT_POST] = $method === 'POST';
            $options[CURLOPT_POSTFIELDS] = $request->body ?? '';
            if ($method !== 'POST') {
                $options[CURLOPT_CUSTOMREQUEST] = $method;
            }
        } elseif ($method !== 'GET') {
            $options[CURLOPT_CUSTOMREQUEST] = $method;
        }

        if ($request->cookie !== null && $request->cookie !== '') {
            $options[CURLOPT_COOKIE] = $request->cookie;
        }

        if (!$request->direct) {
            $options = $this->proxies->apply($options);
        }

        curl_setopt_array($handle, $options);
        foreach ($this->cookieJar as $line) {
            curl_setopt($handle, CURLOPT_COOKIELIST, $line);
        }

        return $handle;
    }

    private function cookieHeader(mixed $list): ?string
    {
        if (!is_array($list) || $list === []) {
            return null;
        }

        $parts = [];
        foreach ($list as $line) {
            $fields = explode("\t", (string) $line);
            if (count($fields) < 7) {
                continue;
            }
            $name = $fields[count($fields) - 2];
            $value = $fields[count($fields) - 1];
            if ($name === '') {
                continue;
            }
            $parts[] = $name . '=' . $value;
        }

        return $parts === [] ? null : implode('; ', $parts);
    }

    private function rememberCookies(mixed $list): void
    {
        if (!is_array($list)) {
            return;
        }

        foreach ($list as $line) {
            $line = (string) $line;
            $fields = explode("\t", $line);
            if (count($fields) < 7) {
                continue;
            }
            $key = $fields[0] . "\t" . $fields[2] . "\t" . $fields[count($fields) - 2];
            $this->cookieJar[$key] = $line;
        }
    }

    private function toResponse($handle, mixed $body): HttpResponse
    {
        $errno = curl_errno($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $url = (string) curl_getinfo($handle, CURLINFO_EFFECTIVE_URL);
        $cookieList = curl_getinfo($handle, CURLINFO_COOKIELIST);
        $this->rememberCookies($cookieList);
        $cookie = $this->cookieHeader($cookieList);

        if ($body === false || $errno !== 0) {
            $message = $error !== '' ? $error : 'HTTP request failed.';

            return new HttpResponse('', $status, $url, $this->proxies->redact($message), $cookie);
        }

        return new HttpResponse((string) $body, $status, $url, null, $cookie);
    }

    private function mergeHeaders(array $defaults, array $extra): array
    {
        $byName = [];
        foreach (array_merge($defaults, $extra) as $line) {
            $line = trim((string) $line);
            $pos = strpos($line, ':');
            if ($pos === false) {
                continue;
            }
            $byName[strtolower(trim(substr($line, 0, $pos)))] = $line;
        }

        return array_values($byName);
    }

    private function headerValue(array $headers, string $name): ?string
    {
        $name = strtolower($name);
        foreach ($headers as $line) {
            $line = (string) $line;
            $pos = strpos($line, ':');
            if ($pos === false) {
                continue;
            }
            if (strtolower(trim(substr($line, 0, $pos))) !== $name) {
                continue;
            }
            $value = trim(substr($line, $pos + 1));

            return $value !== '' ? $value : null;
        }

        return null;
    }

    private function looksLikeApi(HttpRequest $request): bool
    {
        $accept = strtolower((string) $this->headerValue($request->headers, 'accept'));
        if ($accept === '') {
            return false;
        }

        return str_contains($accept, 'application/json')
            || str_contains($accept, 'text/javascript')
            || str_contains($accept, 'application/javascript')
            || str_contains($accept, 'application/rss');
    }

    private function originReferer(string $url): ?string
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if (($scheme !== 'http' && $scheme !== 'https') || $host === '') {
            return null;
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return $scheme . '://' . $host . $port . '/';
    }

    private function secFetchSite(string $url, ?string $referer): string
    {
        if ($referer === null || $referer === '') {
            return 'none';
        }

        $target = parse_url($url);
        $from = parse_url($referer);
        $targetHost = strtolower((string) ($target['host'] ?? ''));
        $fromHost = strtolower((string) ($from['host'] ?? ''));
        if ($targetHost === '' || $fromHost === '') {
            return 'none';
        }

        return $targetHost === $fromHost ? 'same-origin' : 'cross-site';
    }
}
