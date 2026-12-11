<?php
// app/CustomerHelpers.php
// Fonctions utilitaires pour les formulaires passager.

// Cree un token de formulaire et le stocke en session (protection double envoi).
function create_form_token(string $key = 'form_token'): string
{
    // random_bytes(32) genere 32 octets aleatoires, bin2hex les convertit en texte.
    $token = bin2hex(random_bytes(32));
    $_SESSION[$key] = $token;
    return $token;
}

// Verifie le token envoye par le formulaire.
function check_form_token(string $token, string $key = 'form_token'): bool
{
    $sessionToken = $_SESSION[$key] ?? '';

    if ($token === '' || $sessionToken === '') {
        return false;
    }

    // hash_equals compare deux chaines de maniere sure (evite les attaques de timing).
    $isValid = hash_equals($sessionToken, $token);

    // On supprime le token apres verification (anti double envoi).
    unset($_SESSION[$key]);

    return $isValid;
}

// Valide les donnees du passager.
// Retourne un tableau associatif : champ => message d'erreur (vide si tout est bon).
function validate_customer_input(array $data): array
{
    $errors = [];

    $firstName = trim($data['first_name'] ?? '');
    $lastName = trim($data['last_name'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $email = trim($data['email'] ?? '');

    if ($firstName === '') {
        $errors['first_name'] = "Le prenom est obligatoire.";
    }

    if ($lastName === '') {
        $errors['last_name'] = "Le nom est obligatoire.";
    }

    if ($phone === '') {
        $errors['phone'] = "Le telephone est obligatoire.";
    } elseif (!preg_match('/^03[0-9]{8}$/', $phone)) {
        // ^ debut, 03 fixe, [0-9]{8} = 8 chiffres, $ fin.
        $errors['phone'] = "Le telephone doit etre un numero malgache valide (exemple : 0341200001).";
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // filter_var + FILTER_VALIDATE_EMAIL verifie le format email.
        $errors['email'] = "L'adresse email n'est pas valide.";
    }

    return $errors;
}
