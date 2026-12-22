<?php
declare(strict_types=1);

namespace Hof\Services;

/** Text normalisation & validation helpers. */
final class Text
{
    /** Trim, normalise whitespace, strip control chars (keeps newlines if $multiline). */
    public static function clean(?string $v, bool $multiline = false): string
    {
        $v = (string) $v;
        if (!mb_check_encoding($v, 'UTF-8')) {
            return '';
        }
        if (class_exists(\Normalizer::class)) {
            $v = \Normalizer::normalize($v, \Normalizer::FORM_C) ?: $v;
        }
        $v = str_replace(["\r\n", "\r"], "\n", $v);
        $v = preg_replace($multiline ? '/[^\P{C}\n]/u' : '/\p{C}/u', '', $v) ?? '';
        if ($multiline) {
            $v = preg_replace("/[ \t]+/u", ' ', $v);
            $v = preg_replace("/\n{3,}/", "\n\n", $v);
        } else {
            $v = preg_replace('/\s+/u', ' ', $v);
        }
        return trim((string) $v);
    }

    public static function upper(?string $v): string
    {
        return mb_strtoupper(self::clean($v), 'UTF-8');
    }

    public static function wordCount(string $v): int
    {
        $v = trim($v);
        return $v === '' ? 0 : count(preg_split('/\s+/u', $v));
    }

    /** Team names: letters (any script), digits, space and common punctuation. */
    public static function validTeamName(string $v): bool
    {
        return (bool) preg_match("/^[\p{L}\p{M}\p{N} .,'&()\-\/@#]{2,60}$/u", $v);
    }

    /** Personal names: letters, marks, spaces, apostrophe, hyphen, dot, slash (bin/binti, a/l). */
    public static function validPersonName(string $v): bool
    {
        return (bool) preg_match("/^[\p{L}\p{M} .'’\-\/@]{3,100}$/u", $v);
    }

    /** Accepts "@user", "user", or instagram.com/user URLs; returns normalised handle or null. */
    public static function instagram(?string $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('#^(?:https?://)?(?:www\.)?instagram\.com/([A-Za-z0-9._]{1,30})/?(?:\?.*)?$#i', $v, $m)) {
            $v = $m[1];
        }
        $v = ltrim($v, '@');
        if (!preg_match('/^(?!.*\.\.)(?!\.)[A-Za-z0-9._]{1,30}(?<!\.)$/', $v)) {
            return '';
        }
        return strtolower($v);
    }

    /** Validates http(s) URL for proof links; returns normalised URL, '' if invalid, null if empty. */
    public static function proofUrl(?string $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (strlen($v) > 500 || !filter_var($v, FILTER_VALIDATE_URL)) {
            return '';
        }
        $p = parse_url($v);
        if (!in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || isset($p['user']) || isset($p['pass']) || empty($p['host'])) {
            return '';
        }
        return $v;
    }

    /**
     * Normalise phone to E.164. Malaysian mobile (01x…) → +601x…; otherwise requires "+" and 8–15 digits.
     * @return string|null  E.164 or null if invalid
     */
    public static function phone(?string $v): ?string
    {
        $raw = preg_replace('/[\s\-().]/', '', (string) $v);
        if ($raw === '' || !preg_match('/^\+?\d{8,15}$/', $raw)) {
            return null;
        }
        if (str_starts_with($raw, '+60') || str_starts_with($raw, '60')) {
            $local = '0' . substr(ltrim($raw, '+'), 2);
        } elseif (str_starts_with($raw, '0')) {
            $local = $raw;
        } elseif (str_starts_with($raw, '+')) {
            return $raw; // international number
        } else {
            return null;
        }
        // Malaysian numbers: mobile 01X-XXXXXXX(X), fixed line 0X-XXXXXXX(X)
        if (!preg_match('/^0(1\d{8,9}|[3-9]\d{7,8})$/', $local)) {
            return null;
        }
        return '+60' . substr($local, 1);
    }

    public static function formatPhone(?string $e164): string
    {
        if (!$e164) {
            return '';
        }
        if (preg_match('/^\+60(1\d)(\d{3,4})(\d{4})$/', $e164, $m)) {
            return "+60 {$m[1]}-{$m[2]} {$m[3]}";
        }
        return $e164;
    }

    /** Neutralise spreadsheet formula injection. */
    public static function csvSafe(mixed $v): string
    {
        $s = (string) ($v ?? '');
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r", '|', '%'], true)) {
            $s = "'" . $s;
        }
        return $s;
    }
}
