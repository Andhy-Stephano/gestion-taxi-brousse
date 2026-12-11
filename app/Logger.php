<?php
// app/Logger.php
// Petit logger simple (Midera - Etape 8) : on garde les détails techniques dans un fichier.

function app_log(string $message): void
{
    $dir = __DIR__ . '/../storage/logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents($dir . '/app.log', $line, FILE_APPEND);
}
