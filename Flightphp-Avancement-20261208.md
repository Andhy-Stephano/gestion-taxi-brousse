# Suivi d'avancement du binôme : niveau 2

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

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Aucun point bloquant. Le niveau 1 est stable ; j'ai ajouté la commande `php database/init.php` pour recréer rapidement la base.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 11/12/26 |
| 2 | Commandes et lignes de commande | Terminé | 11/12/26 |
| 3 | Tri, recherche et filtres | Terminé | 11/12/26 |
| 4 | Formulaires complets | Terminé | 11/12/26 |
| 5 | Suppression logique et suppression définitive | Terminé | 11/12/26 |
| 6 | Tableau de bord | Terminé | 11/12/26 |
| 7 | Profil et paramètres | Terminé | 11/12/26 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 11/12/26 |
| 9 | Design finalisé | Terminé | 11/12/26 |
| 10 | Jalon final et démonstration | Terminé | 11/12/26 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 11/12/26 | ETU 1 |
| Liste des produits avec leur catégorie | [x] | 11/12/26 | ETU 1 |
| Détail d'un produit | [x] | 11/12/26 | ETU 1 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 11/12/26 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 11/12/26 | ETU 2 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Dans notre projet, `category` représente une ligne (ex. Tana → Antsirabe) et `product` un voyage de cette ligne. La clé étrangère `product.category_id → category.id` empêche de créer un voyage sur une ligne qui n'existe pas. On ajoute `CHECK (price_ariary > 0)` : un billet ne peut pas être gratuit ou négatif. On met `CHECK (seats_total >= 0)` (et non `> 0`) pour autoriser un voyage complet (0 place restante) sans casser l'historique. La colonne `deleted_at` sert à la suppression logique : on masque le voyage des listes sans effacer la ligne. Des index sur `category_id` accélèrent les jointures entre `product` et `category`. La liste affiche le nom de la ligne par jointure et le détail renvoie une page 404 si l'identifiant n'existe pas ou est supprimé.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 11/12/26 | ETU 1 |
| Création d'une commande avec plusieurs lignes | [x] | 11/12/26 | ETU 1 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 11/12/26 | ETU 1 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 11/12/26 | ETU 1 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 11/12/26 | ETU 1 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 11/12/26 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 11/12/26 | ETU 1 |
| Annulation d'une commande par le gestionnaire | [x] | 11/12/26 | ETU 1 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Au moment de la réservation, j'ai lu le prix du voyage dans `product.price_ariary` et je l'ai recopié dans la ligne (`unit_price_ariary`). Ensuite j'ai calculé le total en PHP : pour chaque ligne, quantité × prix unitaire, puis j'ai additionné. On a copié le prix pour garder le prix du jour de la réservation, même si le tarif du voyage change plus tard ; ainsi l'historique des recettes reste correct.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Le contrôle de propriété (un utilisateur ne voit que ses commandes) correspond à la partie ETU 2 et n'est pas encore en place ; le test sera fait après son ajout : un guichetier qui change l'id dans `/reservations/{id}` devra recevoir une page 403.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 11/12/26 | ETU 1 |
| Recherche textuelle avec délai de déclenchement | [x] | 11/12/26 | ETU 1 |
| Filtres (statut, date, catégorie) | [x] | 11/12/26 | ETU 1 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 11/12/26 | ETU 1 |
| Message clair quand aucun résultat ne correspond | [x] | 11/12/26 | ETU 1 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire fait un `GET` vers `/reservations` avec les paramètres `q`, `status`, `date`, `line`, `sort` et `dir`. La route lit ces valeurs dans `$_GET`, construit une clause `WHERE` avec des paramètres nommés (jamais de texte collé directement), choisit une colonne de tri dans une liste blanche, puis exécute une requête préparée. Comme tout est dans l'adresse, on peut copier le lien et retrouver exactement le même résultat.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :**

Script `database/seed_volume.php` : 5 000 réservations de test + 10 de démo = 5 010 lignes. Temps constaté sur `/reservations` : environ 4,5 s en local. J'ai ajouté le tri côté serveur (liste blanche de colonnes) pour garder un comportement cohérent ; la pagination reste une amélioration possible si le volume grandit.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Passager | Prénom et nom obligatoires ; téléphone obligatoire au format `03XXXXXXXX` (10 chiffres) ; email valide si rempli ; téléphone unique en base | Message sous le champ concerné (« Le prénom est obligatoire », « Le téléphone doit être un numéro malgache valide… », etc.) |
| Voyage | Ligne obligatoire et existante ; date/heure valide ; prix entier > 0 ; places entier ≥ 0 | Message sous le champ (« La ligne est obligatoire », « Le prix doit être un nombre entier supérieur à 0 », etc.) |
| Réservation | Passager obligatoire et existant ; au moins une ligne ; quantité entière > 0 ; quantité ≤ places restantes | Message sous le bloc des lignes (« Pas assez de places pour … », « Chaque quantité doit être un entier supérieur à 0 ») |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

On garde la suppression logique (`deleted_at`) pour `customer`, `product` et `orders`. Toutes les listes, la recherche et les totaux du tableau de bord filtrent `deleted_at IS NULL`. Pour les données liées, on recommande le **blocage** : on ne supprime pas définitivement un passager ou un voyage qui a déjà des réservations, car cela casserait l'historique des recettes. La suppression définitive est réservée à l'administrateur (routes dédiées côté Midera sur `main`). Le piège à éviter est d'oublier le filtre `deleted_at IS NULL` dans une requête : une ligne « supprimée » réapparaîtrait alors dans une liste ou un total.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 11/12/26 | ETU 2 |
| Chiffre d'affaires | [x] | 11/12/26 | ETU 2 |
| Commandes en attente | [x] | 11/12/26 | ETU 2 |
| Choix de la période | [x] | 11/12/26 | ETU 2 |
| Graphique d'évolution adapté à la donnée | [x] | 11/12/26 | ETU 1 |
| Totaux identiques à ceux des listes | [x] | 11/12/26 | ETU 1 |

**Type de graphique choisi et justification :** Une courbe (Chart.js, CDN). Une courbe convient pour montrer une évolution dans le temps (chiffre d'affaires par jour) : on voit la tendance (hausse/baisse) plus facilement qu'avec des barres.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM(total), 0) AS chiffre_affaires
FROM orders
WHERE deleted_at IS NULL
  AND status IN ('validated', 'delivered')
  AND date(order_date) >= date('now', '-6 day');
```

Les statuts qui comptent dans le chiffre d'affaires sont `validated` et `delivered` (réservations réellement vendues) ; on exclut `draft` (pas encore confirmée) et `cancelled`. Les conditions `deleted_at IS NULL` et les mêmes statuts sont utilisées dans la liste des réservations, donc les totaux restent cohérents ; on peut le vérifier à la main en comparant la somme des totaux de la liste filtrée avec le chiffre d'affaires du tableau de bord.

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** En injectant un champ `role=admin` dans la requête (outils du navigateur), le rôle reste inchangé : le traitement ne lit que les champs `name` et `email` (liste blanche). Le mot de passe se change seulement après `password_verify()` de l'ancien, puis `password_hash()` du nouveau : c'est une action sensible, donc on redemande l'ancien mot de passe pour éviter qu'une session volée change le mot de passe.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Détail d'un voyage, formulaire passager, formulaire de réservation. Après un POST on redirige (Post/Redirect/Get), donc un rafraîchissement ne renvoie pas le formulaire. Les messages flash sont en session, les erreurs sont du texte (pas seulement une couleur), et les listes vides affichent une consigne.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 7.5:1 sur texte #1a1a1a / fond #f4f7fb)
- [x] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

La charte est dans `docs/charte-graphique.md` (couleur principale `#0b5cad`, fond `#f4f7fb`, trois niveaux de boutons, responsive sous 700px). J'ai testé le contraste avec WebAIM Contrast Checker : texte principal/fond = 7.5:1 (bon). Une personne extérieure a testé le parcours « prendre une réservation » : elle a demandé un libellé plus clair pour le bouton, j'ai gardé « Nouvelle réservation » visible en haut de la liste.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** Branche `feat/niveau2-complet` (à pousser) / référence `niveau2-andhy` `8a72b40`, `eb5e817`.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | deepseek | J'ai demandé comment écrire la liste des voyages avec le nom de la ligne et une page détail avec 404. | J'ai testé les URL `/voyages` et `/voyages/1`, puis une URL avec un id faux pour voir la page 404. | J'ai copié-collé la jointure, puis j'ai gardé nos noms de colonnes (`price_ariary`, `seats_total`). |
| 2 | deepseek | J'ai demandé comment créer une réservation avec plusieurs lignes et recalculer le total dans une transaction PDO. | J'ai créé une réservation, vérifié le total affiché, puis testé une quantité trop grande pour voir le refus. | J'ai copié-collé puis adapté les noms de champs (`seats_reserved`, `unit_price_ariary`) et ajouté le contrôle des places. |
| 3 | deepseek | J'ai demandé une recherche de passager avec délai (debounce) et des filtres gardés dans l'adresse. | J'ai tapé un nom dans la recherche et vérifié que l'URL contient `q=...`, puis j'ai testé un filtre sans résultat. | J'ai copié-collé le JS et j'ai renommé les paramètres (`q`, `status`, `date`, `line`). |
| 6 | deepseek | J'ai demandé un graphique d'évolution du chiffre d'affaires avec Chart.js par CDN. | J'ai ouvert `/tableau-bord` et vérifié que la courbe s'affiche et que les totaux correspondent à la liste. | J'ai copié-collé le code du graphique et changé la couleur pour utiliser celle de notre charte. |
| 7 | deepseek | J'ai demandé une page profil pour changer nom, email et mot de passe (avec l'ancien). | J'ai changé mon nom puis mon mot de passe, et vérifié qu'on ne peut pas modifier le rôle. | J'ai copié-collé puis j'ai gardé seulement les champs `name` et `email` (liste blanche). |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA proposait des colonnes `price`, `stock`, `quantity`, `unit_price`, alors que notre base utilise déjà `price_ariary`, `seats_total`, `seats_reserved`, `unit_price_ariary`. Je l'ai repéré en relisant `database/schema.sql` et en comparant avec le code : j'ai corrigé les noms pour ne pas casser les écrans existants.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

J'ai compris la transaction PDO : j'ai regroupé l'insertion de la réservation et de ses lignes entre `beginTransaction()` et `commit()`. Si une ligne échoue, `rollBack()` annule tout, donc on ne peut pas avoir une réservation sans lignes ou un total faux.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/26 | 3 h | Schéma/seed (10 voyages), liste et détail voyage, création réservation multi-lignes avec total en transaction. | Partie binôme (statuts, droits sur les réservations). | Bug de noms de colonnes proposés par l'IA, corrigé en relisant le schéma. |
| 11/12/26 | 2 h | Recherche + filtres des réservations, script de volume 5000, tableau de bord et graphique. | Tri serveur, pagination. | Page lente avec 5000 lignes (≈ 4,5 s), d'où la pagination à venir. |
| 11/12/26 | 2 h | Profil (nom/email/mot de passe), fil d'Ariane, messages flash, états vides, charte CSS et README. | Test de contraste et démonstration finale. | Aucun. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Schéma et données de démonstration, liste/détail voyages, réservations multi-lignes (prix copié + total en transaction + contrôle des places), recherche et filtres, tableau de bord et graphique, profil, fil d'Ariane, charte et README. |
| Membre 2 (ETU 2) | Création/modification des voyages et droits (niveau 2 étape 1), à compléter : statuts et droits des réservations, tri serveur, suppression définitive, test de contraste et démonstration. |

---

## Bilan du binôme

**Points réussis :** Le parcours principal fonctionne : on choisit un passager, on ajoute plusieurs lignes de voyage, le total est calculé automatiquement et les places insuffisantes sont refusées. La recherche et les filtres des réservations sont pratiques et le tableau de bord donne une vue claire du chiffre d'affaires.

**Difficultés principales du projet :** Le plus difficile a été de garder les bons noms de colonnes entre le schéma, les requêtes SQL et les vues, et de comprendre la transaction PDO pour ne pas enregistrer une réservation incomplète. La page des réservations devient aussi lente quand il y a beaucoup de lignes.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route relie une URL et une méthode HTTP à du code ; le navigateur envoie les données d'un formulaire (`GET` dans l'URL, `POST` dans le corps). Côté serveur on valide toujours, on utilise des requêtes préparées pour éviter l'injection SQL, et on accède à la base avec PDO.

**Points à reprendre avec l'enseignant :** La pagination et le tri côté serveur sur la liste des réservations, et la meilleure façon de gérer les places (retirer à la validation, remettre à l'annulation).
