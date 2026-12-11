<?php
// app/ProductHelpers.php
// Fonctions de validation pour les voyages (Midera - Niveau 2 Etape 1).

function validate_product_input(array $data): array
{
    $errors = [];

    $categoryId = trim((string)($data['category_id'] ?? ''));
    $departureTime = trim((string)($data['departure_time'] ?? ''));
    $price = trim((string)($data['price_ariary'] ?? ''));
    $seats = trim((string)($data['seats_total'] ?? ''));

    // category_id doit être un nombre entier positif.
    if ($categoryId === '' || !ctype_digit($categoryId) || (int)$categoryId <= 0) {
        $errors[] = "La ligne est obligatoire.";
    }

    // Date/heure obligatoire.
    if ($departureTime === '') {
        $errors[] = "La date et l'heure de départ sont obligatoires.";
    } else {
        // Vérifie le format datetime-local (YYYY-MM-DDTHH:MM).
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $departureTime);
        if (!$dt || $dt->format('Y-m-d\TH:i') !== $departureTime) {
            $errors[] = "La date de départ n'est pas valide.";
        }
    }

    // Prix en ariary : entier > 0.
    if ($price === '' || !ctype_digit($price) || (int)$price <= 0) {
        $errors[] = "Le prix doit être un nombre entier supérieur à 0.";
    }

    // Places : entier > 0.
    if ($seats === '' || !ctype_digit($seats) || (int)$seats <= 0) {
        $errors[] = "Le nombre de places doit être un nombre entier supérieur à 0.";
    }

    return $errors;
}

// Convertit la valeur datetime-local en format SQLite (YYYY-MM-DD HH:MM:SS).
function normalize_departure_time(string $departureTime): string
{
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $departureTime);
    if (!$dt) {
        return $departureTime;
    }
    return $dt->format('Y-m-d H:i:s');
}
