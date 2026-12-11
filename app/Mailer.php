<?php
// app/Mailer.php
// Envoi d'e-mail simplifie.
// - En developpement (MAIL_MODE=log) : on ecrit le message complet dans var/mails.log.
// - En production (MAIL_MODE=smtp) : on utilise PHPMailer si la bibliotheque est installee.

class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $mode = strtolower((string) env('MAIL_MODE', 'log'));

        if ($mode === 'smtp') {
            return self::sendSmtp($to, $subject, $body);
        }

        return self::sendToLog($to, $subject, $body);
    }

    // Mode developpement : le "message" est ecrit dans var/mails.log.
    private static function sendToLog(string $to, string $subject, string $body): bool
    {
        $dir = __DIR__ . '/../var';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $from = (string) env('MAIL_FROM', 'no-reply@taxi-brousse.local');

        $entry = "===== " . date('Y-m-d H:i:s') . " =====\n";
        $entry .= "From: " . $from . "\n";
        $entry .= "To: " . $to . "\n";
        $entry .= "Subject: " . $subject . "\n\n";
        $entry .= $body . "\n\n";

        return file_put_contents($dir . '/mails.log', $entry, FILE_APPEND | LOCK_EX) !== false;
    }

    // Mode production : SMTP via PHPMailer (si installe via composer).
    private static function sendSmtp(string $to, string $subject, string $body): bool
    {
        // Si PHPMailer n'est pas installe, on ne casse pas l'application :
        // on retombe sur le fichier de log.
        $mailClass = 'PHPMailer\\PHPMailer\\PHPMailer';
        if (!class_exists($mailClass)) {
            return self::sendToLog($to, $subject, $body);
        }

        try {
            $mail = new $mailClass(true);
            $mail->isSMTP();
            $mail->Host = (string) env('SMTP_HOST', 'localhost');
            $mail->Port = (int) env('SMTP_PORT', '587');
            $mail->SMTPAuth = env('SMTP_USER') !== null;
            $mail->Username = (string) env('SMTP_USER', '');
            $mail->Password = (string) env('SMTP_PASSWORD', '');

            $secure = (string) env('SMTP_SECURE', 'tls');
            if ($secure !== '') {
                $mail->SMTPSecure = $secure;
            }

            $mail->CharSet = 'UTF-8';
            $mail->setFrom((string) env('MAIL_FROM', 'no-reply@taxi-brousse.local'), 'Taxi-brousse');
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;

            return $mail->send();
        } catch (Throwable $e) {
            // En cas d'erreur SMTP, on garde une trace dans le fichier de log.
            return self::sendToLog($to, $subject, $body);
        }
    }
}
