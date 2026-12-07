<?php
// app/Database.php
// Cette classe sert a creer une connexion PDO vers la base SQLite.

class Database
{
    // Methode statique: on peut l'appeler sans creer d'objet (Database::getConnection()).
    public static function getConnection(): PDO
    {
        // Chemin du fichier SQLite (base de donnees locale).
        $dbPath = __DIR__ . '/../database/taxi_brousse.sqlite';

        // new PDO(...) cree la connexion a la base.
        // "sqlite:" indique le driver SQLite.
        $pdo = new PDO('sqlite:' . $dbPath);

        // Mode erreur: exception -> PHP leve une erreur claire si SQL echoue.
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // On veut des resultats sous forme de tableau associatif (ex: $row['name']).
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Active la verification des cles etrangeres dans SQLite.
        $pdo->exec('PRAGMA foreign_keys = ON');

        // On renvoie l'objet PDO pour l'utiliser dans les routes.
        return $pdo;
    }
}
