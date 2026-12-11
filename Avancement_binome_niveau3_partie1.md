# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Andhy-Stephano |
| ETU 1 (numéro étudiant du membre 1) | ETU004276 |
| Membre 2 (user git) | Midera (à compléter) |
| ETU 2 (numéro étudiant du membre 2) | ETU004281 |
| Contexte choisi (gargote, papeterie, autre) | Coopérative de taxi-brousse |
| Nom du projet | Gestion taxi-brousse |
| Adresse du dépôt Git | https://github.com/Andhy-Stephano/gestion-taxi-brousse |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** réservations/liste/détail côté UI à vérifier ensemble ; cohérence des statuts (pending/confirmed vs draft/validated/delivered) à confirmer.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | En cours | … |
| 2 | Vérification de l'adresse e-mail | En cours | … |
| 3 | Journal des actions sensibles | En cours | … |
| 4 | Historique des changements de statut des commandes | En cours | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 2026-05-08 | Midera (ETU004281) / à valider avec Andhy |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 2026-05-08 | Andhy + Midera (base commune TokenService/schema) |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 2026-05-08 | Midera (ETU004281) via Mailer (mode log) |
| Page de saisie du nouveau mot de passe | [x] | 2026-05-08 | Midera (ETU004281) |
| Jeton à usage unique, invalidé après emploi | [x] | 2026-05-08 | Midera (ETU004281) |
| Message identique que le compte existe ou non | [x] | 2026-05-08 | Midera (ETU004281) |
| Limite du nombre de demandes par adresse ou par période | [x] | 2026-05-08 | Midera (ETU004281) |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes pour le reset (choix simple, fenêtre courte). À confirmer avec la recommandation OWASP Forgot Password Cheat Sheet (consulter la source officielle avant de fixer la valeur finale).
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 (`hash('sha256')`) dans `auth_token.token_hash`. Si la base est volée, le jeton clair n'est pas directement récupérable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simulé en développement dans `var/mails.log` via `Mailer` (mode `log`), SMTP possible si `.env` configuré.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un jeton de reset est un secret temporaire envoyé par e-mail ; l'expiration limite le temps où un lien volé ou oublié peut être utilisé. L'usage unique évite qu'un même lien soit rejoué après utilisation ou interception. Stocker seulement le hash du jeton réduit l'impact si la base de données fuite.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 2026-05-08 | Midera (ETU004281) |
| Lien de vérification envoyé à l'inscription | [x] | 2026-05-08 | Midera (ETU004281) |
| Renvoi possible du lien | [x] | 2026-05-08 | Midera (ETU004281) |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 2026-05-08 | Midera (ETU004281) |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | Andhy (ETU004276) |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | Andhy (ETU004276) |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Avant vérification : l'utilisateur peut se connecter et consulter. Bloqué : création/modification de réservation (et changement de statut). Justification : on ne bloque pas l'accès au compte, mais on bloque les actions métier sensibles tant que l'e-mail n'est pas confirmé. Contrôle centralisé dans `require_verified_email()` (appelé au début des routes concernées).

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 2026-05-08 | Midera (ETU004281) / à valider avec Andhy |
| Connexions échouées enregistrées | [x] | 2026-05-08 | Midera (ETU004281) |
| Suppressions (logiques et définitives) enregistrées | [x] | 2026-05-08 | Midera (ETU004281) |
| Changements de rôle enregistrés | [x] | 2026-05-08 | Midera (ETU004281) |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | Andhy (ETU004276) |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | Andhy (ETU004276) |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 2026-05-08 | Midera (ETU004281) |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login_failed` | Détecter des tentatives de connexion suspectes (sans stocker le mot de passe saisi). |
| `login_success` | Tracer les connexions normales (utile en cas d'incident). |
| `customer_soft_delete` | Garder une trace des suppressions logiques de passagers. |
| `customer_hard_delete` | Action sensible/admin : suppression définitive, utile pour audit. |
| `product_hard_delete` | Action sensible/admin : suppression définitive d'un voyage. |
| `role_changed` | Changement de droits : impact sécurité, doit être traçable. |
| `order_status_changed` | Suivre les changements de statut de réservation (complément historique). |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 2026-05-08 | Midera (ETU004281) |
| Enregistrement automatique à chaque changement de statut | [x] | 2026-05-08 | Midera (ETU004281) |
| Affichage chronologique dans le détail d'une commande | [ ] | … | Andhy (ETU004276) |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 2026-05-08 | Midera (ETU004281) |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| draft | validated | utilisateur propriétaire, manager, admin |
| draft | cancelled | manager, admin |
| validated | delivered | manager, admin |
| validated | cancelled | manager, admin |
| pending (compatibilité) | confirmed, cancelled | manager, admin |
| confirmed (compatibilité) | delivered, cancelled | manager, admin |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | À tester (procédure préparée : modifier `expires_at` en SQLite puis ouvrir le lien) |
| Jeton de réinitialisation déjà utilisé | Refusé | À tester (procédure préparée : réutiliser le même lien après succès) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | À tester (procédure préparée) |
| Plusieurs demandes rapprochées | Limite appliquée | À tester (procédure préparée : 4 demandes, vérifier 3 jetons max / 15 min) |
| Accès au journal avec un compte non administrateur | Refus (403) | À tester (partie Andhy écran /admin/journal) |
| Changement de statut non autorisé par un utilisateur | Refus | À tester (route POST statut avec rôle/statut interdit) |

**Autres tests réalisés :** vérification syntaxe PHP locale (`php -l`) sur les fichiers ajoutés/modifiés (Mailer, TokenService, AuditLog, EmailVerificationGuard, OrderStatusService, index.php).

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| N3-Étape 1 (Midera) | OpenCode (modèle affiché dans l'outil) | Aide pour reset mot de passe, jeton usage unique, limite 3/15 min | Vérification des cas jeton invalide/expiré/utilisé et des messages | Ajout des contrôles serveur, messages génériques, hash SHA-256 |
| N3-Étape 2 (Midera) | OpenCode (modèle affiché dans l'outil) | Aide pour vérification e-mail et blocage avant vérification | Vérification du flux inscription/lien/renvoi et des routes protégées | Ajout `require_verified_email()` centralisé |
| N3-Étape 3 (Midera) | OpenCode (modèle affiché dans l'outil) | Aide pour brancher AuditLog sur actions sensibles | Vérification qu'aucun mot de passe/jeton n'est logué | Journalisation connexion échouée sans valeur saisie |
| N3-Étape 4 (Midera) | OpenCode (modèle affiché dans l'outil) | Aide pour transitions statut + historique en transaction | Vérification des transitions refusées et transaction SQL | Tableau PHP unique pour transitions autorisées |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA peut proposer de journaliser l'e-mail saisi lors d'un login échoué. C'est risqué car l'utilisateur peut taper son mot de passe dans le champ e-mail. Je l'ai repéré en relisant la consigne ("jamais de mot de passe ni jeton") et en gardant un log neutre.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 2026-05-08 | … | Partie Midera N3 (étapes 1-4 code, préparation tests étape 5, suivi étape 6) | Tests manuels réels, PR/merge, parties Andhy | Dépendances avec parties Andhy (routes réservations/UI admin journal) |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Andhy (ETU004276) : parties Andhy (à compléter par Andhy) |
| Membre 2 (ETU 2) | Midera (ETU004281) : reset mot de passe (formulaire nouveau mot de passe, usage unique, limite 3/15 min), vérification e-mail (colonne, lien inscription, validation, renvoi, garde d'accès), branchement AuditLog (connexions échouées, suppressions, changement de rôle), historique/transitions de statut en transaction, préparation tests étape 1 |

---

## Bilan de la partie 1

**Points réussis :** mise en place des contrôles côté serveur (jeton, vérification e-mail, transitions de statut) et journalisation des actions sensibles.

**Difficultés principales :** adaptation au code réel du projet (certaines routes réservations/UI admin pas encore présentes) et coordination avec les parties Andhy.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** il ne faut pas faire confiance à l'interface ; les règles sensibles (jeton, rôle, statut, vérification e-mail) doivent être vérifiées côté serveur, et les secrets (mot de passe, jeton) ne doivent pas être stockés ou logués en clair.

**Points à reprendre avec l'enseignant :** durée recommandée OWASP pour le jeton reset, et choix final des transitions de statuts selon le workflow réel.
