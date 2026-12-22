<?php
declare(strict_types=1);

namespace Hof\Core;

/**
 * Structured, hash-chained (tamper-evident) audit log.
 * Never pass passwords, OTPs, session ids, keys or full form payloads in $context.
 */
final class Audit
{
    private static ?Request $req = null;

    public static function setRequest(Request $r): void
    {
        self::$req = $r;
    }

    public static function log(string $action, ?string $resourceType = null, int|string|null $resourceId = null, string $outcome = 'success', array $context = []): void
    {
        [$kind, $actor] = self::actor();
        try {
            Db::tx(function () use ($action, $resourceType, $resourceId, $outcome, $context, $kind, $actor) {
                $prev = (string) (Db::value('SELECT hash FROM audit_logs ORDER BY id DESC LIMIT 1 FOR UPDATE') ?? str_repeat('0', 64));
                $row = [
                    'occurred_at'    => Clock::now()->format('Y-m-d H:i:s'),
                    'actor_kind'     => $kind,
                    'actor_id'       => $actor,
                    'action'         => substr($action, 0, 64),
                    'resource_type'  => $resourceType,
                    'resource_id'    => $resourceId === null ? null : (string) $resourceId,
                    'outcome'        => $outcome,
                    'correlation_id' => self::$req?->correlationId,
                    'ip_hash'        => self::$req?->ipHash(),
                    'context'        => $context ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
                ];
                $row['prev_hash'] = $prev;
                $row['hash'] = self::hashRow($row);
                Db::insert('audit_logs', $row);
            });
        } catch (\Throwable $e) {
            error_log('[audit] failed: ' . $e->getMessage());
        }
    }

    public static function hashRow(array $row): string
    {
        $fields = ['occurred_at', 'actor_kind', 'actor_id', 'action', 'resource_type', 'resource_id', 'outcome', 'correlation_id', 'ip_hash', 'context', 'prev_hash'];
        $canon = [];
        foreach ($fields as $f) {
            $canon[$f] = $row[$f] === null ? null : (string) $row[$f];
        }
        return hash('sha256', json_encode($canon, JSON_UNESCAPED_UNICODE));
    }

    /** Verify the chain; returns id of first broken row or null if intact. */
    public static function verifyChain(): ?int
    {
        $prev = str_repeat('0', 64);
        $st = Db::run('SELECT * FROM audit_logs ORDER BY id ASC');
        while ($row = $st->fetch()) {
            if ($row['prev_hash'] !== $prev || self::hashRow($row) !== $row['hash']) {
                return (int) $row['id'];
            }
            $prev = $row['hash'];
        }
        return null;
    }

    public static function security(string $type, string $severity = 'low', array $detail = []): void
    {
        try {
            Db::insert('security_events', [
                'occurred_at' => Clock::nowString(),
                'event_type'  => substr($type, 0, 64),
                'severity'    => $severity,
                'ip_hash'     => self::$req?->ipHash(),
                'path'        => self::$req ? substr(self::$req->path, 0, 190) : null,
                'detail'      => $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable $e) {
            error_log('[security_event] failed: ' . $e->getMessage());
        }
    }

    private static function actor(): array
    {
        if (isset($_SESSION['admin']['id']) && !empty($_SESSION['admin']['mfa'])) {
            return ['admin', (int) $_SESSION['admin']['id']];
        }
        if (isset($_SESSION['captain']['id'])) {
            return ['captain', (int) $_SESSION['captain']['id']];
        }
        return [PHP_SAPI === 'cli' ? 'system' : 'anonymous', null];
    }
}
