<?php
declare(strict_types=1);

/**
 * Creates a consistent, compacted copy of the SQLite database (safe while the
 * site is running) and keeps the most recent backups.
 *
 *   php bin/backup-db.php                 # writes to storage/backups/
 *   php bin/backup-db.php --keep=30       # retain 30 backups (default 14)
 *   php bin/backup-db.php --dir=/srv/bak  # custom destination
 *
 * Cron example (daily at 02:30):
 *   30 2 * * * cd /var/www/growmarr && php bin/backup-db.php >> storage/logs/backup.log 2>&1
 */
require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

if (uses_turso()) {
    fwrite(STDOUT, "This site uses Turso. Turso keeps automatic point-in-time backups; to export a copy run:\n"
        . "  turso db shell <database-name> .dump > growmarr-backup.sql\n");
    exit(0);
}

$options = getopt('', ['keep::', 'dir::']);
$keep = max(1, (int) ($options['keep'] ?? 14));
$dir = project_path((string) ($options['dir'] ?? 'storage/backups'));

if (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir)) {
    fwrite(STDERR, "Could not create backup directory: {$dir}\n");
    exit(1);
}

$target = $dir . '/growmarr-' . gmdate('Ymd-His') . '.sqlite';
$statement = db()->prepare('VACUUM INTO :target');
$statement->execute(['target' => $target]);
chmod($target, 0640);

$check = new PDO('sqlite:' . $target);
$integrity = $check->query('PRAGMA integrity_check')->fetchColumn();
$check = null;
if ($integrity !== 'ok') {
    fwrite(STDERR, "Backup failed integrity check: {$target}\n");
    exit(1);
}

$backups = glob($dir . '/growmarr-*.sqlite') ?: [];
rsort($backups);
foreach (array_slice($backups, $keep) as $old) {
    unlink($old);
}

fwrite(STDOUT, sprintf("Backup written: %s (%s KB)\n", $target, number_format(filesize($target) / 1024, 1)));
