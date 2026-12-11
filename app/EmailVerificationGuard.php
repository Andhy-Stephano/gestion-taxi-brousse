<?php
// app/EmailVerificationGuard.php
// Niveau 3 - Etape 2 : controle centralise de la verification de l'e-mail.
// L'utilisateur connecte peut consulter, mais ne peut pas creer/modifier
// une reservation tant que son adresse n'est pas verifiee.

function current_user_is_verified(PDO $pdo): bool
{
    $user = $_SESSION['user'] ?? null;
    if (!$user) {
        return false;
    }

    // On relit la valeur en base (source de verite) au lieu de faire confiance a la session.
    $stmt = $pdo->prepare("SELECT email_verified_at FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => (int) $user['id']]);
    $row = $stmt->fetch();

    return $row && !empty($row['email_verified_at']);
}

// A appeler au debut des routes qui creent/modifient une reservation.
function require_verified_email(): void
{
    if (!is_logged_in()) {
        require_login();
        return;
    }

    $pdo = Database::getConnection();
    if (!current_user_is_verified($pdo)) {
        http_response_code(403);
        Flight::render('verify_email_required.php', [
            'title' => 'Verification e-mail requise'
        ]);
        exit;
    }
}
