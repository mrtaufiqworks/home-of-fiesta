<?php
declare(strict_types=1);

namespace Hof\Controllers;

use Hof\Core\Audit;
use Hof\Core\Auth;
use Hof\Core\Db;
use Hof\Core\HttpException;
use Hof\Core\RateLimiter;
use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\View;
use Hof\Services\Options;
use Hof\Services\PdfService;
use Hof\Services\Period;
use Hof\Services\ProfileService;
use Hof\Services\Settings;

final class ProfilingController
{
    public function landing(Request $req): Response
    {
        return Response::html(View::render('profiling/landing', [
            'title'    => 'ASF2027 — Pengemukaan Profil Pasukan',
            'state'    => Period::state(),
            'openAt'   => Period::openAt(),
            'closeAt'  => Period::closeAt(),
            'loggedIn' => Auth::captain() !== null,
            'contactEmail' => Settings::get('contact_email', ''),
            'contactPhone' => Settings::get('contact_phone', ''),
        ]));
    }

    public function form(Request $req): Response
    {
        $user = Auth::requireCaptain();
        $p = ProfileService::ownedBy((int) $user['id']);
        if ($p === null) {
            if (!Period::isOpen()) {
                return Response::html(View::render('profiling/closed', [
                    'title' => 'Tempoh Pengemukaan',
                    'state' => Period::state(),
                    'openAt' => Period::openAt(),
                    'closeAt' => Period::closeAt(),
                ]));
            }
            $p = ProfileService::ensureDraft($user);
        }
        try {
            $scope = ProfileService::editScope($p);
        } catch (\Hof\Core\HttpException) {
            return Response::redirect('/asf2027/profiling/profil');
        }
        $correction = $scope !== null ? \Hof\Services\CorrectionService::open((int) $p['id']) : null;
        $schools = Db::all('SELECT id, name, school_type AS t, state AS s FROM schools WHERE is_active = 1 ORDER BY name');
        return Response::html(View::render('profiling/form', [
            'title'   => 'Borang Profil Pasukan',
            'data'    => ProfileService::formData($p),
            'email'   => $user['email'],
            'schools' => $schools,
            'closeAt' => $correction ? new \DateTimeImmutable($correction['deadline'], new \DateTimeZone('UTC')) : (Period::extensionUntil((int) $p['id']) ?? Period::closeAt()),
            'editable' => $scope,
            'correction' => $correction ? ['message' => $correction['message'], 'labels' => \Hof\Services\CorrectionService::labels($scope)] : null,
            'tournamentDates' => Settings::get('tournament_dates', '11 dan 12 September 2027'),
            'yearNow' => Options::currentYearMY(),
            'scripts' => ['form.js'],
            'noindex' => true,
        ]));
    }

    public function view(Request $req): Response
    {
        $user = Auth::requireCaptain();
        $p = ProfileService::ownedBy((int) $user['id']);
        if (!$p) {
            return Response::redirect('/asf2027/profiling/borang');
        }
        $snap = (int) $p['current_version'] > 0 ? ProfileService::currentSnapshot($p) : null;
        $correction = $p['status'] === 'amending' ? \Hof\Services\CorrectionService::open((int) $p['id']) : null;
        $amendment = (int) $p['current_version'] > 0 ? \Hof\Services\AmendmentService::latestFor((int) $p['id']) : null;
        $flash = $_SESSION['captain_flash'] ?? null;
        unset($_SESSION['captain_flash']);
        return Response::html(View::render('profiling/view', [
            'amendment' => $amendment,
            'flash'     => $flash,
            'title'   => 'Profil Pasukan',
            'p'       => $p,
            'snap'    => $snap,
            'canEdit' => $p['status'] === 'draft' && Period::canEdit((int) $p['id']),
            'correction' => $correction,
        ]));
    }

    /** Captain asks the secretariat to reopen selected sections of a submitted profile. */
    public function requestAmendment(Request $req): Response
    {
        $user = Auth::requireCaptain();
        $p = ProfileService::requireOwned((int) $user['id']);
        try {
            RateLimiter::enforce('amend|' . $user['id'], 5, 86400, 'Had permohonan harian telah dicapai. Sila cuba esok.');
            \Hof\Services\AmendmentService::submit($p, $req->postArray('fields'), (string) $req->input('reason', ''));
            $_SESSION['captain_flash'] = ['ok', 'Permohonan pindaan telah dihantar. Anda akan dimaklumkan melalui e-mel selepas urus setia membuat keputusan.'];
        } catch (HttpException $e) {
            $_SESSION['captain_flash'] = ['err', $e->getMessage()];
        }
        return Response::redirect('/asf2027/profiling/profil#pindaan');
    }

    public function withdrawAmendment(Request $req): Response
    {
        $user = Auth::requireCaptain();
        $p = ProfileService::requireOwned((int) $user['id']);
        \Hof\Services\AmendmentService::withdraw($p);
        $_SESSION['captain_flash'] = ['ok', 'Permohonan pindaan telah ditarik balik.'];
        return Response::redirect('/asf2027/profiling/profil#pindaan');
    }

    public function done(Request $req): Response
    {
        $user = Auth::requireCaptain();
        $p = ProfileService::requireOwned((int) $user['id']);
        if ((int) $p['current_version'] === 0) {
            return Response::redirect('/asf2027/profiling/borang');
        }
        return Response::html(View::render('profiling/done', [
            'title' => 'Profil Berjaya Dikemukakan',
            'p'     => $p,
        ]));
    }

    public function pdf(Request $req): Response
    {
        $user = Auth::requireCaptain();
        RateLimiter::enforce('dl|' . $user['id'], 30, 600);
        $p = ProfileService::requireOwned((int) $user['id']);
        $snap = ProfileService::currentSnapshot($p);
        if (!$snap) {
            throw new HttpException(404, 'Profil belum dikemukakan.');
        }
        Audit::log('profile.pdf_download', 'profile', $p['id']);
        $bytes = PdfService::profile($snap, $p['status'], false);
        return new Response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $snap['meta']['reference_no'] . '.pdf"',
        ]);
    }
}
