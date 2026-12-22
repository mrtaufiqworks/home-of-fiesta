<?php
declare(strict_types=1);

namespace Hof\Controllers;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Clock;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\RateLimiter;
use Hof\Core\Session;
use Hof\Core\Turnstile;
use Hof\Core\View;
use Hof\Services\OtpService;

/** Passwordless captain authentication (email OTP). Responses are generic to prevent enumeration. */
final class AuthController
{
    private const GENERIC = 'Jika alamat e-mel sah, kod pengesahan akan dihantar dalam masa beberapa minit.';

    public function showEmail(Request $req): Response
    {
        if (Auth::captain()) {
            return Response::redirect('/asf2027/profiling/borang');
        }
        return Response::html(View::render('profiling/login', [
            'title' => 'Pengesahan E-mel',
            'error' => Session::pull('flash_error'),
            'timeout' => Session::pull('flash_timeout'),
        ]));
    }

    public function requestOtp(Request $req): Response
    {
        $email = OtpService::normaliseEmail((string) $req->input('email', ''));
        $render = fn (string $err) => Response::html(View::render('profiling/login', ['title' => 'Pengesahan E-mel', 'error' => $err, 'email' => $email]), 422);

        if (!OtpService::validEmail($email)) {
            return $render('Sila masukkan alamat e-mel yang sah.');
        }
        RateLimiter::enforce('otp_req_ip|' . $req->ip(), 10, 900);
        $tv = Turnstile::verify($req->input('cf-turnstile-response'), 'otp_request', $req->ip());
        if ($tv !== true) {
            return $render(Turnstile::message((string) $tv));
        }
        $bidx = Crypto::blindIndex($email, 'email');
        // Per-email limit: silently stop sending (no disclosure) to prevent email bombing.
        $allowed = RateLimiter::hit('otp_req_email|' . $bidx, 5, 3600);
        if ($allowed) {
            $c = OtpService::issue($email, 'login', null, $req->ipHash());
            Session::set('otp_challenge', $c['id']);
        } else {
            Audit::security('otp_email_throttled', 'low');
            Session::set('otp_challenge', Crypto::uuid()); // indistinguishable flow
        }
        Session::set('otp_hint', mask_email($email));
        Session::set('otp_flash', self::GENERIC);
        Audit::log('auth.otp_requested', null, null, $allowed ? 'success' : 'throttled');
        return Response::redirect('/asf2027/profiling/sahkan');
    }

    public function showVerify(Request $req): Response
    {
        if (!Session::get('otp_challenge')) {
            return Response::redirect('/asf2027/profiling/masuk');
        }
        return Response::html(View::render('profiling/verify', [
            'title' => 'Masukkan Kod',
            'hint'  => Session::get('otp_hint'),
            'flash' => Session::pull('otp_flash'),
            'error' => Session::pull('flash_error'),
        ]));
    }

    public function verify(Request $req): Response
    {
        RateLimiter::enforce('otp_verify_ip|' . $req->ip(), 30, 900);
        $challenge = (string) Session::get('otp_challenge', '');
        $code = preg_replace('/\D/', '', (string) $req->input('code', ''));
        $res = OtpService::verify($challenge, (string) $code, 'login');
        if (!$res['ok']) {
            Audit::log('auth.otp_failed', null, null, 'failure', ['reason' => $res['reason']]);
            $msg = match ($res['reason']) {
                'mismatch' => 'Kod tidak tepat.' . (($res['remaining'] ?? 0) > 0 ? ' Baki cubaan: ' . $res['remaining'] . '.' : ' Sila minta kod baharu.'),
                default    => 'Kod telah tamat tempoh atau tidak sah. Sila minta kod baharu.',
            };
            Session::set('flash_error', $msg);
            return Response::redirect('/asf2027/profiling/sahkan');
        }
        $user = OtpService::findOrCreateUser($res['email']);
        if ($user['status'] !== 'active') {
            Session::set('flash_error', 'Akaun ini tidak aktif. Sila hubungi penganjur.');
            return Response::redirect('/asf2027/profiling/masuk');
        }
        unset($_SESSION['otp_challenge'], $_SESSION['otp_hint']);
        Session::login('captain', (int) $user['id']);
        Db::run('UPDATE users SET last_login_at = ? WHERE id = ?', [Clock::nowString(), $user['id']]);
        Audit::log('auth.captain_login', 'user', $user['id']);
        return Response::redirect('/asf2027/profiling/borang');
    }

    public function resend(Request $req): Response
    {
        RateLimiter::enforce('otp_resend_ip|' . $req->ip(), 6, 900);
        $challenge = (string) Session::get('otp_challenge', '');
        $row = preg_match('/^[0-9a-f-]{36}$/', $challenge)
            ? Db::one('SELECT email_enc, email_bidx FROM email_verifications WHERE id = ?', [$challenge])
            : null;
        if ($row && RateLimiter::hit('otp_req_email|' . $row['email_bidx'], 5, 3600)) {
            $email = (string) Crypto::decrypt($row['email_enc'], 'ev.email');
            $c = OtpService::issue($email, 'login', null, $req->ipHash());
            Session::set('otp_challenge', $c['id']);
            Session::set('otp_flash', $c['sent'] ? 'Kod baharu telah dihantar.' : 'Sila tunggu sekurang-kurangnya 60 saat sebelum meminta kod baharu.');
        } else {
            Session::set('otp_flash', self::GENERIC);
        }
        return Response::redirect('/asf2027/profiling/sahkan');
    }

    public function logout(Request $req): Response
    {
        if (Auth::captain()) {
            Audit::log('auth.captain_logout', 'user', $_SESSION['captain']['id']);
        }
        Session::logout('captain');
        return Response::redirect('/asf2027/profiling');
    }
}
