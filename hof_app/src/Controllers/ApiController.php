<?php
declare(strict_types=1);

namespace Hof\Controllers;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Crypto;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Services\FileService;
use Hof\Services\OtpService;
use Hof\Services\Period;
use Hof\Services\ProfileService;

/** JSON endpoints for the captain form. Explicit schemas; responses contain only owner data. */
final class ApiController
{
    private ?array $scope = null;

    private function profile(array $user): array
    {
        $p = ProfileService::requireOwned((int) $user['id']);
        $this->scope = ProfileService::editScope($p);
        return $p;
    }

    public function save(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('draft|' . $user['id'], 120, 600);
        $in = $req->json();
        $p = $this->profile($user);
        $rv = (int) ($in['row_version'] ?? 0);
        $data = is_array($in['data'] ?? null) ? $in['data'] : [];
        $newRv = ProfileService::saveDraft($p, (int) $user['id'], $data, $rv);

        $out = ['ok' => true, 'row_version' => $newRv, 'saved_at' => fmt_my(now_utc(), 'g:i A')];
        $step = (int) ($in['validate_step'] ?? 0);
        if ($step >= 1 && $step <= 5) {
            $fresh = ProfileService::formData(Db::one('SELECT * FROM team_profiles WHERE id = ?', [$p['id']]));
            $errors = ProfileService::validate($fresh, [$step]);
            $out['errors'] = (object) $errors;
            $out['valid'] = !$errors;
        }
        $out['status'] = Db::value('SELECT status FROM team_profiles WHERE id = ?', [$p['id']]);
        return Response::json($out);
    }

    public function addAchievement(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('ach|' . $user['id'], 40, 600);
        $p = $this->profile($user);
        ProfileService::requireField($this->scope, 'achievements');
        $id = ProfileService::addAchievement($p);
        Audit::log('achievement.add', 'achievement', $id);
        return Response::json(['ok' => true, 'id' => $id, 'row_version' => (int) Db::value('SELECT row_version FROM team_profiles WHERE id = ?', [$p['id']])]);
    }

    public function deleteAchievement(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('ach|' . $user['id'], 40, 600);
        $p = $this->profile($user);
        ProfileService::requireField($this->scope, 'achievements');
        $id = (string) ($req->json()['id'] ?? '');
        ProfileService::deleteAchievement($p, $id);
        Audit::log('achievement.delete', 'achievement', $id);
        return Response::json(['ok' => true, 'row_version' => (int) Db::value('SELECT row_version FROM team_profiles WHERE id = ?', [$p['id']])]);
    }

    public function upload(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('upload|' . $user['id'], 30, 600);
        RateLimiter::enforce('upload_ip|' . $req->ip(), 60, 600);
        $p = $this->profile($user);
        $kind = (string) $req->input('kind', '');
        ProfileService::requireField($this->scope, \Hof\Services\CorrectionService::UPLOAD_FIELD[$kind] ?? 'none');
        $ach = $req->input('achievement_id');
        $f = FileService::upload($p, (int) $user['id'], $kind, $ach, $_FILES['file'] ?? null);
        $f['url'] = url('fail/' . $f['id']);
        $f['row_version'] = (int) Db::value('SELECT row_version FROM team_profiles WHERE id = ?', [$p['id']]);
        return Response::json(['ok' => true, 'file' => $f]);
    }

    public function deleteFile(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('upload|' . $user['id'], 60, 600);
        $p = $this->profile($user);
        $id = (string) ($req->json()['id'] ?? '');
        $f = Db::one('SELECT * FROM uploaded_files WHERE public_id = ? AND profile_id = ? AND deleted_at IS NULL', [$id, $p['id']]);
        if (!$f) {
            throw new HttpException(404, 'Fail tidak dijumpai.');
        }
        ProfileService::requireField($this->scope, \Hof\Services\CorrectionService::UPLOAD_FIELD[$f['kind']]);
        Db::tx(function () use ($f, $p) {
            FileService::remove($f, (int) $p['current_version'] > 0);
            ProfileService::touch($p);
        });
        return Response::json(['ok' => true, 'row_version' => (int) Db::value('SELECT row_version FROM team_profiles WHERE id = ?', [$p['id']])]);
    }

    public function submit(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('submit|' . $user['id'], 10, 600);
        $in = $req->json();
        $key = (string) ($in['idempotency_key'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{16,64}$/', $key)) {
            throw new HttpException(400, 'Permintaan tidak sah.');
        }
        $decl = array_values(array_unique(array_map('intval', array_filter((array) ($in['declarations'] ?? []), 'is_numeric'))));
        $r = ProfileService::submit((int) $user['id'], $decl, $key);
        return Response::json(['ok' => true, 'reference' => $r['reference'], 'redirect' => url('asf2027/profiling/selesai')]);
    }

    public function dispute(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('dispute|' . $user['id'], 3, 3600);
        $p = ProfileService::requireOwned((int) $user['id']);
        ProfileService::openDispute($p, (string) ($req->json()['message'] ?? ''));
        return Response::json(['ok' => true, 'message' => 'Permohonan semakan telah dihantar kepada penganjur.']);
    }

    public function changeEmailRequest(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('email_change|' . $user['id'], 5, 3600);
        $email = OtpService::normaliseEmail((string) ($req->json()['email'] ?? ''));
        if (!OtpService::validEmail($email)) {
            throw new HttpException(422, 'Alamat e-mel tidak sah.', ['errors' => ['new_email' => 'Alamat e-mel tidak sah.']]);
        }
        if ($email === OtpService::normaliseEmail((string) $user['email'])) {
            throw new HttpException(422, 'Alamat e-mel sama dengan yang sedia ada.');
        }
        $c = OtpService::issue($email, 'change_email', (int) $user['id'], $req->ipHash());
        $_SESSION['email_change'] = $c['id'];
        return Response::json(['ok' => true, 'message' => 'Kod pengesahan telah dihantar ke alamat e-mel baharu.']);
    }

    public function changeEmailVerify(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('email_change_v|' . $user['id'], 15, 900);
        $code = preg_replace('/\D/', '', (string) ($req->json()['code'] ?? ''));
        $res = OtpService::verify((string) ($_SESSION['email_change'] ?? ''), (string) $code, 'change_email');
        if (!$res['ok'] || (int) $res['user_id'] !== (int) $user['id']) {
            throw new HttpException(422, 'Kod tidak tepat atau telah tamat tempoh.');
        }
        $bidx = Crypto::blindIndex($res['email'], 'email');
        try {
            Db::update('users', ['email_bidx' => $bidx, 'email_enc' => Crypto::encrypt($res['email'], 'users.email')], 'id = ?', [$user['id']]);
        } catch (\PDOException $e) {
            if (Db::isDuplicate($e)) {
                throw new HttpException(409, 'Alamat e-mel ini tidak boleh digunakan. Sila hubungi penganjur.');
            }
            throw $e;
        }
        unset($_SESSION['email_change']);
        Audit::log('captain.email_changed', 'user', $user['id']);
        // Invalidate other sessions for this account after a credential change.
        $current = hash('sha256', session_id());
        Db::run("DELETE FROM sessions WHERE user_kind = 'captain' AND user_ref = ? AND id <> ?", [$user['id'], $current]);
        return Response::json(['ok' => true, 'email' => $res['email']]);
    }
}
