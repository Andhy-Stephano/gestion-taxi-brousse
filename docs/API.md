# Documentation API - Taxi Brousse

API REST pour la ressource **reservations** (table `orders`).
Version dans l’URL : `/api/v1` et `/api/v2`.

## Base
- Base URL : `http://localhost:8000`
- Format : JSON
- Ressource : `reservations`

## Routes v1 (à compléter/valider par Andhy)

> Section v1 : exemples à confirmer avec les vraies réponses curl de l’équipe.

### GET /api/v1/reservations
Liste des réservations.

```bash
curl -i http://localhost:8000/api/v1/reservations
```

Réponse (200) :
```json
[]
```

### GET /api/v1/reservations/{id}
Détail d’une réservation.

```bash
curl -i http://localhost:8000/api/v1/reservations/1
```

Réponse (404 si absent) :
```json
{"erreur":"Réservation introuvable"}
```

### POST /api/v1/reservations
Création (Andhy).

### PUT /api/v1/reservations/{id}
Modification (Andhy).

### DELETE /api/v1/reservations/{id}
Suppression logique (Andhy).

## Routes v2 (Midera)

### GET /api/v2/reservations
Liste enveloppée avec pagination et filtre.

Paramètres :
- `page` (défaut 1)
- `limite` (défaut 10, max 100)
- `statut` (optionnel, ex: `draft`)

```bash
curl -i "http://localhost:8000/api/v2/reservations?page=1&limite=2&statut=draft"
```

Exemple de réponse (200) :
```json
{
  "data": [
    {
      "id": 1,
      "client": "Rakoto Jean",
      "montant": {"valeur": 20000, "devise": "MGA"},
      "statut": "draft",
      "date_commande": "2026-12-07 09:00:00"
    }
  ],
  "meta": {
    "page": 1,
    "limite": 2,
    "total": 1
  }
}
```

### GET /api/v2/reservations/{id}
Détail d’une réservation (enveloppe `data`).

```bash
curl -i http://localhost:8000/api/v2/reservations/1
```

Exemple réponse (200) :
```json
{
  "data": {
    "id": 1,
    "client": "Rakoto Jean",
    "montant": {"valeur": 20000, "devise": "MGA"},
    "statut": "draft",
    "date_commande": "2026-12-07 09:00:00"
  }
}
```

Exemple erreur (404) :
```json
{
  "erreur": {
    "code": "NOT_FOUND",
    "message": "Réservation introuvable"
  }
}
```

## Différences v1 / v2

| Point | v1 | v2 |
|---|---|---|
| Format liste | tableau JSON simple | enveloppe `{data, meta}` |
| Pagination | non | `page`, `limite` (max 100), `total` |
| Filtre statut | non | `?statut=` |
| Montant | nombre simple (`montant`) | objet `{valeur, devise:"MGA"}` |
| Date | `date_cmd` | `date_commande` |
| Erreur | `{"erreur":"..."}` | `{"erreur":{"code","message","champs"}}` |
| Dépréciation | en-têtes Deprecation/Sunset/Link | version actuelle |

## Calendrier de dépréciation / retrait

- **v1 dépréciée** : dès l’activation des en-têtes de dépréciation (Partie 8).
- **En-têtes v1** : `Deprecation: true`, `Sunset: Wed, 31 Dec 2026 23:59:59 GMT`, `Link: </api/v2>; rel="successor-version"`.
- **Retrait prévu v1** : 31 décembre 2026 (date Sunset). Après cette date, la v1 peut être retirée.
- **v2** : version recommandée.

## Conseil de migration (5 lignes)

1. Remplacer les appels `/api/v1/...` par `/api/v2/...`.
2. Adapter la lecture de la liste : utiliser `response.data` (et `response.meta` pour la pagination).
3. Adapter les champs : `date_cmd` -> `date_commande`, `montant` -> `montant.valeur` (devise `MGA`).
4. Adapter la gestion d’erreurs : lire `erreur.code`, `erreur.message`, `erreur.champs`.
5. Tester les filtres/pagination (`page`, `limite`, `statut`) avant de supprimer l’usage de la v1.
