<?php
declare(strict_types=1);

use Hof\Controllers\Admin\AdminAuthController as AA;
use Hof\Controllers\Admin\AmendmentController as AAm;
use Hof\Controllers\Admin\DashboardController as AD;
use Hof\Controllers\Admin\EmailController as AE;
use Hof\Controllers\Admin\MailTestController as AMT;
use Hof\Controllers\Admin\MailLogController as AML;
use Hof\Controllers\Admin\ProfileAdminController as AP;
use Hof\Controllers\Admin\AssessmentController as AAs;
use Hof\Controllers\Admin\ReportController as AR;
use Hof\Controllers\Admin\SystemController as ASys;
use Hof\Controllers\ApiController as Api;
use Hof\Controllers\AuthController as Auth;
use Hof\Controllers\FileController as F;
use Hof\Controllers\HomeController as Home;
use Hof\Controllers\ProfilingController as P;

$U = '[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}';

// [method, path regex, handler, options]
return [
    // ---------------- Public
    ['GET',  '/',                                  [Home::class, 'index'],   ['session' => false]],
    ['GET',  '/privasi',                           [Home::class, 'privacy'], ['session' => false]],
    ['GET',  '/asf2027/profiling',                 [P::class, 'landing'],    []],
    ['GET',  '/asf2027/profiling/masuk',           [Auth::class, 'showEmail'], []],
    ['POST', '/asf2027/profiling/masuk',           [Auth::class, 'requestOtp'], []],
    ['GET',  '/asf2027/profiling/sahkan',          [Auth::class, 'showVerify'], []],
    ['POST', '/asf2027/profiling/sahkan',          [Auth::class, 'verify'], []],
    ['POST', '/asf2027/profiling/hantar-semula',   [Auth::class, 'resend'], []],
    ['POST', '/asf2027/profiling/log-keluar',      [Auth::class, 'logout'], []],

    // ---------------- Captain (authenticated)
    ['GET',  '/asf2027/profiling/borang',          [P::class, 'form'],  ['auth' => 'captain']],
    ['GET',  '/asf2027/profiling/profil',          [P::class, 'view'],  ['auth' => 'captain']],
    ['GET',  '/asf2027/profiling/selesai',         [P::class, 'done'],  ['auth' => 'captain']],
    ['GET',  '/asf2027/profiling/profil\.pdf',     [P::class, 'pdf'],   ['auth' => 'captain']],
    ['POST', '/asf2027/profiling/pindaan',         [P::class, 'requestAmendment'], ['auth' => 'captain']],
    ['POST', '/asf2027/profiling/pindaan/tarik',   [P::class, 'withdrawAmendment'], ['auth' => 'captain']],
    ['POST', '/api/profil/simpan',                 [Api::class, 'save'], ['auth' => 'captain']],
    ['POST', '/api/profil/hantar',                 [Api::class, 'submit'], ['auth' => 'captain']],
    ['POST', '/api/profil/pertikaian',             [Api::class, 'dispute'], ['auth' => 'captain']],
    ['POST', '/api/pencapaian/tambah',             [Api::class, 'addAchievement'], ['auth' => 'captain']],
    ['POST', '/api/pencapaian/padam',              [Api::class, 'deleteAchievement'], ['auth' => 'captain']],
    ['POST', '/api/fail/muat-naik',                [Api::class, 'upload'], ['auth' => 'captain']],
    ['POST', '/api/fail/padam',                    [Api::class, 'deleteFile'], ['auth' => 'captain']],
    ['POST', '/api/emel/tukar',                    [Api::class, 'changeEmailRequest'], ['auth' => 'captain']],
    ['POST', '/api/emel/sahkan',                   [Api::class, 'changeEmailVerify'], ['auth' => 'captain']],
    ['GET',  '/fail/(?<id>' . $U . ')',            [F::class, 'show'], []],

    // ---------------- Admin authentication
    ['GET',  '/admin/log-masuk',                   [AA::class, 'showLogin'], []],
    ['POST', '/admin/log-masuk',                   [AA::class, 'login'], []],
    ['GET',  '/admin/mfa',                         [AA::class, 'showMfa'], []],
    ['POST', '/admin/mfa',                         [AA::class, 'mfa'], []],
    ['GET',  '/admin/mfa/daftar',                  [AA::class, 'showEnroll'], []],
    ['POST', '/admin/mfa/daftar',                  [AA::class, 'enroll'], []],
    ['GET',  '/admin/sahkan-semula',               [AA::class, 'showStepUp'], ['auth' => 'admin']],
    ['POST', '/admin/sahkan-semula',               [AA::class, 'stepUp'], ['auth' => 'admin']],
    ['POST', '/admin/log-keluar',                  [AA::class, 'logout'], []],
    ['GET',  '/admin/akaun',                       [AA::class, 'account'], ['auth' => 'admin']],
    ['POST', '/admin/akaun/kata-laluan',           [AA::class, 'changePassword'], ['auth' => 'admin']],
    ['POST', '/admin/akaun/kod-pemulihan',         [AA::class, 'regenerateRecovery'], ['auth' => 'admin']],
    ['GET',  '/admin/persediaan',                  [AA::class, 'showSetup'], []],
    ['POST', '/admin/persediaan',                  [AA::class, 'setup'], []],

    // ---------------- Admin modules
    ['GET',  '/admin',                             [AD::class, 'index'], ['auth' => 'admin']],
    ['GET',  '/admin/profil',                      [AP::class, 'index'], ['auth' => 'admin']],
    ['GET',  '/admin/profil/(?<id>' . $U . ')',    [AP::class, 'show'], ['auth' => 'admin']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/papar-hubungan', [AP::class, 'reveal'], ['auth' => 'admin:pii.reveal']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/status', [AP::class, 'setStatus'], ['auth' => 'admin:profiles.manage']],
    ['GET',  '/admin/pindaan',                     [AAm::class, 'index'], ['auth' => 'admin:profiles.manage']],
    ['GET',  '/admin/pindaan/(?<id>' . $U . ')',   [AAm::class, 'show'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/pindaan/(?<id>' . $U . ')/lulus', [AAm::class, 'approve'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/pindaan/(?<id>' . $U . ')/tolak', [AAm::class, 'reject'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/pembetulan', [AP::class, 'requestCorrection'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/pembetulan/batal', [AP::class, 'cancelCorrection'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/padam', [AP::class, 'delete'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/lanjutan', [AP::class, 'extend'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/tugasan', [AP::class, 'assign'], ['auth' => 'admin:assess.manage']],
    ['POST', '/admin/profil/(?<id>' . $U . ')/nota', [AP::class, 'addNote'], ['auth' => 'admin']],
    ['POST', '/admin/pencapaian/(?<id>' . $U . ')/sahkan', [AP::class, 'verifyAchievement'], ['auth' => 'admin:evidence.verify']],
    ['GET',  '/admin/fail/(?<id>' . $U . ')/pratonton', [AP::class, 'previewFile'], ['auth' => 'admin']],
    ['POST', '/admin/fail/(?<id>' . $U . ')/semakan', [AP::class, 'reviewFile'], ['auth' => 'admin:files.review']],
    ['GET',  '/admin/pautan',                      [AP::class, 'safeLink'], ['auth' => 'admin']],
    ['GET',  '/admin/pertikaian',                  [AP::class, 'disputes'], ['auth' => 'admin:profiles.manage']],
    ['POST', '/admin/pertikaian/(?<n>\d+)',        [AP::class, 'resolveDispute'], ['auth' => 'admin:profiles.manage']],

    ['GET',  '/admin/penilaian',                   [AAs::class, 'index'], ['auth' => 'admin:assess.own']],
    ['GET',  '/admin/penilaian/(?<id>' . $U . ')', [AAs::class, 'form'], ['auth' => 'admin:assess.own']],
    ['POST', '/admin/penilaian/(?<id>' . $U . ')', [AAs::class, 'save'], ['auth' => 'admin:assess.own']],
    ['GET',  '/admin/kriteria',                    [AAs::class, 'criteria'], ['auth' => 'admin:assess.manage']],
    ['POST', '/admin/kriteria',                    [AAs::class, 'saveCriteria'], ['auth' => 'admin:assess.manage']],
    ['GET',  '/admin/kedudukan',                   [AAs::class, 'ranking'], ['auth' => 'admin:ranking.view']],
    ['POST', '/admin/kedudukan/(?<id>' . $U . ')', [AAs::class, 'decide'], ['auth' => 'admin:ranking.manage']],
    ['POST', '/admin/kedudukan/lulus',             [AAs::class, 'approve'], ['auth' => 'admin:ranking.approve']],

    ['GET',  '/admin/laporan',                     [AR::class, 'index'], ['auth' => 'admin:export.basic']],
    ['POST', '/admin/laporan/eksport',             [AR::class, 'export'], ['auth' => 'admin:export.basic']],
    ['GET',  '/admin/laporan/profil/(?<id>' . $U . ')\.pdf', [AR::class, 'profilePdf'], ['auth' => 'admin']],
    ['GET',  '/admin/laporan/penilaian\.pdf',      [AR::class, 'assessmentPdf'], ['auth' => 'admin:ranking.view']],

    ['GET',  '/admin/emel',                        [AE::class, 'index'], ['auth' => 'admin:email.send']],
    ['POST', '/admin/emel/pratonton',              [AE::class, 'preview'], ['auth' => 'admin:email.send']],
    ['POST', '/admin/emel/hantar',                 [AE::class, 'send'], ['auth' => 'admin:email.send']],
    ['POST', '/admin/emel/proses',                 [AE::class, 'process'], ['auth' => 'admin:email.send']],

    ['GET',  '/admin/log-emel',                    [AML::class, 'index'], ['auth' => 'admin:email.send']],
    ['GET',  '/admin/log-emel/(?<n>\d+)',         [AML::class, 'show'], ['auth' => 'admin:email.send']],
    ['GET',  '/admin/log-emel/(?<n>\d+)/kandungan', [AML::class, 'content'], ['auth' => 'admin:email.send']],
    ['POST', '/admin/log-emel/(?<n>\d+)/hantar-semula', [AML::class, 'resend'], ['auth' => 'admin:email.send']],
    ['GET',  '/admin/uji-emel',                    [AMT::class, 'index'], ['auth' => 'admin:settings.manage']],
    ['POST', '/admin/uji-emel',                    [AMT::class, 'send'], ['auth' => 'admin:settings.manage']],
    ['POST', '/admin/uji-emel/cuba-semula',        [AMT::class, 'retry'], ['auth' => 'admin:settings.manage']],

    ['GET',  '/admin/sekolah',                     [ASys::class, 'schools'], ['auth' => 'admin:schools.manage']],
    ['POST', '/admin/sekolah',                     [ASys::class, 'saveSchool'], ['auth' => 'admin:schools.manage']],
    ['POST', '/admin/sekolah/import',              [ASys::class, 'importSchools'], ['auth' => 'admin:schools.manage']],
    ['GET',  '/admin/tetapan',                     [ASys::class, 'settings'], ['auth' => 'admin:settings.manage']],
    ['POST', '/admin/tetapan',                     [ASys::class, 'saveSettings'], ['auth' => 'admin:settings.manage']],
    ['GET',  '/admin/pengguna',                    [ASys::class, 'users'], ['auth' => 'admin:users.manage']],
    ['POST', '/admin/pengguna',                    [ASys::class, 'saveUser'], ['auth' => 'admin:users.manage']],
    ['GET',  '/admin/audit',                       [ASys::class, 'audit'], ['auth' => 'admin:audit.view']],
    ['GET',  '/admin/keselamatan',                 [ASys::class, 'security'], ['auth' => 'admin:security.view']],
];
