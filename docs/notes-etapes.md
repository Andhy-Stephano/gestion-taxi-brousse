Notes de travail (etapes realisees)

## Etape 2 - Environnement (Windows)
Commandes de verification:
- `php -v` : affiche la version de PHP.
- `composer -V` : affiche la version de Composer.
- `php -m` : liste les extensions PHP chargees. On cherche `pdo_sqlite` et `sqlite3`.

## Etape 3 - Hello Flight (chemin d'une requete)
Navigateur -> serveur PHP -> `index.php` -> route Flight -> reponse.

- Navigateur: l'utilisateur ouvre une URL (ex: `/`).
- Serveur PHP: recoit la requete HTTP.
- `index.php`: charge Composer/Flight puis declare les routes.
- Flight: compare l'URL a `Flight::route(...)` et execute la bonne fonction.
- Reponse: texte/HTML renvoye au navigateur.

Fichiers:
- `index.php`: point d'entree, routes, demarrage de Flight (`Flight::start()`).
- `composer.json`: liste les dependances du projet (ici `flightphp/core`).
- `vendor/`: dossiers des librairies installees par Composer (ne pas modifier a la main).

## Etape 5 - Schema SQLite (resume)
`database/schema.sql` cree les tables: user, customer, category, product, orders, order_line.
- `PRIMARY KEY AUTOINCREMENT`: identifiant unique auto.
- `FOREIGN KEY`: lie les tables (ex: order -> customer).
- `NOT NULL` / `UNIQUE`: champs obligatoires / sans doublon.
- `CHECK`: regle de valeur (ex: prix > 0).
- `deleted_at`: suppression logique (on garde la ligne).

## Etape 6 - Passagers
- `app/Database.php`: connexion PDO SQLite centralisee.
- `GET /passagers`: liste + pagination (`LIMIT/OFFSET`) avec requete preparee.
- `GET /passagers/{id}`: detail passager + reservations via jointure SQL (evite N+1).
- Si id inconnu: page 404.

## Etape 7 - Authentification
- `GET/POST /inscription`: validation serveur + `password_hash()` + insertion en base.
- `GET/POST /connexion`: `password_verify()`, `session_regenerate_id(true)`, stockage session.
- Message de connexion generique pour ne pas indiquer si l'email existe.
