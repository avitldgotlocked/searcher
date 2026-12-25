<?php

declare(strict_types=1);

namespace Searcher;

final class GeneratorInfobox implements InfoboxSource
{
    private const DEFAULT_LENGTH = 20;
    private const MIN_LENGTH = 8;
    private const MAX_LENGTH = 64;
    private const SETS = [
        'abcdefghijkmnopqrstuvwxyz',
        'ABCDEFGHJKLMNPQRSTUVWXYZ',
        '23456789',
        '!@#$%*-_=+?',
    ];

    public function matches(string $query): bool
    {
        return $this->parse($query) !== null;
    }

    public function request(string $query): ?HttpRequest
    {
        return null;
    }

    public function resolve(HttpClient $http, string $query, ?HttpResponse $response): ?Infobox
    {
        $request = $this->parse($query);
        if ($request === null) {
            return null;
        }
        if ($request['kind'] === 'uuid') {
            return new Infobox('Random UUID', 'Version 4. Reload the page for a new one.', '', null, 'Generator', [], self::uuid(), '', true);
        }

        return new Infobox(
            'Random password',
            'Made on this server and not stored. Reload the page for a new one, or add a length such as “password 32”.',
            '',
            null,
            'Generator',
            [['label' => 'Length', 'value' => (string) $request['length']]],
            self::password($request['length']),
            '',
            true,
        );
    }

    public function parse(string $query): ?array
    {
        $query = strtolower(trim($query));
        if (preg_match('/^(?:(?:generate|random|new)\s+(?:a\s+)?)?(?:uuid|guid)(?:\s*v?4)?(?:\s+generator)?$/', $query) === 1) {
            return ['kind' => 'uuid'];
        }
        $patterns = [
            '/^(?:generate|random|new)\s+(?:a\s+)?(?:random\s+)?password(?:\s+(\d{1,3}))?$/',
            '/^password\s+generator(?:\s+(\d{1,3}))?$/',
            '/^password\s+(\d{1,3})$/',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $query, $match) === 1) {
                $length = isset($match[1]) ? (int) $match[1] : self::DEFAULT_LENGTH;

                return ['kind' => 'password', 'length' => max(self::MIN_LENGTH, min(self::MAX_LENGTH, $length))];
            }
        }

        return null;
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0F | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3F | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private static function password(int $length): string
    {
        $all = implode('', self::SETS);
        do {
            $password = '';
            for ($i = 0; $i < $length; $i++) {
                $password .= $all[random_int(0, strlen($all) - 1)];
            }
            $complete = true;
            foreach (self::SETS as $set) {
                $complete = $complete && strpbrk($password, $set) !== false;
            }
        } while (!$complete);

        return $password;
    }
}
