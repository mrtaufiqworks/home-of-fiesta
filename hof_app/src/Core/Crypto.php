<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Authenticated encryption (libsodium XChaCha20-Poly1305 IETF) with key versioning,
 * plus keyed HMAC blind indexes. No custom primitives.
 *
 * Ciphertext format:  "v<keyId>." . base64url(nonce || ciphertext+tag)
 * Each value is bound to a context string via AAD so ciphertexts cannot be swapped between fields.
 */
final class Crypto
{
    private static ?array $keys = null;

    private static function keys(): array
    {
        if (self::$keys === null) {
            $keys = [];
            foreach (explode(',', (string) Env::get('ENC_KEYS')) as $pair) {
                [$id, $b64] = array_map('trim', explode(':', $pair, 2) + [1 => '']);
                $raw = base64_decode($b64, true);
                if (!ctype_digit($id) || $raw === false || strlen($raw) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
                    throw new \RuntimeException('ENC_KEYS malformed (expected id:base64(32 bytes)).');
                }
                $keys[(int) $id] = $raw;
            }
            self::$keys = $keys;
        }
        return self::$keys;
    }

    private static function secret(string $envKey): string
    {
        $raw = base64_decode((string) Env::get($envKey), true);
        if ($raw === false || strlen($raw) < 32) {
            throw new \RuntimeException("$envKey must be base64 of >= 32 random bytes.");
        }
        return $raw;
    }

    public static function encrypt(?string $plain, string $context): ?string
    {
        if ($plain === null) {
            return null;
        }
        $active = Env::int('ENC_ACTIVE_KEY', 1);
        $key = self::keys()[$active] ?? throw new \RuntimeException('Active key not found');
        $nonce = random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES);
        $ct = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain, 'hof:' . $context, $nonce, $key);
        return 'v' . $active . '.' . self::b64u($nonce . $ct);
    }

    public static function decrypt(?string $blob, string $context): ?string
    {
        if ($blob === null || $blob === '') {
            return null;
        }
        if (!preg_match('/^v(\d+)\.([A-Za-z0-9_-]+)$/', $blob, $m)) {
            throw new \RuntimeException('Ciphertext malformed');
        }
        $key = self::keys()[(int) $m[1]] ?? throw new \RuntimeException('Unknown key version');
        $raw = self::b64ud($m[2]);
        $nlen = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
        $pt = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($raw, $nlen), 'hof:' . $context, substr($raw, 0, $nlen), $key);
        if ($pt === false) {
            throw new \RuntimeException('Decryption failed (tag mismatch)');
        }
        return $pt;
    }

    /** True if value is encrypted with a key other than the active one (for rotation jobs). */
    public static function needsRotation(?string $blob): bool
    {
        return $blob !== null && !str_starts_with($blob, 'v' . Env::int('ENC_ACTIVE_KEY', 1) . '.');
    }

    /** Keyed blind index for equality lookups on encrypted values. */
    public static function blindIndex(string $value, string $context): string
    {
        return hash_hmac('sha256', $context . '|' . $value, self::secret('BIDX_KEY'));
    }

    public static function otpMac(string $data): string
    {
        return hash_hmac('sha256', $data, self::secret('OTP_KEY'));
    }

    /** Generic app HMAC (IP pseudonymisation, rate-limit keys, recovery codes). */
    public static function mac(string $data): string
    {
        return hash_hmac('sha256', $data, self::secret('APP_SECRET'));
    }

    public static function randomToken(int $bytes = 32): string
    {
        return self::b64u(random_bytes($bytes));
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    public static function b64u(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function b64ud(string $s): string
    {
        $r = base64_decode(strtr($s, '-_', '+/'), true);
        if ($r === false) {
            throw new \RuntimeException('base64 malformed');
        }
        return $r;
    }

    public static function reset(): void
    {
        self::$keys = null;
    }
}
