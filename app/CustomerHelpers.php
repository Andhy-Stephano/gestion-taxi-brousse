<?php
// app/CustomerHelpers.php
// Fonctions utilitaires pour les formulaires passager (Midera).

// Crée un token de formulaire et le stocke en session.
function create_form_token(): string
{
    // random_bytes(32) génère 32 octets aléatoires.
    // bin2hex(...) convertit ces octets en texte (hexadécimal).
    $token = bin2hex(random_bytes(32));
    $_SESSION['form_token'] = $token;
    return $token;
}

// Vérifie le token envoyé par le formulaire.
function check_form_token(string $token): bool
{
    $sessionToken = $_SESSION['form_token'] ?? '';

    // Si un des deux est vide, le token est invalide.
    if ($token === '' || $sessionToken === '') {
        return false;
    }

    // hash_equals compare deux chaînes de manière sûre.
    $isValid = hash_equals($sessionToken, $token);

    // On supprime le token après vérification (anti double envoi).
    unset($_SESSION['form_token']);

    return $isValid;
}

// Valide les données du passager. Retourne un tableau d'erreurs.
function validate_customer_input(array $data): array
{
    $errors = [];

    $firstName = trim($data['first_name'] ?? '');
    $lastName = trim($data['last_name'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $email = trim($data['email'] ?? '');

    if ($firstName === '') {
        $errors[] = "Le prénom est obligatoire.";
    }

    if ($lastName === '') {
        $errors[] = "Le nom est obligatoire.";
    }

    if ($phone === '') {
        $errors[] = "Le téléphone est obligatoire.";
    } elseif (!preg_match('/^03[0-9]{8}$/', $phone)) {
        // preg_match vérifie si le texte correspond au format attendu.
        // ^ début, 03 fixe, [0-9]{8} = 8 chiffres, $ fin.
        $errors[] = "Le téléphone doit être un numéro malgache valide (exemple : 0341200001).";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // filter_var avec FILTER_VALIDATE_EMAIL vérifie le format email.
        $errors[] = "L'adresse email n'est pas valide.";
    }

    return $errors;
}
