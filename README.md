# Gestion Taxi-Brousse

## Presentation du projet
Projet de cours en binome (ITUniversity) : application web pour gerer une cooperative de taxi-brousse a Madagascar.
L'application permet de gerer les passagers, consulter les voyages et gerer les acces selon le role (guichetier, gestionnaire, administrateur).
Stack utilisee : PHP, FlightPHP, SQLite (PDO), HTML/CSS.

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

## Fonctionnalites actuelles
- Connexion / inscription
- Liste des passagers avec pagination
- Fiche passager et reservations liees
- Ajout, modification, suppression logique des passagers
- Liste des voyages
- Messages de succes/erreur et etats vides
- Controle d'acces par role

## Reste a faire
- Maquettes papier/Figma a finaliser
- Tests complets de demonstration
- Quelques points de validation a confirmer avec le binome

## Etat du projet
- [x] Etape 1 : Organisation du binome
- [x] Etape 2 : Environnement installe
- [x] Etape 3 : Premier "Hello" avec Flight
- [x] Etape 4 : Cahier des charges lu et note de recherche
- [x] Etape 5 : Modele de donnees et base SQLite
- [x] Etape 6 : Premiere entite (passagers)
- [x] Etape 7 : Authentification et roles
- [x] Etape 8 : Maquettes et retours visuels
- [x] Etape 9 : Jalon de fin de seance
