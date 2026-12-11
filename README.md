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

Copier le fichier d'exemple d'environnement (optionnel, les valeurs par defaut fonctionnent en local) :

```powershell
Copy-Item .env.example .env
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

## Envoi des e-mails (simulation)
En developpement, les e-mails ne sont pas envoyes : ils sont ecrits dans `var/mails.log` (mode `MAIL_MODE=log` dans `.env`).
Cela concerne le mot de passe oublie, la verification de l'adresse email et la confirmation de changement d'adresse.

Pour lire les derniers messages (lien de reinitialisation / confirmation) :

```powershell
Get-Content .\var\mails.log -Tail 60
```

Si `MAIL_MODE=smtp` est configure (et PHPMailer installe), l'application envoie via SMTP avec les parametres du `.env`.

## Comptes de demonstration
| Role | Email | Mot de passe |
|---|---|---|
| Administrateur | admin@taxi.mg | admin123 |
| Gestionnaire | manager@taxi.mg | manager123 |
| Guichetier | guichet1@taxi.mg | guichet123 |
| Guichetier | guichet2@taxi.mg | guichet123 |

## Fonctionnalites
- Inscription, connexion et deconnexion (mot de passe hache).
- Mot de passe oublie : jeton a usage unique, hache en base, lien ecrit dans `var/mails.log` (message identique que le compte existe ou non), limite de 3 demandes par 15 minutes.
- Verification de l'adresse email : lien a l'inscription, page `/verification-email`, renvoi possible via `/verification-email/renvoyer` (reservation bloquee tant que l'adresse n'est pas verifiee).
- Profil : modification du nom, changement d'adresse avec confirmation par lien envoye a la nouvelle adresse (l'ancienne reste active jusqu'au clic), changement de mot de passe avec verification de l'ancien.
- Controle d'acces par role (utilisateur, gestionnaire, administrateur).
- Passagers : liste avec pagination, fiche, ajout, modification, suppression logique.
- Voyages : liste avec ligne/trajet, detail, creation et modification (gestionnaire/admin), suppression logique.
- Reservations : creation multi-lignes (prix unitaire copie, total recalcule en PHP dans une transaction), refus si places insuffisantes.
- Statuts de reservation : transitions controlees cote serveur (brouillon, validee, livree, annulee) et historique affiche sur la fiche (`order_status_history`).
- Liste des reservations : recherche par passager (debounce), filtres statut/date/ligne conserves dans l'adresse, message si aucun resultat.
- Tableau de bord : chiffre d'affaires, reservations du jour, en attente, graphique d'evolution (Chart.js).
- Journal des actions sensibles : `/admin/journal` (admin), pagination et filtres.
- Suppressions definitives (admin) pour les passagers et voyages sans historique lie.
- Gestion des roles : `/admin/utilisateurs` (admin), chaque changement est journalise.
- Navigation : fil d'Ariane, messages flash, etats vides, indicateur de chargement.
- Charte graphique : voir `docs/charte-graphique.md`.

## Structure utile
- `index.php` : routes FlightPHP.
- `app/` : connexion base et fonctions (validation, authentification, reservations).
- `views/` : pages HTML (PHP).
- `database/` : `schema.sql`, `seed.sql`, `init.php`, `seed_volume.php`.
- `public/css/app.css` et `public/js/app.js` : styles et interactions.

## Reste a faire
- Tests de demonstration complets (recapitulatif dans `Avancement_binome_niveau3_partie1.md`).
