<?php
declare(strict_types=1);

namespace Hof\Core;

/** Server clock (UTC). Tests may freeze time only outside production. */
final class Clock
{
    private static ?\DateTimeImmutable $frozen = null;

    public static function now(): \DateTimeImmutable
    {
        if (self::$frozen !== null) {
            return self::$frozen;
        }
        $fake = Env::get('TEST_NOW');
        if ($fake !== null && in_array(Config::env(), ['testing', 'local'], true)) {
            return new \DateTimeImmutable($fake, new \DateTimeZone('UTC'));
        }
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public static function nowString(): string
    {
        return self::now()->format('Y-m-d H:i:s');
    }

    public static function freeze(?\DateTimeImmutable $d): void
    {
        if (Config::isProduction()) {
            throw new \LogicException('Cannot freeze clock in production');
        }
        self::$frozen = $d;
    }
}
