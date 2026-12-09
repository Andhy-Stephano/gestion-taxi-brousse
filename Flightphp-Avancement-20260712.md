# Suivi d'avancement du binome

> Fichier a remplir au fil du projet et a rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `...` et cocher les cases `[x]`.

## Identite du binome

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prenom) | Andhy-Stephano |
| ETU 1 (numero etudiant du membre 1) | ETU004276 |
| Membre 2 (nom, prenom) | RABEMANJATO Midera Nieferana |
| ETU 2 (numero etudiant du membre 2) | ETU004281 |
| Contexte choisi (gargote, papeterie, autre) | taxi-brousse |
| Nom du projet | Gestion taxi-brousse |
| Adresse du depot Git | https://github.com/Andhy-Stephano/gestion-taxi-brousse.git |

**Legende des statuts :** `A faire` . `En cours` . `Termine` . `Bloque`

---

## Vue d'ensemble

| # | Etape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binome | Termine | 07/12/26 |
| 2 | Environnement installe | Termine | 07/12/26 |
| 3 | Premier "Hello" avec Flight | Termine | 07/12/26 |
| 4 | Cahier des charges lu et note de recherche commencee | Termine | 07/12/26 |
| 5 | Modele de donnees et base SQLite | En cours | 07/12/26 |
| 6 | Premiere entite de bout en bout (clients) | En cours | 07/12/26 |
| 7 | Authentification et roles | Termine | 07/12/26 |
| 8 | Maquettes et retours visuels | Termine | 08/12/26 |
| 9 | Jalon de fin de seance | Termine | 09/12/26 |

---

## Etape 1 : Organisation du binome

- [x] Contexte et nom du projet choisis
- [x] Depot Git partage cree, les deux membres y ont acces
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Regles de travail ecrites (branches, messages de commit)

**Repartition du travail pour cette etape :** Andhy a cree le depot, le .gitignore et invite Midera. Midera a complete les regles de travail dans le README.

**Difficultes rencontrees :** Aucune.

---

## Etape 2 : Environnement

- [x] PHP installe (version : 8.5.1)
- [x] Composer installe (version : 2.9.8)
- [x] Extension `pdo_sqlite` presente (verifiee avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultes rencontrees et solutions trouvees :** Verification faite sous Windows avec `php -v`, `composer -V` et `php -m`. Les extensions `pdo_sqlite` et `sqlite3` sont deja actives.

---

## Etape 3 : Premier "Hello" avec Flight

- [x] FlightPHP installe
- [x] Une premiere route repond dans le navigateur
- [x] Choix de depart : minimal (barrer la mention inutile)
- [x] Le role de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requete (navigateur, route, reponse) :**

Le navigateur envoie une requete HTTP (ex: GET /) au serveur PHP. Flight lit l'URL, trouve la route correspondante dans `index.php`, puis execute la fonction associee. La fonction renvoie une reponse (texte ou HTML) qui est affichee dans le navigateur.

---

## Etape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Roles et droits de chaque role definis (tableau ci-dessous)
- [x] Reponses aux pistes de recherche commencees

**Droits par role :**

| Action | Visiteur | Utilisateur (guichetier) | Gestionnaire (chef d'agence) | Administrateur |
|---|---|---|---|---|
| Voir les voyages disponibles | Oui | Oui | Oui | Oui |
| Creer une reservation | Non | Oui | Oui | Oui |
| Gerer les passagers (ajout/modif) | Non | Oui | Oui | Oui |
| Gerer les voyages et lignes | Non | Non | Oui | Oui |
| Voir le tableau de bord | Non | Non | Oui | Oui |
| Gerer les comptes et les roles | Non | Non | Non | Oui |

**Pistes de recherche traitees :**

| Piste | Reponse en 3 a 5 lignes | Source consultee |
|---|---|---|
| Stockage securise d'un mot de passe | Il ne faut jamais enregistrer un mot de passe en clair. En PHP, on utilise `password_hash()` pour creer une empreinte (hash) avec un algorithme adapte (bcrypt/argon2 selon config), puis `password_verify()` a la connexion. Le sel est gere automatiquement. Cela protege mieux si la base est vole. | https://www.php.net/manual/fr/function.password-hash.php |
| Session ou jeton | Une session PHP garde les infos de connexion cote serveur (fichier/session store) et le navigateur garde un identifiant (cookie PHPSESSID). Un jeton (ex: JWT) est souvent envoye par le client a chaque requete, utile pour API. Pour notre site web simple en PHP, la session est plus simple et adaptee. | https://www.php.net/manual/fr/book.session.php |
| Authentification ou autorisation | L'authentification verifie qui est la personne (login/mot de passe). L'autorisation verifie ce qu'elle a le droit de faire (role). Il faut faire les deux : d'abord se connecter, ensuite controler l'acces a chaque page/action selon le role. | https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html |
| Ou verifier les droits | Les droits doivent etre verifies cote serveur sur chaque route et chaque action sensible, pas seulement en cachant un bouton dans l'interface. On peut verifier la session et le role avant d'executer le traitement. Sinon un utilisateur peut taper l'URL a la main. | https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html |
| Qu'est-ce qu'une route | Une route est une regle qui relie une URL et une methode HTTP (GET, POST...) a un code a executer. Exemple: `GET /passagers` affiche la liste. En FlightPHP, on declare les routes avec `Flight::route(...)`. | https://flightphp.com/learn/routing |
| Adresse inexistante | Si une URL ne correspond a aucune route, le serveur doit renvoyer une page 404 claire. Cela evite une page vide ou une erreur brute. En FlightPHP, on peut personnaliser cela avec `Flight::map('notFound', ...)`. | https://flightphp.com/learn/routing |
| Ou valider les donnees | Il faut valider les donnees cote serveur toujours, meme si on ajoute une validation HTML/JS cote client. Le serveur protege la base et applique les regles (champ obligatoire, format telephone, prix > 0). La validation client sert surtout au confort. | https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html |
| Double envoi de formulaire | Le double envoi arrive quand l'utilisateur clique deux fois ou recharge la page apres un POST. On peut limiter avec un token de formulaire en session, desactiver le bouton apres clic, et utiliser le pattern Post-Redirect-Get (rediriger apres traitement). | https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Redirections |
| Suppression logique ou definitive | La suppression definitive efface la ligne en base. La suppression logique garde la ligne mais la marque comme supprimee (ex: `deleted_at`). Pour un projet de gestion (passagers, reservations), la logique est souvent plus prudente pour garder l'historique. | https://owasp.org/www-community/attacks/SQL_Injection (principe de prudence donnees) / pratique courante CRUD |

---

## Etape 5 : Modele de donnees et base SQLite

- [x] Attributs, types, cles et contraintes definis pour chaque entite
- [ ] Schema du modele dessine (image ou fichier ajoute au depot)
- [x] Fichier `schema.sql` ecrit
- [x] Fichier `seed.sql` avec des donnees de demonstration
- [x] Base SQLite creee a partir des scripts
- [x] Connexion PDO fonctionnelle (code)

**Entites retenues et choix importants (cles, contraintes, suppression logique ou non) :**

Entites: `user`, `customer`, `category` (ligne), `product` (voyage), `orders` (reservation), `order_line`. Chaque table a une cle primaire `id`. Les liens utilisent des cles etrangeres (`category_id`, `customer_id`, `product_id`, etc.). On utilise `deleted_at` pour la suppression logique. Contraintes importantes: `UNIQUE` sur email/telephone, `CHECK(price > 0)`, `CHECK(seats_total > 0)`, `CHECK(seats_reserved > 0)`.

**Difficultes rencontrees :** Le dessin du schema reste a ajouter au depot (image).

---

## Etape 6 : Premiere entite de bout en bout (clients)

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/26 | ETU 1 |
| Pagination | [x] | 07/12/26 | ETU 1 |
| Detail | [x] | 07/12/26 | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | 07/12/26 | ETU 1 |
| Formulaire de creation avec validation cote serveur | [x] | 07/12/26 | ETU 2 |
| Modification | [x] | 07/12/26 | ETU 2 |
| Suppression avec confirmation | [x] | 07/12/26 | ETU 2 |

**Choix techniques justifies (organisation du code, gestion des erreurs, validation) :**

Connexion PDO centralisee dans `app/Database.php` avec mode erreur exception et `PRAGMA foreign_keys = ON`. Requetes preparees (`prepare`/`execute`) pour eviter l'injection SQL. Pagination cote serveur avec `LIMIT` et `OFFSET`. Fiche passager charge les reservations avec une jointure SQL (evite le probleme N+1). Si l'id n'existe pas, renvoi d'une page 404. Validation serveur et suppression logique pour les formulaires passager.

---

## Etape 7 : Authentification et roles

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/26 | ETU 1 |
| Connexion avec mot de passe hache | [x] | 07/12/26 | ETU 1 |
| Deconnexion | [x] | 07/12/26 | ETU 2 |
| Protection des pages selon le role | [x] | 07/12/26 | ETU 2 |
| Controle des droits sur chaque route | [x] | 07/12/26 | ETU 2 |

**Test de securite realise (exemple : changer l'identifiant dans l'adresse) et resultat :**

Test confirme avec le binome: acces refuse (403) quand un role non autorise tente d'ouvrir une page protegee.

---

## Etape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des ecrans principaux ajoutes au depot
- [x] Messages de succes et d'erreur presents
- [x] Etat \"liste vide\" present
- [x] Indicateur de chargement ou retour apres une action

**Decisions de design prises (couleurs, polices, composants) :** Menu simple en haut (Accueil, Voyages, Passagers, Connexion/Inscription). Couleurs contrastees (bleu fonce/blanc), police Arial, champs et boutons avec hauteur minimale 44 px. Messages flash vert (succes) et rouge (erreur), etats vides pour les listes.

---

## Etape 9 : Jalon de fin de seance

- [x] Depot Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite creee par script
- [x] Liste des clients affichee depuis la base

**Adresse du dernier commit : 840ada6 (feat/design, pousse sur GitHub)**

---

## Journal de seance

Une ligne par seance de travail.

| Date | Duree | Realise | Reste a faire | Blocages |
|---|---|---|---|---|
| 07/12/26 | 4h | Etapes 2-3-4-5(schema)-6(liste/detail)-7(inscription/connexion) | Seed, formulaires passager, roles/deconnexion, maquettes, README final | Verification avec le binome pour certaines parties |
| 07/12/26 | 2h | Etapes 2-3-4(recherche)-5(schema)-6(liste/detail)-7(inscription/connexion) | Formulaires passager, roles/deconnexion, maquettes, README final | Verification avec le binome pour certaines parties |
| 07/12/26 | 1h | Test local: creation base SQLite, verification routes passagers/connexion | Schema dessine, etapes 8-9 | Seed corrige pour correspondre au schema |
| 08/12/26 | 2h | Correction des conflits, mise a jour du suivi et du README, correction du seed, validation des etapes 4 et 7 | Schema dessine, maquettes et retours visuels, jalon final | Aucun |
| 08/12/26 | 1h | Ajout des maquettes (connexion, passagers, voyages, reservation) et notes d'accessibilite | Integration retours visuels dans l'app, jalon final | Aucun |
| 08/12/26 | 1h | Ajout messages flash, etats vides (passagers/voyages) et retours visuels apres actions | Jalon final (etape 9) | Aucun |
| 09/12/26 | 1h | Ajout du design CSS sur les pages, verification des livrables, mise a jour du suivi | Merge des branches et preparation rendu GitLab | Aucun |

---

## Repartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Environnement, Hello Flight, recherche , schema.sql, connexion PDO, liste/detail passager, inscription/connexion |
| Membre 2 | Seed/recherche (partie), formulaires passager, deconnexion/roles, tests |

---

## Bilan du binome

**Points reussis :** Mise en place du projet FlightPHP, base SQLite, pages passagers, authentification de base.

**Difficultes principales du projet :** Organisation du code en plusieurs fichiers et verification de la securite.

**Notions apprises sur les fondamentaux du web (routes, donnees envoyees, acces a la base) :** Une route relie une URL a du code PHP. Les formulaires envoient des donnees en POST. PDO permet d'acceder a SQLite avec des requetes preparees.

**Points a reprendre avec l'enseignant :** Controle des roles sur toutes les routes, structure MVC simple, bonnes pratiques pour les tests.





