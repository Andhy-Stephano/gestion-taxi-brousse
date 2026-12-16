<?php
// api/routes.php
// Définition des routes de l'API (versionnées).

require_once __DIR__ . '/v1/ReservationControllerV1.php';
require_once __DIR__ . '/v2/ReservationControllerV2.php';
require_once __DIR__ . '/DeprecationMiddleware.php';

// Groupe v1 : toutes les routes commencent par /api/v1
// 3e argument : middleware appliquǸ aux routes du groupe (dǸprǸciation v1)
Flight::group('/api/v1', function () {

    // GET /api/v1/reservations -> liste des rǸservations
    Flight::route('GET /reservations', function () {
        ReservationControllerV1::lister();
    });

    // GET /api/v1/reservations/@id -> dǸtail d'une rǸservation
    // @id:[0-9]+ accepte seulement un nombre entier
    Flight::route('GET /reservations/@id:[0-9]+', function ($id) {
        ReservationControllerV1::lire((int) $id);
    });

    // POST /api/v1/reservations -> creation
    Flight::route('POST /reservations', function () {
        ReservationControllerV1::creer();
    });

    // PUT /api/v1/reservations/@id -> modification
    Flight::route('PUT /reservations/@id:[0-9]+', function ($id) {
        ReservationControllerV1::modifier((int) $id);
    });

    // DELETE /api/v1/reservations/@id -> suppression logique
    Flight::route('DELETE /reservations/@id:[0-9]+', function ($id) {
        ReservationControllerV1::supprimer((int) $id);
    });

}, [function () {
    // Middleware exǸcutǸ avant les routes v1 : ajoute les en-tǦtes de dǸprǸciation
    Flight::response()->header('X-API-Version', '1');
    DeprecationMiddleware::before();
}]);

// Groupe v2 : format ameliore (data/meta, erreurs structurees)
Flight::group('/api/v2', function () {

    // GET /api/v2/reservations?page=1&limite=10&statut=draft
    Flight::route('GET /reservations', function () {
        ReservationControllerV2::lister();
    });

    // GET /api/v2/reservations/@id
    Flight::route('GET /reservations/@id:[0-9]+', function ($id) {
        ReservationControllerV2::lire((int) $id);
    });

}, [function () {
    Flight::response()->header('X-API-Version', '2');
}]);

// GET /api -> liste des versions disponibles
Flight::route('GET /api', function () {
    Reponse::ok([
        'versions' => [
            ['version' => 'v1', 'statut' => 'depreciee', 'lien' => '/api/v1'],
            ['version' => 'v2', 'statut' => 'stable', 'lien' => '/api/v2'],
        ]
    ], 200);
});
