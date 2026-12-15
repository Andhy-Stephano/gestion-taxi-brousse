<?php
// api/Reponse.php
// Classe utilitaire pour envoyer des réponses JSON cohérentes.
// Utilisée par les contrôleurs API v1/v2.

class Reponse
{
    // Réponse de succès (200, 201, etc.)
    // $data : données à renvoyer (tableau ou objet)
    // $code : code HTTP (200 par défaut)
    public static function ok($data, int $code = 200): void
    {
        // Flight::json() envoie la réponse en JSON.
        // 2e paramètre = code HTTP, 3e = encodage, 4e = charset UTF-8
        Flight::json($data, $code, true, 'utf-8');
    }

    // Réponse d'erreur simple (404, 400, 401...)
    // v1 utilise ce format : {"erreur": "message"}
    public static function erreur(string $message, int $code = 400): void
    {
        // On envoie un objet JSON avec une clé "erreur".
        Flight::json(['erreur' => $message], $code, true, 'utf-8');
    }
}
