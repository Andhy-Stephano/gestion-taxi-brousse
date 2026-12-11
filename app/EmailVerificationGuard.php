<?php
// app/EmailVerificationGuard.php
// Contrôle centralisé : un utilisateur connecté mais non vérifié peut consulter,
// mais ne peut pas créer ni modifier de réservation.
// Niveau 3 - Etape 2 (Midera)

function current_user_is_verified(PDO $pdo): bool
{
    $user = $_SESSION['user'] ?? null;
    if (!$user) {
        return false;
    }

    // On relit la valeur en base (source de vérité) pour éviter un ancien état en session.
    $stmt = $pdo->prepare("SELECT email_verified_at FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $user['id']]);
    $row = $stmt->fetch();

    return $row && !empty($row['email_verified_at']);
}

// À appeler au début des routes qui créent/modifient une réservation.
// Un seul endroit à réutiliser = contrôle cohérent (pas oublié sur une route).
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
            'title' => 'Vérification e-mail requise'
        ]);
        exit;
    }
}
