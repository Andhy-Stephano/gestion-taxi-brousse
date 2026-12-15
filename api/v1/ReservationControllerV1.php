<?php
// api/v1/ReservationControllerV1.php
// Contrôleur API v1 pour les réservations.
// Il appelle le modèle (pas de SQL ici).

class ReservationControllerV1
{
    // GET /api/v1/reservations
    public static function lister(): void
    {
        // Appelle le modèle pour récupérer la liste.
        $reservations = ReservationModel::lister();

        // Renvoie la liste en JSON (200).
        // Si la liste est vide, on renvoie [] (ce n'est pas une erreur).
        Reponse::ok($reservations, 200);
    }

    // GET /api/v1/reservations/@id
    public static function lire(int $id): void
    {
        // Demande au modèle de trouver une réservation par id.
        $reservation = ReservationModel::trouver($id);

        // Si rien trouvé -> 404 JSON.
        if ($reservation === null) {
            Reponse::erreur('Réservation introuvable', 404);
            return;
        }

        // Sinon on renvoie l'objet en JSON (200).
        Reponse::ok($reservation, 200);
    }
}
