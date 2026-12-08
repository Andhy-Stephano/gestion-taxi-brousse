<?php
// app/Flash.php
// Fonctions simples pour les messages flash (stockes en session).

function set_flash(string $type, string $message): void
{
    // On enregistre le message en session pour l'afficher apres une redirection.
    $_SESSION['flash'] = [
        'type' => $type,      // "success" ou "error"
        'message' => $message // texte a afficher
    ];
}

function get_flash(): ?array
{
    // S'il n'y a pas de message flash, on renvoie null.
    if (empty($_SESSION['flash'])) {
        return null;
    }

    // On recupere le message.
    $flash = $_SESSION['flash'];
    // On le supprime de la session pour ne pas l'afficher plusieurs fois.
    unset($_SESSION['flash']);
    return $flash;
}
