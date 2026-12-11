# Gestion Taxi-Brousse

## Presentation du projet
Projet de cours en binome (ITUniversity) : application web pour gerer une cooperative de taxi-brousse a Madagascar.
L'application permet de gerer les passagers, les voyages, les reservations, et de suivre l'activite selon le role (guichetier, gestionnaire, administrateur).
Stack utilisee : PHP, FlightPHP, SQLite (PDO), HTML/CSS/JS.

## Prerequis
- PHP 8.x
- Composer
- Extension PHP `pdo_sqlite`

Verification (PowerShell) :
```powershell
php -v
composer -V
php -m | Select-String pdo_sqlite
```

## Installation
Installer les dependances PHP :

```powershell
composer install
```

## Creation de la base
Le schema est dans `database/schema.sql` et les donnees de test dans `database/seed.sql`.
Pour (re)creer la base SQLite avec les donnees de demonstration :

```powershell
php database/init.php
```

Test de volume (optionnel) : insere 5000 reservations de test.

```powershell
php database/seed_volume.php 5000
# puis relancer "php database/init.php" pour revenir aux donnees de demo
```

## Lancement
Lancer le serveur PHP depuis la racine du projet :

```powershell
php -S localhost:8000
```

Puis ouvrir : http://localhost:8000

## Comptes de demonstration
| Role | Email | Mot de passe |
|---|---|---|
| Administrateur | admin@taxi.mg | admin123 |
| Gestionnaire | manager@taxi.mg | manager123 |
| Guichetier | guichet1@taxi.mg | guichet123 |
| Guichetier | guichet2@taxi.mg | guichet123 |

## Fonctionnalites
- Inscription, connexion et deconnexion (mot de passe hache).
- Controle d'acces par role (utilisateur, gestionnaire, administrateur).
- Passagers : liste avec pagination, fiche, ajout, modification, suppression logique.
- Voyages : liste avec ligne/trajet, detail, creation et modification (gestionnaire/admin), suppression logique.
- Reservations : creation multi-lignes (prix unitaire copie, total recalcule en PHP dans une transaction), refus si places insuffisantes.
- Liste des reservations : recherche par passager (debounce), filtres statut/date/ligne conserves dans l'adresse, message si aucun resultat.
- Tableau de bord : chiffre d'affaires, reservations du jour, en attente, graphique d'evolution (Chart.js).
- Profil : modification du nom et de l'email, changement de mot de passe avec verification de l'ancien.
- Navigation : fil d'Ariane, messages flash, etats vides, indicateur de chargement.
- Charte graphique : voir `docs/charte-graphique.md`.

## Structure utile
- `index.php` : routes FlightPHP.
- `app/` : connexion base et fonctions (validation, authentification, reservations).
- `views/` : pages HTML (PHP).
- `database/` : `schema.sql`, `seed.sql`, `init.php`, `seed_volume.php`.
- `public/css/app.css` et `public/js/app.js` : styles et interactions.

## Reste a faire
- Finaliser la partie binome (statuts, tri serveur, suppression definitive, tests de demonstration).
- Tests de demonstration complets.
