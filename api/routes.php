<?php
// api/routes.php
// Définition des routes de l'API (versionnées).

require_once __DIR__ . '/v1/ReservationControllerV1.php';

// Groupe v1 : toutes les routes commencent par /api/v1
Flight::group('/api/v1', function () {

    // GET /api/v1/reservations -> liste des réservations
    Flight::route('GET /reservations', function () {
        ReservationControllerV1::lister();
    });

    // GET /api/v1/reservations/@id -> détail d'une réservation
    // @id:[0-9]+ accepte seulement un nombre entier
    Flight::route('GET /reservations/@id:[0-9]+', function (int $id) {
        ReservationControllerV1::lire($id);
    });

});
