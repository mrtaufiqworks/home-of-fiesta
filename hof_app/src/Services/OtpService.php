<?php
declare(strict_types=1);

namespace Hof\Services;

use Hof\Core\Audit;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;

/**
 * Email one-time codes: CSPRNG, 6 digits, 5-minute validity, single use, max 5 attempts,
 * bound to challenge id + email + purpose, stored only as a keyed HMAC.
 */
final class OtpService
{
    public const TTL = 300;
    public const MAX_ATTEMPTS = 5;
    public const COOLDOWN = 60;

    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    public static function validEmail(string $email): bool
    {
        return strlen($email) <= 254 && (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $email);
    }

    private static function mac(string $challengeId, string $emailBidx, string $purpose, string $code): string
    {
        return Crypto::otpMac($challengeId . '|' . $emailBidx . '|' . $purpose . '|' . $code);
    }

    /**
     * Issue a challenge (caller handles rate limiting & generic responses).
     * @return array{id:string,sent:bool}
     */
    public static function issue(string $email, string $purpose, ?int $userId, string $ipHash): array
    {
        $email = self::normaliseEmail($email);
        $bidx = Crypto::blindIndex($email, 'email');

        $last = Db::one(
            'SELECT id, created_at FROM email_verifications WHERE email_bidx = ? AND purpose = ? ORDER BY created_at DESC LIMIT 1',
            [$bidx, $purpose]
        );
        if ($last && Clock::now()->getTimestamp() - strtotime($last['created_at'] . ' UTC') < self::COOLDOWN) {
            // Within cooldown: do not send another email (anti email-bombing); keep existing challenge.
            return ['id' => $last['id'], 'sent' => false];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $id = Crypto::uuid();
        Db::tx(function () use ($id, $bidx, $email, $purpose, $userId, $code, $ipHash) {
            // Invalidate previous outstanding codes for the same email + purpose.
            Db::run(
                'UPDATE email_verifications SET consumed_at = ? WHERE email_bidx = ? AND purpose = ? AND consumed_at IS NULL',
                [Clock::nowString(), $bidx, $purpose]
            );
            Db::insert('email_verifications', [
                'id'         => $id,
                'email_bidx' => $bidx,
                'email_enc'  => Crypto::encrypt($email, 'ev.email'),
                'purpose'    => $purpose,
                'user_id'    => $userId,
                'code_hmac'  => self::mac($id, $bidx, $purpose, $code),
                'attempts'   => 0,
                'expires_at' => Clock::now()->modify('+' . self::TTL . ' seconds')->format('Y-m-d H:i:s'),
                'created_at' => Clock::nowString(),
                'ip_hash'    => $ipHash,
            ]);
            Mailer::queue($email, 'otp', 'Kod Pengesahan ALL STARS FIESTA', [
                'code'      => $code,
                'minutes'   => intdiv(self::TTL, 60),
                'purpose'   => $purpose,
                'preheader' => 'Kod pengesahan anda sah selama 5 minit.',
            ], 1);
        });
        Mailer::flushSoon(3);
        return ['id' => $id, 'sent' => true];
    }

    /**
     * Verify a code against the challenge. Single use; attempts counted atomically.
     * @return array{ok:bool,email?:string,user_id?:?int,reason?:string}
     */
    public static function verify(string $challengeId, string $code, string $purpose): array
    {
        if (!preg_match('/^[0-9a-f-]{36}$/', $challengeId) || !preg_match('/^\d{6}$/', $code)) {
            return ['ok' => false, 'reason' => 'invalid'];
        }
        $now = Clock::nowString();
        // Atomic attempt counting (prevents brute force via concurrency).
        $counted = Db::run(
            'UPDATE email_verifications SET attempts = attempts + 1
             WHERE id = ? AND purpose = ? AND consumed_at IS NULL AND expires_at > ? AND attempts < ?',
            [$challengeId, $purpose, $now, self::MAX_ATTEMPTS]
        )->rowCount();
        if ($counted !== 1) {
            return ['ok' => false, 'reason' => 'expired'];
        }
        $row = Db::one('SELECT * FROM email_verifications WHERE id = ?', [$challengeId]);
        if (!hash_equals($row['code_hmac'], self::mac($challengeId, $row['email_bidx'], $purpose, $code))) {
            if ((int) $row['attempts'] >= self::MAX_ATTEMPTS) {
                Audit::security('otp_max_attempts', 'medium');
            }
            return ['ok' => false, 'reason' => 'mismatch', 'remaining' => self::MAX_ATTEMPTS - (int) $row['attempts']];
        }
        // Consume exactly once (replay prevention).
        $consumed = Db::run(
            'UPDATE email_verifications SET consumed_at = ? WHERE id = ? AND consumed_at IS NULL',
            [$now, $challengeId]
        )->rowCount();
        if ($consumed !== 1) {
            return ['ok' => false, 'reason' => 'expired'];
        }
        return [
            'ok'      => true,
            'email'   => (string) Crypto::decrypt($row['email_enc'], 'ev.email'),
            'user_id' => $row['user_id'] !== null ? (int) $row['user_id'] : null,
        ];
    }

    /** Find or create the captain account for a verified email. */
    public static function findOrCreateUser(string $email): array
    {
        $email = self::normaliseEmail($email);
        $bidx = Crypto::blindIndex($email, 'email');
        $u = Db::one('SELECT id, status FROM users WHERE email_bidx = ?', [$bidx]);
        if ($u) {
            return $u;
        }
        try {
            $id = Db::insert('users', [
                'email_bidx' => $bidx,
                'email_enc'  => Crypto::encrypt($email, 'users.email'),
                'status'     => 'active',
                'created_at' => Clock::nowString(),
            ]);
            Audit::log('captain.account_created', 'user', $id);
            return ['id' => $id, 'status' => 'active'];
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                return Db::one('SELECT id, status FROM users WHERE email_bidx = ?', [$bidx]);
            }
            throw $e;
        }
    }

    public static function purgeExpired(): int
    {
        return Db::run('DELETE FROM email_verifications WHERE expires_at < ?', [Clock::now()->modify('-1 day')->format('Y-m-d H:i:s')])->rowCount();
    }
}
