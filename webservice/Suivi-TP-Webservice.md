# Suivi — TP Webservices REST avec versions

**Binôme** :  Andhy-Stephano /RABEMANJATO Midera Nieferana
**Classe / promotion** : P18B
**Dépôt Git** :  https://github.com/Andhy-Stephano/gestion-taxi-brousse.git

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 10 | v0 |
| 1 | Isoler le modèle | Fait | 25 | 97e9d44 |
| 2 | Première route API v1 | Fait |  | b52bb0b |
| 3 | Codes HTTP et erreurs JSON | Fait |  | c4dd5a8 |
| 4 | POST, PUT, DELETE | Fait | 20 | f9b8e96 |
| 5 | Validation et format d'erreur v1 | Fait | 10 | f9b8e96 |
| 6 | Pourquoi versionner (exercice) | Fait | 10 | 5377283 |
| 7 | Version 2 | Fait |  | 50b85c5 |
| 8 | Dépréciation de la v1 | Fait |  | 987370d |
| 9 | Documentation | Fait | 10 | 5377283 |
| 10 | Facultatif | Fait (partiel) | 10 | bcd97cc |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 1 — Modèle isolé

```
$ php -l models/ReservationModel.php
No syntax errors detected in models/ReservationModel.php

$ php -l index.php
No syntax errors detected in index.php

Web: /reservations => 200, /reservations/1 => 200 (meme comportement)
```

### Partie 2 — GET /api/v1/reservations

```
$ curl -i http://localhost:8000/api/v1/reservations
HTTP/1.1 200 OK
Content-Type: application/json
[{"id":...,"client":"...","montant":...,"statut":"...","date_cmd":"..."}]
```

Note: ressource adaptee = reservations (orders), endpoint reel /api/v1/reservations.

### Partie 3 — 404 JSON

```
$ curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Ressource introuvable"}

$ curl -i http://localhost:8000/api/v1/reservations/99999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Réservation introuvable"}
```

### Partie 7 — v2 (liste + 404)

```
$ curl -i http://localhost:8000/api/v2/reservations
HTTP/1.1 200 OK
Content-Type: application/json
{"data":[...],"meta":{"page":1,"limite":10,"total":10}}

$ curl -i http://localhost:8000/api/v2/reservations/99999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":{"code":"NOT_FOUND","message":"Réservation introuvable"}}
```

### Partie 4 — POST / PUT / DELETE

```
$ curl -i -X POST http://127.0.0.1:8099/api/v1/reservations \
  -H "Content-Type: application/json" \
  --data-binary '{"customer_id":1,"statut":"draft","date_cmd":"2026-12-15"}'
HTTP/1.1 201 Created
Location: /api/v1/reservations/11
{"id":11,"client":"Ravo Rakoto","montant":0,"statut":"draft","date_cmd":"2026-12-15 00:00:00"}

$ curl -i -X PUT http://127.0.0.1:8099/api/v1/reservations/11 \
  -H "Content-Type: application/json" \
  --data-binary '{"customer_id":1,"statut":"validated","date_cmd":"2026-12-15"}'
HTTP/1.1 200 OK
{"id":11,"client":"Ravo Rakoto","montant":0,"statut":"validated","date_cmd":"2026-12-15 00:00:00"}

$ curl -i -X DELETE http://127.0.0.1:8099/api/v1/reservations/11
HTTP/1.1 204 No Content
```

### Partie 5 — Erreur de validation (400)

```
$ curl -i -X POST http://127.0.0.1:8099/api/v1/reservations \
  -H "Content-Type: application/json" \
  --data-binary '{"customer_id":"","statut":"x","date_cmd":"bad"}'
HTTP/1.1 400 Bad Request
Content-Type: application/json
{"erreur":"customer_id : obligatoire (entier positif)"}
```

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -i http://127.0.0.1:8098/api/v2/reservations
HTTP/1.1 200 OK
Content-Type: application/json
{"data":[...],"meta":{"page":1,"limite":10,"total":10}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -s -I http://127.0.0.1:8098/api/v1/reservations
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 31 Dec 2026 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
```

### Partie 10 — Infos versions (facultatif)

```
$ curl -i http://127.0.0.1:8098/api
HTTP/1.1 200 OK
Content-Type: application/json
{"versions":[{"version":"v1","statut":"depreciee","lien":"/api/v1"},{"version":"v2","statut":"stable","lien":"/api/v2"}]}
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` avec le code 200. Oui, c'est du JSON valide.

**Partie 6 — Pourquoi `{"erreur":"message"}` est-il insuffisant pour un client automatique ?**

Le message est pour un humain et peut changer. Un client automatique a besoin d'un code d'erreur stable.

**Partie 6 — Pourquoi modifier la v1 casserait-elle un ancien client ? Donnez un exemple concret.**

Un client v1 attend le format actuel. Exemple: v1 renvoie une liste JSON directe; si on le remplace par `{"data":...,"meta":...}` comme v2, le client v1 casse.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Parce que v1 et v2 appellent le même modèle (`ReservationModel`). Le SQL reste au même endroit.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Dans `models/ReservationModel.php` (méthode `valider()`), donc 1 fichier pour la règle métier.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Ajouter un champ optionnel sans modifier les champs existants. On ne l'a pas fait pour garder v1 stable et séparer clairement v1/v2.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste (`GET /api/v1/reservations`) | Oui | 200 JSON, même format v1 (tableau) |
| Un élément (`GET /api/v1/reservations/1`) | Oui | 200 JSON objet v1 |
| Élément inexistant (404) | Oui | `GET /api/v1/reservations/99999` => 404 JSON |
| Création | Non testé | Partie 4 non faite |
| Validation (400) | Non testé | Partie 5 non faite |
| Suppression | Non testé | Partie 4 non faite |

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 1 | `/api/v1/reservations` renvoyait 200 avec corps vide sous PHP built-in | Correction du routage `cli-server` (`SCRIPT_NAME`/base URL) et garde session hors `/api` |
| 1/3 | `/api/v1/reservations/99999` donnait 500 | Cast `(int) $id` dans les routes API |
| 1 | Réponses JSON vides/incomplètes | Retrait du BOM UTF-8 sur fichiers PHP concernés |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 0 | Deepseek | J'ai demande comment faire le tag `v0`. | Adaptee | `git status`, `git tag -l`, lancement serveur + `curl -i http://localhost:8000/` |
| 1 | ChatGPT | J'ai demande un squelette de `ReservationModel` avec PDO prepare et alias `id, client, montant, statut, date_cmd`. | Adaptee | `php -l models/ReservationModel.php`, verification des pages `/reservations` |
| 1 | Deepseek | J'ai demande de deplacer le SQL des routes reservations vers le modele pour garder le meme comportement web. | Adaptee | `php -l index.php`, test `/reservations`, `/reservations/1`, `curl /api/v1/reservations` |
| 2| Deepseek | J’ai demandé comment remplacer le SQL des routes réservations par des appels au modèle, sans changer le comportement des pages. | Adaptée | php -l, /reservations et /reservations/1 en web, curl /api/v1/reservations |
| 4 | ChatGPT | Demande d'exemple POST/PUT/DELETE en v1 (FlightPHP) avec bons codes HTTP en reutilisant le modele. | Adaptee | php -l + curl POST 201, PUT 200, DELETE 204, POST invalide 400 (copie DB test) |
| 5 | ChatGPT | Demande de validation JSON et erreur 400 format v1. | Adaptee | curl POST invalide => 400 {"erreur":"customer_id : ..."} |
| 6-8-9 | ChatGPT |  Aide pour formuler les reponses partie 6 et verifier les en-tetes Deprecation/Sunset/Link. | Adaptee | curl -I /api/v1/reservations + relecture des reponses + docs/API.md |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

 Une suggestion donnait un handler route avec `int $id` type, mais Flight passait l'id en string -> 500. Correction: recevoir `$id` puis caster `(int) $id` dans `api/routes.php`.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| Binôme A | 0, 1, 4, 5, 6, 9, 10 (partiel), corrections API/suivi | 2, 3, 7, 8 (vérification curl/web) |
| Binôme B | 2, 3, 7, 8 (API v1/v2, dépréciation, tests) | 1, 4, 5, 9 (revue/vérification) |

---

## 9. Bilan

**Trois notions retenues :**

1. Une API doit garder le même contrat pour ne pas casser les clients existants.
2. Le SQL doit rester dans le modèle, pas dans les routes/contrôleurs.
3. Les codes HTTP et les formats JSON (v1/v2) doivent être cohérents et testés.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Ajouter des tests automatiques plus complets (POST/PUT/DELETE) sur une base de test séparée.
