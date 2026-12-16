# Documentation API - Reservations (Taxi Brousse)

Base URL locale: http://127.0.0.1:8098

## Versions

| Version | Statut | Base | Notes |
|---------|--------|------|-------|
| v1 | Dépréciée | /api/v1 | Format simple, maintenue pour compatibilité |
| v2 | Stable | /api/v2 | Format amélioré (data/meta, erreurs structurées) |

## Infos versions

`GET /api` retourne les versions disponibles.

```json
{"versions":[{"version":"v1","statut":"depreciee","lien":"/api/v1"},{"version":"v2","statut":"stable","lien":"/api/v2"}]}
```

## Routes

### v1 (dépréciée)

| Verbe | Route | Description | Codes |
|-------|-------|-------------|-------|
| GET | /api/v1/reservations | Liste des réservations | 200, 500 |
| GET | /api/v1/reservations/{id} | Détail d'une réservation | 200, 404 |
| POST | /api/v1/reservations | Créer une réservation | 201, 400 |
| PUT | /api/v1/reservations/{id} | Modifier une réservation | 200, 400, 404 |
| DELETE | /api/v1/reservations/{id} | Supprimer (logique) une réservation | 204, 404 |

### v2 (stable)

| Verbe | Route | Description | Codes |
|-------|-------|-------------|-------|
| GET | /api/v2/reservations?page=1&limite=10&statut=... | Liste paginée/filtrée | 200, 400 |
| GET | /api/v2/reservations/{id} | Détail d'une réservation | 200, 404 |

## Exemples

### GET /api/v1/reservations
`ash
curl -i http://127.0.0.1:8098/api/v1/reservations
`
`json
[{"id":10,"client":"Aina Ratsimba","montant":50000,"statut":"delivered","date_cmd":"2026-12-14 10:02:19"}]
`

### GET /api/v1/reservations/99999
`ash
curl -i http://127.0.0.1:8098/api/v1/reservations/99999
`
`json
{"erreur":"Reservation introuvable"}
`

### POST /api/v1/reservations
`ash
curl -i -X POST http://127.0.0.1:8098/api/v1/reservations \
  -H "Content-Type: application/json" \
  --data-binary '{"customer_id":1,"statut":"draft","date_cmd":"2026-12-15"}'
`
Réponse: 201 Created + Location: /api/v1/reservations/{id} + objet JSON.

### PUT /api/v1/reservations/{id}
`ash
curl -i -X PUT http://127.0.0.1:8098/api/v1/reservations/1 \
  -H "Content-Type: application/json" \
  --data-binary '{"customer_id":1,"statut":"validated","date_cmd":"2026-12-15"}'
`
Réponse: 200 OK + objet JSON.

### DELETE /api/v1/reservations/{id}
`ash
curl -i -X DELETE http://127.0.0.1:8098/api/v1/reservations/1
`
Réponse: 204 No Content.

### Erreur validation v1
`json
{"erreur":"customer_id : obligatoire (entier positif)"}
`

### GET /api/v2/reservations
`ash
curl -i "http://127.0.0.1:8098/api/v2/reservations?page=1&limite=10"
`
`json
{"data":[{"id":10,"client":"Aina Ratsimba","montant":50000,"statut":"delivered","date_cmd":"2026-12-14 10:02:19"}],"meta":{"page":1,"limite":10,"total":10}}
`

### Erreur v2 (404)
`json
{"erreur":{"code":"NOT_FOUND","message":"Reservation introuvable"}}
`

## Différences v1 / v2

| Point | v1 | v2 |
|-------|----|----|
| Liste | Tableau JSON direct [...] | {"data":[...],"meta":{...}} |
| Pagination | Non | page, limite, meta.total |
| Filtre statut | Non | statut (query) |
| Erreur | {"erreur":"message"} | {"erreur":{"code":"...","message":"..."}} |
| Dépréciation | Headers Deprecation/Sunset/Link | Non |

## Dépréciation v1

Headers renvoyés par /api/v1/*:
- Deprecation: true
- Sunset: Wed, 31 Dec 2026 23:59:59 GMT
- Link: </api/v2>; rel="successor-version"

## Migration v1 -> v2 (court)
1. Changer la base URL de /api/v1 à /api/v2.
2. Pour la liste, lire 
esponse.data (et non le tableau racine) et utiliser meta.
3. Adapter la gestion d'erreurs: lire erreur.code et erreur.message.
4. Utiliser page/limite/statut pour la liste.
5. Garder les champs métier (id, client, montant, statut, date_cmd).
