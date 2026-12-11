<?php
// app/OrderHelpers.php
// Fonctions pour les reservations : places disponibles et total.

// Nombre de places deja reservees pour un voyage.
// On ignore les commandes annulees ou supprimees logiquement.
function reserved_seats(PDO $pdo, int $productId): int
{
    $sql = "SELECT COALESCE(SUM(ol.seats_reserved), 0) AS total
            FROM order_line ol
            JOIN orders o ON o.id = ol.order_id
            WHERE ol.product_id = :product_id
              AND o.status <> 'cancelled'
              AND o.deleted_at IS NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':product_id' => $productId]);
    return (int)$stmt->fetchColumn();
}

// Places restantes = places totales - places deja reservees.
function available_seats(PDO $pdo, int $productId, int $seatsTotal): int
{
    $available = $seatsTotal - reserved_seats($pdo, $productId);
    return $available < 0 ? 0 : $available;
}

// Statuts autorises pour une reservation.
function reservation_statuses(): array
{
    return ['draft', 'validated', 'delivered', 'cancelled'];
}

// Traduit un statut technique en libelle francais pour l'interface.
function reservation_status_label(string $status): string
{
    $labels = [
        'draft' => 'Brouillon',
        'validated' => 'Validee',
        'delivered' => 'Livree',
        'cancelled' => 'Annulee',
    ];
    return $labels[$status] ?? $status;
}

// Donnees necessaires au formulaire de reservation (passagers + voyages disponibles).
function reservation_form_data(PDO $pdo): array
{
    $customers = $pdo->query("SELECT id, first_name, last_name, phone
                              FROM customer
                              WHERE deleted_at IS NULL
                              ORDER BY last_name ASC, first_name ASC")->fetchAll();

    $stmt = $pdo->query("SELECT p.id, p.price_ariary, p.seats_total, p.departure_time,
                                c.name AS line_name, c.departure_city, c.arrival_city
                         FROM product p
                         JOIN category c ON c.id = p.category_id
                         WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                         ORDER BY p.departure_time ASC");
    $products = $stmt->fetchAll();

    foreach ($products as &$prod) {
        $prod['seats_available'] = available_seats($pdo, (int)$prod['id'], (int)$prod['seats_total']);
    }
    unset($prod);

    return ['customers' => $customers, 'products' => $products];
}

