<?php
declare(strict_types=1);

namespace Hof\Core;

/** Central configuration with fail-closed production validation. */
final class Config
{
    public static function env(): string
    {
        return Env::get('APP_ENV', 'production');
    }

    public static function isProduction(): bool
    {
        return self::env() === 'production';
    }

    public static function appUrl(): string
    {
        return rtrim(Env::get('APP_URL', 'https://homeoffiesta.my'), '/');
    }

    /** Allowed Host header values. */
    public static function hosts(): array
    {
        $h = Env::get('APP_HOSTS', parse_url(self::appUrl(), PHP_URL_HOST) ?: '');
        return array_values(array_filter(array_map('trim', explode(',', strtolower($h)))));
    }

    public static function secureCookies(): bool
    {
        return str_starts_with(self::appUrl(), 'https://');
    }

    /**
     * Refuse to run production with unsafe settings.
     */
    public static function validate(): void
    {
        $env = self::env();
        if (!in_array($env, ['production', 'staging', 'local', 'testing'], true)) {
            throw new \RuntimeException('Invalid APP_ENV');
        }
        foreach (['DB_NAME', 'DB_USER', 'ENC_KEYS', 'ENC_ACTIVE_KEY', 'BIDX_KEY', 'OTP_KEY', 'APP_SECRET'] as $k) {
            if (Env::get($k) === null) {
                throw new \RuntimeException("Missing configuration: $k");
            }
        }
        if (in_array($env, ['production', 'staging'], true)) {
            if (!self::secureCookies()) {
                throw new \RuntimeException('APP_URL must use https in production/staging.');
            }
            if (Env::get('TURNSTILE_MODE', 'enforce') !== 'enforce') {
                throw new \RuntimeException('TURNSTILE_MODE must be "enforce" in production/staging.');
            }
            if (Env::get('MAIL_TRANSPORT', 'smtp') !== 'smtp') {
                throw new \RuntimeException('MAIL_TRANSPORT must be "smtp" in production/staging.');
            }
            if (Env::bool('APP_DEBUG')) {
                throw new \RuntimeException('APP_DEBUG must be false in production/staging.');
            }
            if (Env::get('SETUP_TOKEN') !== null && strlen((string) Env::get('SETUP_TOKEN')) < 32) {
                throw new \RuntimeException('SETUP_TOKEN too short.');
            }
        }
    }

    public static function debug(): bool
    {
        return !self::isProduction() && Env::bool('APP_DEBUG');
    }
}
