<?php
// database/init.php
// Recree la base SQLite a partir de schema.sql puis seed.sql.
// Usage (PowerShell) : php database/init.php

$dbPath = __DIR__ . '/taxi_brousse.sqlite';

if (file_exists($dbPath)) {
    unlink($dbPath);
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach (['schema.sql', 'seed.sql'] as $file) {
    $sql = file_get_contents(__DIR__ . '/' . $file);
    if ($sql === false) {
        fwrite(STDERR, "Fichier introuvable : $file\n");
        exit(1);
    }
    $pdo->exec($sql);
    echo "OK : $file\n";
}

echo "Base recreee : " . $dbPath . "\n";
