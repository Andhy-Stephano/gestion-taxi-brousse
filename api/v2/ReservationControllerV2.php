<?php
// api/v2/ReservationControllerV2.php
// Contrôleur API v2 : format de réponse amélioré (enveloppe data/meta, erreurs structurées).

class ReservationControllerV2
{
    // Helper pour erreur v2 : {"erreur":{"code","message","champs"}}
    private static function erreur(string $code, string $message, $champs = null, int $http = 400): void
    {
        $payload = [
            'erreur' => [
                'code' => $code,
                'message' => $message
            ]
        ];
        // "champs" est optionnel (utile pour la validation)
        if ($champs !== null) {
            $payload['erreur']['champs'] = $champs;
        }
        Reponse::ok($payload, $http);
    }

    // GET /api/v2/reservations?page=1&limite=10&statut=draft
    public static function lister(): void
    {
        // Lecture des paramètres de requête
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 10;
        $statut = isset($_GET['statut']) ? trim((string)$_GET['statut']) : null;

        // Sécurisation / valeurs par défaut
        if ($page < 1) { $page = 1; }
        if ($limite < 1) { $limite = 10; }
        if ($limite > 100) { $limite = 100; } // plafond demandé
        if ($statut === '') { $statut = null; }

        $decalage = ($page - 1) * $limite; // offset SQL

        // Le modèle doit supporter ces paramètres (partie 7 Andhy)
        $total = ReservationModel::compter($statut);
        $rows = ReservationModel::lister($statut, $limite, $decalage);

        // Présentateur v2 si disponible (transformation format)
        if (class_exists('ReservationPresenterV2')) {
            $data = array_map(['ReservationPresenterV2', 'presenter'], $rows);
        } else {
            $data = $rows;
        }

        // Réponse enveloppée (data + meta)
        Reponse::ok([
            'data' => $data,
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => (int)$total
            ]
        ], 200);
    }

    // GET /api/v2/reservations/@id
    public static function lire(int $id): void
    {
        $reservation = ReservationModel::trouver($id);

        if ($reservation === null) {
            self::erreur('NOT_FOUND', 'Réservation introuvable', null, 404);
            return;
        }

        if (class_exists('ReservationPresenterV2')) {
            $reservation = ReservationPresenterV2::presenter($reservation);
        }

        Reponse::ok(['data' => $reservation], 200);
    }
}
