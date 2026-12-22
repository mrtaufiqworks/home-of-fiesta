<?php
declare(strict_types=1);

use Hof\Core\App;
use Hof\Core\Csrf;
use Hof\Core\View;

/** HTML-escape (context: element content and quoted attributes). */
function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Application-relative URL (honours sub-folder installs such as XAMPP). */
function url(string $path = '/'): string
{
    return App::basePath() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = App::publicDir() . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file) . filesize($file)), 0, 10) : '0';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function nonce(): string
{
    return View::nonce();
}

/** Current UTC time as DateTimeImmutable. */
function now_utc(): DateTimeImmutable
{
    return \Hof\Core\Clock::now();
}

/** Format a UTC datetime string/object in Malaysian time. */
function fmt_my(DateTimeInterface|string|null $dt, string $format = 'j M Y, g:i A'): string
{
    if ($dt === null || $dt === '') {
        return '—';
    }
    $d = is_string($dt) ? new DateTimeImmutable($dt, new DateTimeZone('UTC')) : DateTimeImmutable::createFromInterface($dt);
    $d = $d->setTimezone(new DateTimeZone('Asia/Kuala_Lumpur'));
    $months = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
    $out = $d->format($format);
    // Malay month abbreviations
    return str_replace(
        ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'AM', 'PM'],
        array_merge($months, ['PG', 'PTG']),
        $out
    );
}

function utc_string(DateTimeInterface $d): string
{
    return DateTimeImmutable::createFromInterface($d)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

/** Mask an email address for list views. */
function mask_email(?string $email): string
{
    if (!$email || !str_contains($email, '@')) {
        return '—';
    }
    [$u, $d] = explode('@', $email, 2);
    return mb_substr($u, 0, 1) . str_repeat('•', max(2, min(6, mb_strlen($u) - 1))) . '@' . $d;
}

function mask_phone(?string $phone): string
{
    if (!$phone) {
        return '—';
    }
    $digits = preg_replace('/\D/', '', $phone);
    return '+' . substr($digits, 0, 3) . ' •••• ' . substr($digits, -3);
}

function category_label(?string $c): string
{
    return match ($c) {
        'ASF06' => 'ASF 06',
        'ASF07' => 'ASF 07',
        default => '—',
    };
}

/** Official ASF logo if the organiser has placed it at assets/img/asf-logo.png (never redrawn). */
function logo_url(): ?string
{
    foreach (['asf-logo.png', 'asf-logo.webp', 'asf-logo.jpg'] as $f) {
        if (is_file(App::publicDir() . '/assets/img/' . $f)) {
            return asset('img/' . $f);
        }
    }
    return null;
}

/** Inline SVG icon set (decorative; aria-hidden). */
function icon(string $name): string
{
    $p = [
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'clip'   => '<path d="M9 12h6M9 16h6M9 8h2M6 3h9l4 4v14H6z"/>',
        'info'   => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'check'  => '<path d="M5 12l5 5 9-10"/>',
        'moon'   => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
        'sun'    => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'trash'  => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'logout' => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    ][$name] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

function admin_flash(string $msg): void
{
    $_SESSION['admin_flash'] = $msg;
}

function admin_error(string $msg): void
{
    $_SESSION['admin_error'] = $msg;
}

function admin_view(string $view, array $data = [], int $status = 200): \Hof\Core\Response
{
    return \Hof\Core\Response::html(\Hof\Core\View::render('admin/' . $view, $data + ['noindex' => true], 'layouts/admin'), $status);
}
