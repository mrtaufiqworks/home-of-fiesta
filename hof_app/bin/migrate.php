<?php
declare(strict_types=1);

/**
 * Reversible migrations.
 *   php bin/migrate.php            apply pending "up" migrations
 *   php bin/migrate.php status     list
 *   php bin/migrate.php down NAME  revert one migration (asks for confirmation; destructive)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../bootstrap.php';

use Hof\Core\Db;

$pdo = Db::pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB');
$dir = HOF_ROOT . '/database/migrations';
$files = glob($dir . '/*.up.sql');
sort($files);
$applied = array_column(Db::all('SELECT version FROM schema_migrations'), 'version');

function statements(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    return array_values(array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', (string) $sql))));
}

$cmd = $argv[1] ?? 'up';
if ($cmd === 'status') {
    foreach ($files as $f) {
        $v = basename($f, '.up.sql');
        echo (in_array($v, $applied, true) ? '[x] ' : '[ ] ') . $v . PHP_EOL;
    }
    exit(0);
}
if ($cmd === 'down') {
    $v = $argv[2] ?? '';
    $file = "$dir/$v.down.sql";
    if (!in_array($v, $applied, true) || !is_file($file)) {
        fwrite(STDERR, "Unknown or not applied: $v\n");
        exit(1);
    }
    echo "This will REVERT $v and may DELETE DATA. Type the migration name to confirm: ";
    if (trim((string) fgets(STDIN)) !== $v) {
        echo "Aborted.\n";
        exit(1);
    }
    foreach (statements((string) file_get_contents($file)) as $s) {
        $pdo->exec($s);
    }
    Db::run('DELETE FROM schema_migrations WHERE version = ?', [$v]);
    echo "Reverted $v\n";
    exit(0);
}

$n = 0;
foreach ($files as $f) {
    $v = basename($f, '.up.sql');
    if (in_array($v, $applied, true)) {
        continue;
    }
    echo "Applying $v ... ";
    foreach (statements((string) file_get_contents($f)) as $s) {
        $pdo->exec($s);
    }
    Db::run('INSERT INTO schema_migrations (version, applied_at) VALUES (?, UTC_TIMESTAMP())', [$v]);
    echo "done\n";
    $n++;
}
echo $n ? "$n migration(s) applied.\n" : "Nothing to migrate.\n";
