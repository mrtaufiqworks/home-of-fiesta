<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Clock;
use Hof\Core\Db;

/** Submission period — enforced on the server using server time only. */
final class Period
{
    public static function openAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(Settings::get('open_at', '2026-12-13 07:00:00'), new \DateTimeZone('UTC'));
    }

    public static function closeAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(Settings::get('close_at', '2026-12-20 07:00:00'), new \DateTimeZone('UTC'));
    }

    /** 'before' | 'open' | 'closed' */
    public static function state(): string
    {
        $now = Clock::now();
        if ($now < self::openAt()) {
            return 'before';
        }
        return $now < self::closeAt() ? 'open' : 'closed';
    }

    public static function isOpen(): bool
    {
        return self::state() === 'open';
    }

    /** Active per-profile extension end, if any. */
    public static function extensionUntil(int $profileId): ?\DateTimeImmutable
    {
        $v = Db::value(
            'SELECT MAX(extend_until) FROM profile_extensions WHERE profile_id = ? AND revoked_at IS NULL',
            [$profileId]
        );
        return $v ? new \DateTimeImmutable((string) $v, new \DateTimeZone('UTC')) : null;
    }

    /** Can this profile be created/edited/submitted right now? */
    public static function canEdit(?int $profileId): bool
    {
        if (self::isOpen()) {
            return true;
        }
        if ($profileId !== null && self::state() === 'closed') {
            $ext = self::extensionUntil($profileId);
            return $ext !== null && Clock::now() < $ext;
        }
        return false;
    }
}
