<?php
declare(strict_types=1);
/**
 * ZZ: akaun DEMO untuk localhost (dijalankan oleh ..\..\zz_setup.bat selepas bin/migrate.php).
 * Kata laluan sementara dipaparkan sekali & disimpan dalam zz_LOGIN-INFO.txt (data dummy sahaja).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../bootstrap.php';

use Hof\Services\AdminService;

$out = ["HOME OF FIESTA - akaun DEMO (localhost, data dummy)", "Laman awam : http://localhost/zz_hof/homeoffiesta.my/", "Admin      : http://localhost/zz_hof/homeoffiesta.my/admin", ""];
foreach ([['superadmin_demo', 'super_admin', 'Super Admin Demo'], ['admin_demo', 'admin', 'Admin Demo'], ['penilai_demo', 'assessor', 'Penilai Demo']] as [$u, $r, $n]) {
    [$id, $temp] = AdminService::create($u, $r, $n, null);
    $out[] = sprintf('%-16s (%s) kata laluan sementara: %s', $u, $r, $temp);
}
$out[] = '';
$out[] = 'Kali pertama log masuk: tukar kata laluan + daftar MFA (Google/Microsoft Authenticator).';
$out[] = 'Emel (pengesahan Ketua Pasukan dsb.) ditulis dalam hof_app\\storage\\mail_dev';
$info = implode(PHP_EOL, $out) . PHP_EOL;
file_put_contents(dirname(__DIR__, 2) . '/zz_LOGIN-INFO.txt', $info);
echo $info;
