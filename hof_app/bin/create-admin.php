<?php
declare(strict_types=1);

/**
 * Create an administrator from the command line (no default credentials are ever shipped).
 *   php bin/create-admin.php <username> <role: super_admin|admin|assessor> "<Display Name>"
 * A strong temporary password is generated and printed ONCE; it must be changed at first login,
 * and TOTP MFA enrolment is mandatory.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../bootstrap.php';

use Hof\Services\AdminService;

[$_, $username, $role, $name] = $argv + [null, null, null, null];
if (!$username || !$role || !$name) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <username> <super_admin|admin|assessor> \"Display Name\"\n");
    exit(1);
}
try {
    [$id, $temp] = AdminService::create($username, $role, $name, null);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
echo "Created admin #$id ($username, $role).\nTemporary password (shown once): $temp\nIt must be changed at first login and MFA must be enrolled.\n";
