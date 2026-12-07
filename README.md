# Gestion taxi-brousse

Projet de gestion pour une cooperative de taxi-brousse a Madagascar (cours PHP / FlightPHP / SQLite).

## Contexte
- **Membres** : Andhy-Stephano (ETU004276), RABEMANJATO Midera Nieferana (ETU004281)
- **Projet** : Gestion taxi-brousse
- **Stack** : PHP, Composer, FlightPHP (`flightphp/core`), SQLite (PDO), HTML/CSS simple

## Correspondance des entites
- `User` = employe de la cooperative (visiteur, utilisateur/guichetier, gestionnaire/chef d'agence, administrateur)
- `Customer` = passager
- `Category` = ligne (ex: Tana -> Antsirabe)
- `Product` = voyage (ligne, date/heure de depart, prix en ariary, nombre de places)
- `Order` (`orders`) = reservation
- `OrderLine` (`order_line`) = places reservees sur un voyage

Noms en anglais dans le code/base, libelles en francais dans l'interface.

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
Si `pdo_sqlite` manque : ouvrir `php.ini` (commande `php --ini` pour voir le chemin), puis enlever le `;` devant `extension=pdo_sqlite` (et `extension=sqlite3` si present), sauvegarder et relancer le terminal.

## Installation
```powershell
composer install
```

## Base de donnees (SQLite)
Le schema est dans `database/schema.sql`.

Creation de la base (PowerShell) :
```powershell
Get-Content database/schema.sql | sqlite3 database/taxi_brousse.sqlite
```
Alternative si `sqlite3` n'est pas installe : creer la base via un script PHP/PDO (a ajouter).

## Lancement
```powershell
php -S localhost:8000
```
Puis ouvrir : http://localhost:8000

## Routes disponibles (etat actuel)
- `/` : accueil
- `/voyages` : page test
- `/passagers` : liste des passagers (pagination)
- `/passagers/{id}` : fiche passager + reservations
- `/inscription` : creation de compte
- `/connexion` : connexion

## Regles de travail (binome)
- Une branche par fonctionnalite (`feat/...`, `fix/...`, `docs/...`)
- Messages de commit simples avec prefixe (`feat: ...`, `fix: ...`, `docs: ...`, `chore: ...`)
- `git pull` avant de commencer une seance
- Pull Request relue par l'autre membre avant merge

Ces regles evitent les conflits, gardent un historique clair, et permettent de verifier le travail a deux.

## Comptes de demonstration
A ajouter avec le fichier `seed.sql` (partie Midera).

## Points a completer
- `seed.sql` + schema dessine
- Formulaires creation/modification/suppression passager (Midera)
- Deconnexion et controle des roles sur les routes (Midera)
- Maquettes et retours visuels (etape 8)
- Tests de demonstration complets (etape 9)
