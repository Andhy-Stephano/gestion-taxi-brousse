<?php
// app/ProductHelpers.php
// Fonctions de validation et de calcul pour les voyages.

// Valide les donnees d'un voyage.
// Retourne un tableau associatif : champ => message d'erreur.
function validate_product_input(array $data): array
{
    $errors = [];

    $categoryId = trim((string)($data['category_id'] ?? ''));
    $departureTime = trim((string)($data['departure_time'] ?? ''));
    $price = trim((string)($data['price_ariary'] ?? ''));
    $seats = trim((string)($data['seats_total'] ?? ''));
    $lowStock = trim((string)($data['low_stock_threshold'] ?? '5'));

    if ($categoryId === '' || !ctype_digit($categoryId) || (int)$categoryId <= 0) {
        $errors['category_id'] = "La ligne est obligatoire.";
    }

    if ($departureTime === '') {
        $errors['departure_time'] = "La date et l'heure de depart sont obligatoires.";
    } else {
        // Format datetime-local attendu : YYYY-MM-DDTHH:MM.
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $departureTime);
        if (!$dt || $dt->format('Y-m-d\TH:i') !== $departureTime) {
            $errors['departure_time'] = "La date de depart n'est pas valide.";
        }
    }

    if ($price === '' || !ctype_digit($price) || (int)$price <= 0) {
        $errors['price_ariary'] = "Le prix doit etre un nombre entier superieur a 0.";
    }

    if ($seats === '' || !ctype_digit($seats) || (int)$seats < 0) {
        $errors['seats_total'] = "Le nombre de places doit etre un entier positif ou nul.";
    }

    if ($lowStock === '' || !ctype_digit($lowStock) || (int)$lowStock < 0) {
        $errors['low_stock_threshold'] = "Le seuil de stock bas doit etre un entier positif ou nul.";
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
