# Gestion Taxi-Brousse

Projet de cours (binome) : application web de gestion pour une cooperative de taxi-brousse a Madagascar.

## Binome
- Andhy-Stephano (ETU004276)
- RABEMANJATO Midera Nieferana (ETU004281)

## Contexte
- Contexte choisi : cooperative de taxi-brousse
- Stack : PHP, Composer, FlightPHP (`flightphp/core`), SQLite (PDO), HTML/CSS simple
- Noms en anglais dans le code et la base de donnees, libelles en francais dans l'interface

## Correspondance des entites
- `User` = employe de la cooperative (visiteur, utilisateur/guichetier, gestionnaire/chef d'agence, administrateur)
- `Customer` = passager
- `Category` = ligne (ex: Tana -> Antsirabe)
- `Product` = voyage (ligne, date/heure de depart, prix en ariary, nombre de places)
- `Order` (`orders`) = reservation
- `OrderLine` (`order_line`) = places reservees sur un voyage

## Prerequis
- PHP 8.x
- Composer
- Extension PHP `pdo_sqlite`

Verification (Windows / PowerShell) :
```powershell
php -v
composer -V
php -m | Select-String pdo_sqlite
```

## Installation
```powershell
composer install
```

## Base de donnees (SQLite)
Le schema est dans `database/schema.sql` et les donnees de test dans `database/seed.sql`.

Creation de la base (PowerShell) :
```powershell
Get-Content database/schema.sql | sqlite3 database/taxi_brousse.sqlite
Get-Content database/seed.sql | sqlite3 database/taxi_brousse.sqlite
```
Alternative si `sqlite3` n'est pas installe : executer les scripts avec PHP/PDO.

## Lancement
```powershell
php -S localhost:8000
```
Puis ouvrir : http://localhost:8000

## Routes disponibles (etat actuel)
- / : accueil
- /voyages : liste des voyages
- /passagers : liste des passagers (pagination)
- /passagers/nouveau : ajout d'un passager
- /passagers/{id} : fiche passager + reservations
- /passagers/{id}/modifier : modification d'un passager
- /passagers/{id}/supprimer : suppression (avec confirmation)
- /inscription : creation de compte
- /connexion : connexion

## Fonctionnalites ajoutees
- Messages flash (succes / erreur) apres les actions
- Etat vide sur les listes (passagers, voyages)
- Controle d'acces selon le role sur les pages protegees

## Regles de travail
- Une branche par tache (ex: `feat/...`, `fix/...`, `docs/...`), pas de travail direct sur `main`.
- Messages de commit courts et clairs (ex: `feat: ajout liste passagers`).
- Faire `git pull` avant de commencer une seance.
- Pull Request relue par l'autre membre avant merge.

## Organisation et consignes
- Les deux membres participent a la recherche, a la conception et a la demonstration.
- Chaque piste de recherche est repondue en 3 a 5 lignes avec au moins une source fiable.
- Les choix techniques sont justifies.
- Les valeurs chiffrees sont appuyees par une source citee.
- Les points non resolus sont signales clairement.

## Comptes de demonstration
A confirmer apres integration du seed (voir `database/seed.sql`).

## Etat du projet
- [x] Etape 1 : Organisation du binome
- [x] Etape 2 : Environnement installe
- [x] Etape 3 : Premier "Hello" avec Flight
- [x] Etape 4 : Cahier des charges lu et note de recherche
- [ ] Etape 5 : Modele de donnees et base SQLite
- [ ] Etape 6 : Premiere entite (passagers)
- [x] Etape 7 : Authentification et roles
- [x] Etape 8 : Maquettes et retours visuels
- [ ] Etape 9 : Jalon de fin de seance



