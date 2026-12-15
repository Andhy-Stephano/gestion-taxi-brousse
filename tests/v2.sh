#!/usr/bin/env bash
# tests/v2.sh
# Tests API v2 (Midera - Partie 7).
# Usage : bash tests/v2.sh

BASE="http://localhost:8000/api/v2"
OUT="tests/v2-reference.txt"

echo "=== Tests API v2 ===" | tee "$OUT"

echo "" | tee -a "$OUT"
echo "1) Liste des réservations (enveloppe data/meta)" | tee -a "$OUT"
curl -i "$BASE/reservations" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "2) Pagination (page=1&limite=2)" | tee -a "$OUT"
curl -i "$BASE/reservations?page=1&limite=2" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "3) Filtre statut (statut=draft)" | tee -a "$OUT"
curl -i "$BASE/reservations?statut=draft" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "4) Une réservation (id=1)" | tee -a "$OUT"
curl -i "$BASE/reservations/1" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "5) Réservation inexistante (404 format v2)" | tee -a "$OUT"
curl -i "$BASE/reservations/99999" | tee -a "$OUT"

echo "" | tee -a "$OUT"
echo "=== Fin ===" | tee -a "$OUT"
