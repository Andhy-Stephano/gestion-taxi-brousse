<?php
// app/AuthHelpers.php
// Fonctions pour l'authentification et les rôles (Midera - Etape 7).

// Retourne l'utilisateur connecté depuis la session, ou null.
function current_user(): ?array
{
    // ?? null : si la clé n'existe pas, on renvoie null.
    return $_SESSION['user'] ?? null;
}

// Vérifie si quelqu'un est connecté.
function is_logged_in(): bool
{
    return current_user() !== null;
}

// Exige d'être connecté. Sinon redirige vers la page de connexion.
function require_login(): void
{
    if (!is_logged_in()) {
        $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '');
        $url = (string)(Flight::request()->url ?? '');
        if (str_starts_with($reqUri, '/api') || str_starts_with($url, '/api')) {
            Reponse::erreur('Authentification requise', 401);
            exit;
        }
        Flight::redirect('/connexion');
        exit; // stoppe le script apres la redirection.
    }
}

// Exige un rôle autorisé. Sinon affiche la page 403.
function require_role(array $allowedRoles): void
{
    // D'abord il faut être connecté.
    require_login();

    $user = current_user();
    $role = $user['role'] ?? '';

    // in_array vérifie si le rôle est dans la liste autorisée.
    // Le 3e paramètre true active la comparaison stricte.
    if (!in_array($role, $allowedRoles, true)) {
        http_response_code(403); // 403 = interdit
        Flight::response()->status(403);
        Flight::render('403.php', ['title' => 'Accès refusé']);
        exit;
    }
}
