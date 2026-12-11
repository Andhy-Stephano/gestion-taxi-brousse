# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Andhy-Stephano |
| ETU 1 (numéro étudiant du membre 1) | ETU004276 |
| Membre 2 (user git) | RABEMANJATO Midera Nieferana |
| ETU 2 (numéro étudiant du membre 2) | ETU004281 |
| Contexte choisi (gargote, papeterie, autre) | taxi-brousse |
| Nom du projet | Gestion taxi-brousse |
| Adresse du dépôt Git | https://github.com/Andhy-Stephano/gestion-taxi-brousse.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Le tri serveur des réservations et les changements de statut (étapes ETU 2) ne sont pas encore finalisés.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | … |
| 2 | Vérification de l'adresse e-mail | En cours | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | En cours | … |
| 5 | Tests de sécurité de la partie 1 | En cours | … |
| 6 | Jalon de la partie 1 | En cours | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/26 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 11/12/26 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11/12/26 | ETU 1 |
| Page de saisie du nouveau mot de passe | [ ] | … | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [ ] | … | ETU 2 |
| Message identique que le compte existe ou non | [x] | 11/12/26 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [ ] | … | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : J'ai choisi 60 minutes. L'OWASP Forgot Password Cheat Sheet recommande une durée courte (au plus 1 heure) pour limiter la fenêtre d'attaque tout en laissant le temps d'ouvrir l'email.
- Jeton stocké en clair ou haché, avec la raison : J'ai stocké seulement le hachage SHA-256 (`hash('sha256', $raw)`). Si la base est volée, on ne peut pas reconstruire le lien de réinitialisation à partir du hachage.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : Envoi simulé en développement : la classe `Mailer` écrit le message complet (avec le lien) dans `var/mails.log` quand `MAIL_MODE=log`. Si `MAIL_MODE=smtp` et PHPMailer est installé, elle peut envoyer en SMTP via les paramètres du `.env`.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton doit expirer pour limiter le temps pendant lequel un lien volé (mail, historique, base) reste utilisable. Il doit être à usage unique (`used_at`) pour qu'un lien déjà utilisé ne permette pas de changer encore le mot de passe. J'ai comparé le hachage avec `hash_equals` pour éviter les attaques de timing.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | … | ETU 2 |
| Lien de vérification envoyé à l'inscription | [ ] | … | ETU 2 |
| Renvoi possible du lien | [ ] | … | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/26 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/26 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Partie ETU 2 à compléter. Côté ETU 1, le changement d'adresse n'applique pas la nouvelle adresse tout de suite : je l'ai enregistrée dans `pending_email`, j'ai envoyé un lien `email_change` à la nouvelle adresse, et je ne remplace l'ancienne qu'après clic sur le lien. L'ancienne reste utilisable pour la connexion tant que la confirmation n'est pas faite.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/26 | ETU 1 |
| Connexions échouées enregistrées | [ ] | … | ETU 2 |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | ETU 2 |
| Changements de rôle enregistrés | [ ] | … | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/26 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/26 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/26 | ETU 1 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `password_reset_requested` | Savoir qu'une demande de réinitialisation a été faite (sans stocker le jeton). |
| `email_change_requested` | Tracer la demande de changement d'adresse. |
| `email_change_confirmed` | Tracer la confirmation effective du changement d'adresse. |
| `login_failed` (à faire ETU 2) | Détecter des tentatives de connexion suspectes. |
| suppressions / changement de rôle (à faire ETU 2) | Tracer les actions sensibles sur les données et les droits. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [ ] | … | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/26 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| draft | validated, cancelled | utilisateur propriétaire ou gestionnaire/admin (validated) ; gestionnaire/admin (cancelled) |
| validated | delivered, cancelled | gestionnaire/admin |
| delivered | (aucun) | — |
| cancelled | (aucun) | — |

Le contrôle doit être côté serveur (pas seulement caché dans l'interface) car une requête peut être envoyée à la main. L'affichage de l'historique est prêt côté détail réservation et s'affichera quand la table `order_status_history` sera créée par ETU 2.

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | À tester après la page de nouveau mot de passe (ETU 2) |
| Jeton de réinitialisation déjà utilisé | Refusé | À tester après la page de nouveau mot de passe (ETU 2) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | OK (message identique affiché) |
| Plusieurs demandes rapprochées | Limite appliquée | À tester après la limite (ETU 2) |
| Accès au journal avec un compte non administrateur | Refus (403) | OK (compte guichet -> 403) |
| Changement de statut non autorisé par un utilisateur | Refus | À tester après l'étape 4 (ETU 2) |

**Autres tests réalisés :** Demande de reset pour un compte existant : lien présent dans `var/mails.log` et jeton stocké en SHA-256 (longueur 64) avec expiration. Changement d'email : `pending_email` enregistré, lien envoyé à la nouvelle adresse, ancienne adresse conservée, confirmation met à jour l'email et vide `pending_email`. Journal admin : pagination et filtres action/utilisateur/date fonctionnent.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** branche `feat/niveau3-etape6-readme-jalon` (voir `git log`).

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | deepseek | J'ai demandé comment créer un jeton de reset sécurisé (random_bytes, hachage, expiration) et une page mot de passe oublié avec message identique. | J'ai testé avec une adresse connue/inconnue et j'ai vérifié le lien dans `var/mails.log` et le hachage SHA-256 en base. | J'ai gardé la table générique `user_token` avec `type` pour la réutiliser (verify/email_change) et j'ai mis 60 min. |
| 2 | deepseek | J'ai demandé comment gérer un changement d'email avec confirmation vers la nouvelle adresse. | J'ai changé l'email depuis le profil, vérifié `pending_email` en base, cliqué le lien puis vérifié que l'ancienne adresse restait active avant confirmation. | J'ai ajouté la vérification d'unicité sur `email` et `pending_email` et j'ai invalidé les anciens jetons. |
| 3 | deepseek | J'ai demandé une table `audit_log` et un écran admin paginé avec filtres. | J'ai ouvert `/admin/journal` en admin (200) et en guichet (403), puis vérifié qu'une demande de reset crée une ligne. | J'ai ajouté un singleton PDO + `busy_timeout` pour corriger un verrou SQLite, et je n'ai pas loggé de jeton/mot de passe. |
| 4 | deepseek | J'ai demandé comment afficher l'historique des statuts sur le détail réservation. | J'ai ouvert `/reservations/1` et vérifié que la page s'affiche même sans la table `order_status_history`. | J'ai ajouté un test d'existence de la table (`sqlite_master`) pour ne pas casser la page avant le travail de Midera. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA proposait d'ouvrir une nouvelle connexion PDO dans `AuditLog::write()` alors qu'une autre connexion écrivait déjà (reset token) : cela a provoqué `database is locked`. Je l'ai repéré en testant la route en HTTP (erreur 500). J'ai corrigé en mettant une connexion PDO partagée (singleton) et `busy_timeout`.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/26 | 2 h | Étape 1 (Andhy) : table `user_token`, Mailer `var/mails.log`, page mot de passe oublié, message identique, jeton haché. | Page nouveau mot de passe + limite (ETU 2). | Aucun. |
| 11/12/26 | 1 h 30 | Étape 2 (Andhy) : `pending_email`, lien de confirmation vers la nouvelle adresse, ancienne conservée. | Vérification email à l'inscription (ETU 2). | Dépend du Mailer/jetons (fait). |
| 11/12/26 | 1 h 30 | Étape 3 (Andhy) : `audit_log`, `AuditLog::write`, écran `/admin/journal` (pagination/filtres/403). | Brancher les logs manquants (ETU 2). | Verrou SQLite corrigé (singleton PDO). |
| 11/12/26 | 1 h | Étapes 4-6 (Andhy) : affichage historique (tolérant), guide tests, README/.env/mails.log. | Table/transitions historique + tests Midera. | Table `order_status_history` pas encore créée (ETU 2). |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Étape 1 : table jetons générale + Mailer simulé + page demande reset + message identique. Étape 2 : changement d'email avec `pending_email` et confirmation par lien. Étape 3 : `audit_log`, `AuditLog::write`, écran `/admin/journal` admin. Étape 4 : affichage historique statuts (tolérant). Étape 5 : guide de tests. Étape 6 : README/schema/seed. |
| Membre 2 (ETU 2) | Étape 1 : page nouveau mot de passe, jeton usage unique côté reset, limite de demandes. Étape 2 : vérification email à l'inscription, renvoi, contrôle d'accès. Étape 3 : brancher les logs (connexions échouées, suppressions, changements de rôle). Étape 4 : table/transitions/enregistrement historique. Étape 5 : tests étape 1. |

---

## Bilan de la partie 1

**Points réussis :** Le jeton de reset est généré aléatoirement, stocké seulement en hachage, et le lien apparaît dans `var/mails.log`. Le journal admin fonctionne avec filtres/pagination et refuse l'accès aux non-admin.

**Difficultés principales :** Le verrou SQLite (`database is locked`) quand `AuditLog` ouvrait une nouvelle connexion PDO ; corrigé avec un singleton PDO et `busy_timeout`. La séparation des tâches avec Midera impose de rendre certaines pages tolérantes (historique sans table).

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un jeton de réinitialisation est un secret temporaire : on le donne une seule fois dans le lien, mais on ne garde que son empreinte (hachage) en base. Comme ça, même si quelqu'un lit la base, il ne peut pas fabriquer un lien valide.

**Points à reprendre avec l'enseignant :** La meilleure façon de limiter les demandes de reset (par IP/adresse) et le contrôle d'accès « email non vérifié » sans dupliquer les vérifications dans chaque route.
