<?php

declare(strict_types=1);

$files = glob(dirname(__DIR__) . '/migrations/[0-9]*-*.sql');
if ($files === false || $files === []) {
    throw new RuntimeException('Nie znaleziono migracji do eksportu.');
}

$readSql = static function (string $path): string {
    $sql = file_get_contents($path);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('Nie można odczytać SQL: ' . $path);
    }
    return str_replace("\r\n", "\n", $sql);
};

$parts = [
    '\set ON_ERROR_STOP on',
    "SET TIME ZONE 'Europe/Warsaw';\nSET client_encoding TO 'UTF8';",
    <<<'SQL'
    CREATE TABLE schema_migrations (
        version VARCHAR(255) PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        executed_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    SQL,
];

natsort($files);
foreach ($files as $file) {
    $sql = $readSql($file);
    $version = str_replace("'", "''", basename($file));
    $checksum = hash('sha256', $sql);
    $parts[] = "BEGIN;\n" . rtrim($sql) . "\n"
        . "INSERT INTO schema_migrations (version, checksum) VALUES ('$version', '$checksum');\nCOMMIT;";
}
$parts[] = rtrim($readSql(__DIR__ . '/seed.sql'));
fwrite(STDOUT, implode("\n\n", $parts) . "\n");
