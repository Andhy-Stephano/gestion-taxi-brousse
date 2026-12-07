# Gestion Taxi-Brousse

Projet de cours (binôme) : application web de gestion pour une coopérative de taxi-brousse à Madagascar.

## Référence

- Cahier des charges : `Cahier_des_charges_application.pdf` (à lire avant de coder).

## Binôme

- Andhy-Stephano (ETU004276)
- RABEMANJATO Midera Nieferana (ETU004281)

## Contexte

- Contexte choisi : coopérative de taxi-brousse.
- Stack : PHP, Composer, FlightPHP (`flightphp/core`), SQLite (PDO), HTML/CSS simple.
- Noms en anglais dans le code et la base de données, libellés en français dans l'interface.

## Organisation et consignes

- Le travail se fait en binôme : les deux membres participent à la recherche, à la conception et à la démonstration, et chacun sait présenter l'ensemble.
- Répondre à chaque piste en 3 à 5 lignes, avec au moins une source fiable.
- Justifier chaque choix technique (outil, méthode, bibliothèque).
- Appuyer toute valeur chiffrée (taille, contraste, durée) sur une source citée.
- Signaler clairement les points laissés ouverts ou non résolus.

## Règles de travail

### 1. Une branche par tâche

- Pour chaque tâche, on crée une nouvelle branche (exemple : `etape-3-hello-flight`, `ajout-formulaire-passager`).
- On ne travaille pas directement sur `main`.
- Pourquoi : cela évite de casser le code qui fonctionne déjà sur `main`. Chacun peut travailler de son côté sans gêner l'autre.

### 2. Messages de commit simples

- On écrit un message court et clair qui décrit ce qu'on a fait (exemple : `ajout du hello flight`, `ajout du schema sqlite`, `correction du formulaire passager`).
- On évite les messages vagues comme `test`, `modif` ou `aaaa`.
- Pourquoi : quand on regarde l'historique Git, on comprend vite ce qui a été fait et à quel moment.

### 3. Faire `git pull` avant de commencer

- Avant chaque séance de travail, on récupère la dernière version du projet avec `git pull origin main`.
- Pourquoi : cela permet de travailler sur la version la plus récente du code et d'éviter les conflits avec le travail de l'autre.

### 4. Pull Request relue avant merge

- Quand une tâche est terminée, on pousse la branche sur GitHub et on ouvre une Pull Request.
- L'autre membre relit le code, teste si possible, puis fait le merge sur `main`.
- Pourquoi : cela permet de vérifier le travail à deux, de repérer les erreurs et de partager la compréhension du projet.

## Installation (à compléter)

1. Installer PHP, Composer et l'extension `pdo_sqlite`.
2. Cloner le dépôt.
3. Installer les dépendances : `composer install`.
4. Créer la base SQLite à partir du script SQL (quand il sera ajouté).
5. Lancer le serveur PHP (commande à préciser).

## État du projet

- [ ] Étape 1 : Organisation du binôme
- [ ] Étape 2 : Environnement installé
- [ ] Étape 3 : Premier « Hello » avec Flight
- [ ] Étape 4 : Cahier des charges lu
- [ ] Étape 5 : Modèle de données et base SQLite
- [ ] Étape 6 : Première entité (clients)
- [ ] Étape 7 : Authentification et rôles
- [ ] Étape 8 : Maquettes et retours visuels
- [ ] Étape 9 : Jalon de fin de séance
