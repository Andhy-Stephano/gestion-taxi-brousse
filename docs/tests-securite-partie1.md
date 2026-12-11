# Tests de sécurité - Niveau 3 partie 1 (Andhy - ETU004276)

## 1. Accès au journal avec un compte non administrateur
1. Se connecter avec `guichet1@taxi.mg` / `guichet123`.
2. Ouvrir `http://localhost:8000/admin/journal`.
3. Résultat attendu : page 403 (Accès refusé).
4. Vérifier aussi en tapant l'URL directement sans passer par le menu.

## 2. Changement de statut non autorisé (à tester après l'étape 4 de Midera)
Pré-requis : la route de changement de statut doit exister (étape 4, Midera).

1. Se connecter avec un compte `user` (guichet).
2. Ouvrir le détail d'une réservation et noter l'id (ex. `/reservations/1`).
3. Essayer d'envoyer la requête de changement de statut à la main (outils navigateur, onglet Réseau > « Edit and Resend » / ou console `fetch`) vers l'URL de changement avec `status=delivered`.
4. Résultat attendu : refus côté serveur (403 ou message d'erreur), et le statut en base ne change pas.
5. Vérifier en base :
   ```sql
   SELECT id, status FROM orders WHERE id = 1;
   ```
6. Cas à tester aussi : transition non autorisée (ex. `draft -> delivered` directement, ou `cancelled -> validated`).

## 3. Création de réservation avec un e-mail non vérifié (à tester après l'étape 2 de Midera)
Pré-requis : la colonne `email_verified_at` et le contrôle de route doivent exister (étape 2, Midera).

1. Créer un nouveau compte via `/inscription` (donc non vérifié).
2. Se connecter avec ce compte.
3. Ouvrir `/reservations/nouveau` et essayer de créer une réservation.
4. Résultat attendu : action bloquée (redirection ou message clair indiquant de vérifier l'email). La consultation/liste reste possible.
5. Vérifier qu'aucune nouvelle ligne n'est ajoutée :
   ```sql
   SELECT COUNT(*) FROM orders;
   ```

## 4. Tests mot de passe oublié (faits par Andhy, à re-tester par Midera)
- Jeton expiré : mettre `expires_at` dans le passé dans SQLite, puis ouvrir le lien → refus.
- Jeton déjà utilisé : utiliser le lien une fois, puis le rouvrir → refus.
- Adresse inconnue : demander un reset pour une adresse qui n'existe pas → même message « Si cette adresse existe... ».
- 4 demandes rapprochées : (après la limite de Midera) la 4e demande doit être limitée. (La limite est la tâche de Midera.)

Commandes utiles :
```powershell
php database/init.php
php -S localhost:8000
# Lire les emails simulés :
Get-Content .\var\mails.log -Tail 60
```
