<?php
// app/Mailer.php
// Classe simple pour envoyer les e-mails du projet.
// Niveau 3 - Etape 1 (Andhy) / utilisé par Midera pour la vérification.

class Mailer
{
    // Lit une valeur dans le fichier .env (sans librairie externe).
    // On évite de mettre les secrets dans le code source.
    private static function env(string $key, string $default = ''): string
    {
        static $values = null;

        if ($values === null) {
            $values = [];
            $envPath = __DIR__ . '/../.env'; // fichier .env à la racine du projet
            if (is_file($envPath)) {
                $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue; // on ignore les commentaires
                    }
                    $parts = explode('=', $line, 2); // "CLE=valeur"
                    if (count($parts) === 2) {
                        $values[trim($parts[0])] = trim($parts[1]);
                    }
                }
            }
        }

        return $values[$key] ?? $default;
    }

    // Envoie un e-mail.
    // En mode "log" (développement), on écrit le message complet dans var/mails.log.
    // Comme ça on peut tester sans serveur SMTP réel.
    public static function send(string $to, string $subject, string $body): bool
    {
        $mode = self::env('MAIL_MODE', 'log');

        if ($mode === 'smtp') {
            // Mode SMTP (optionnel) : utilise PHPMailer si disponible et configuré.
            // Les identifiants SMTP viennent du .env (pas dans le code).
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host = self::env('SMTP_HOST');
                $mail->Port = (int) self::env('SMTP_PORT', '587');
                $mail->SMTPAuth = true;
                $mail->Username = self::env('SMTP_USER');
                $mail->Password = self::env('SMTP_PASS', self::env('SMTP_PASSWORD', ''));
                $from = self::env('SMTP_FROM', self::env('MAIL_FROM', 'no-reply@taxi-brousse.local'));
                $mail->setFrom($from, self::env('SMTP_FROM_NAME', 'Taxi Brousse'));
                $mail->addAddress($to);
                $mail->Subject = $subject;
                $mail->Body = $body;
                $mail->send();
                return true;
            }
            // Si PHPMailer n'est pas installé, on retombe en mode log.
        }

        // Mode développement : on simule l'envoi en écrivant dans un fichier log.
        $dir = __DIR__ . '/../var';
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $entry = "==============================\n";
        $entry .= 'Date: ' . date('Y-m-d H:i:s') . "\n";
        $entry .= 'To: ' . $to . "\n";
        $entry .= 'Subject: ' . $subject . "\n";
        $entry .= "Body:\n" . $body . "\n";
        $entry .= "==============================\n\n";

        file_put_contents($dir . '/mails.log', $entry, FILE_APPEND);
        return true;
    }

    // Construit une URL absolue à partir du chemin (ex: /verification-email?token=...)
    public static function appUrl(string $path): string
    {
        $base = rtrim(self::env('APP_URL', 'http://localhost:8000'), '/');
        return $base . $path;
    }
}
