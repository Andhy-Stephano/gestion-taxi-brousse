<?php
// api/v1/ReservationControllerV1.php
// Controleur API v1 pour les reservations.
// Il appelle le modele (pas de SQL ici).

class ReservationControllerV1
{
    // GET /api/v1/reservations
    public static function lister(): void
    {
        $reservations = ReservationModel::lister();
        Reponse::ok($reservations, 200);
    }

    // GET /api/v1/reservations/@id
    public static function lire(int $id): void
    {
        $reservation = ReservationModel::trouver($id);
        if ($reservation === null) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }
        Reponse::ok($reservation, 200);
    }

    // POST /api/v1/reservations
    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = ReservationModel::valider($data);
        if (!empty($erreurs)) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $id = ReservationModel::creer($data);
        Flight::response()->header('Location', '/api/v1/reservations/' . $id);
        $reservation = ReservationModel::trouver($id);
        Reponse::ok($reservation, 201);
    }

    // PUT /api/v1/reservations/@id
    public static function modifier(int $id): void
    {
        $existante = ReservationModel::trouver($id);
        if ($existante === null) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }

        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $erreurs = ReservationModel::valider($data);
        if (!empty($erreurs)) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        ReservationModel::modifier($id, $data);
        $reservation = ReservationModel::trouver($id);
        Reponse::ok($reservation, 200);
    }

    // DELETE /api/v1/reservations/@id
    public static function supprimer(int $id): void
    {
        $existante = ReservationModel::trouver($id);
        if ($existante === null) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }

        ReservationModel::supprimer($id);
        Flight::response()->status(204)->send();
    }
}
