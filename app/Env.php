<?php
// app/Env.php
// Petit lecteur de fichier .env (aucune dependance externe).
// Objectif : ne jamais mettre de secrets (mot de passe SMTP) dans le code.

class Env
{
    // Charge le fichier .env s'il existe. Sinon on garde les valeurs par defaut.
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            // Ligne vide ou commentaire : on ignore.
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // Format attendu : CLE=valeur
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));
            $value = trim($value, "\"'");

            // On n'ecrase pas une variable deja definie par l'environnement.
            if ($key !== '' && getenv($key) === false) {
                putenv($key . '=' . $value);
                $_ENV[$key] = $value;
            }
        }
    }
}

// Retourne la valeur d'une variable d'environnement, ou la valeur par defaut.
function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}
