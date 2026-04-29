<?php

declare(strict_types=1);

namespace Maya;

/**
 * Runs pending SQL migration files against the SQLite database.
 *
 * Usage:  php migrate.php
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';

$db         = Database::getInstance();

// Bootstrap: create schema_migrations table if it doesn't exist yet
$db->getPdo()->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version    TEXT PRIMARY KEY,
        applied_at TEXT NOT NULL DEFAULT (strftime(\'%Y-%m-%dT%H:%M:%fZ\',\'now\'))
    )'
);

$migrations = glob(__DIR__ . '/migrations/*.sql');
sort($migrations);

foreach ($migrations as $file) {
    $version = basename($file, '.sql');

    $existing = $db->fetchOne(
        'SELECT version FROM schema_migrations WHERE version = ?',
        [$version]
    );

    if ($existing !== null) {
        echo "Skipping $version (already applied)\n";
        continue;
    }

    echo "Applying $version ... ";
    $sql = file_get_contents($file);

    // SQLite PDO exec() runs multiple statements separated by semicolons
    $db->getPdo()->exec($sql);

    // The migration file itself inserts into schema_migrations,
    // but guard here in case it doesn't.
    $db->execute(
        'INSERT OR IGNORE INTO schema_migrations (version) VALUES (?)',
        [$version]
    );

    echo "OK\n";
}

echo "Done.\n";
