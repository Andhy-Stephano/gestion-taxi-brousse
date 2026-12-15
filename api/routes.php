<?php
// api/routes.php
// Définition des routes de l'API (versionnées).

require_once __DIR__ . '/v1/ReservationControllerV1.php';
require_once __DIR__ . '/v2/ReservationControllerV2.php';
require_once __DIR__ . '/DeprecationMiddleware.php';

// Groupe v1 : toutes les routes commencent par /api/v1
// 3e argument : middleware appliqué aux routes du groupe (dépréciation v1)
Flight::group('/api/v1', function () {

    // GET /api/v1/reservations -> liste des réservations
    Flight::route('GET /reservations', function () {
        ReservationControllerV1::lister();
    });

    // GET /api/v1/reservations/@id -> détail d'une réservation
    // @id:[0-9]+ accepte seulement un nombre entier
    Flight::route('GET /reservations/@id:[0-9]+', function ($id) {
        ReservationControllerV1::lire((int) $id);
    });

}, [function () {
    // Middleware exécuté avant les routes v1 : ajoute les en-têtes de dépréciation
    DeprecationMiddleware::before();
}]);

// Groupe v2 : format amélioré (data/meta, erreurs structurées)
Flight::group('/api/v2', function () {

    // GET /api/v2/reservations?page=1&limite=10&statut=draft
    Flight::route('GET /reservations', function () {
        ReservationControllerV2::lister();
    });

    // GET /api/v2/reservations/@id
    Flight::route('GET /reservations/@id:[0-9]+', function ($id) {
        ReservationControllerV2::lire((int) $id);
    });

});
