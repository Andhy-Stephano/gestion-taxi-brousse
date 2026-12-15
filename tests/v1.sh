#!/usr/bin/env bash
# tests/v1.sh
# Tests de référence API v1 (Midera - Partie 7).
# À lancer avec le serveur démarré : php -S localhost:8000 -t . index.php
# Usage : bash tests/v1.sh

BASE="http://localhost:8000/api/v1"
OUT="tests/v1-reference.txt"

echo "=== Tests API v1 ===" | tee "$OUT"

echo "" | tee -a "$OUT"
echo "1) Liste des réservations" | tee -a "$OUT"
curl -i "$BASE/reservations" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "2) Une réservation (id=1)" | tee -a "$OUT"
curl -i "$BASE/reservations/1" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "3) Réservation inexistante (404)" | tee -a "$OUT"
curl -i "$BASE/reservations/99999" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "4) Création d'une réservation (POST)" | tee -a "$OUT"
curl -i -X POST "$BASE/reservations" \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"statut":"draft","date_cmd":"2026-12-10 08:00:00"}' | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "5) Validation erreur (400) - customer_id manquant" | tee -a "$OUT"
curl -i -X POST "$BASE/reservations" \
  -H "Content-Type: application/json" \
  -d '{"statut":"draft","date_cmd":"2026-12-10 08:00:00"}' | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "6) Suppression d'une réservation (DELETE id=1)" | tee -a "$OUT"
curl -i -X DELETE "$BASE/reservations/1" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "=== Fin ===" | tee -a "$OUT"
