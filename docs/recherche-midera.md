# Note de recherche - Midera (brouillon)

> Brouillon d'aide. À relire, vérifier les liens, puis réécrire avec tes mots (3 à 5 lignes par piste).

## 1. Pagination côté client ou serveur
- Côté serveur : la base renvoie seulement une partie des lignes (ex. 10 par page) avec `LIMIT` et `OFFSET`. C’est mieux quand il y a beaucoup de données, car on ne charge pas tout.
- Côté client : on charge toutes les données puis on découpe l’affichage dans le navigateur. Simple pour une petite liste, mais lourd si la table grandit.
- Pour notre projet (listes de passagers/voyages), la pagination côté serveur est plus adaptée.
- Source : SQLite - SELECT/LIMIT/OFFSET : https://www.sqlite.org/lang_select.html#limitoffset

## 2. Trier et filtrer sans tout charger
- On utilise SQL pour trier/filtrer dans la base avant de renvoyer les résultats.
- `WHERE` filtre les lignes (ex. nom, date, ligne). `ORDER BY` trie (ex. date de départ). `LIMIT/OFFSET` limite le nombre de lignes.
- Cela évite de charger toute la table en PHP puis de trier à la main.
- Source : SQLite - SELECT (WHERE/ORDER BY) : https://www.sqlite.org/lang_select.html

## 3. Problème N+1
- Le problème N+1 arrive quand on fait 1 requête pour une liste (ex. 20 passagers), puis 1 requête supplémentaire pour chaque élément (ex. ses réservations). Total : 1 + N requêtes.
- C’est mauvais pour les performances car le nombre de requêtes augmente avec la taille de la liste.
- Solution : utiliser une jointure SQL (`JOIN`) ou une requête regroupée pour récupérer les données liées en une seule fois.
- Source : Wikipedia - N+1 query problem : https://en.wikipedia.org/wiki/N%2B1_query_problem

## 4. Identifiant inexistant
- Si un utilisateur demande une fiche avec un id qui n’existe pas (ex. /customers/999), l’application ne doit pas afficher une page vide ou une erreur technique.
- Il faut vérifier le résultat de la requête SQL ; si rien n’est trouvé, renvoyer une page 404.
- Le code HTTP 404 signifie que la ressource demandée n’a pas été trouvée.
- Source : MDN - 404 Not Found : https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/404

## 5. Indicateurs de tableau de bord pour une coopérative de taxi-brousse
- Le tableau de bord doit montrer quelques indicateurs utiles pour la gestion (pas trop).
- Exemples adaptés : nombre de réservations du jour, taux de remplissage des voyages, chiffre d’affaires (en ariary), voyages à venir, lignes les plus demandées.
- Les indicateurs doivent aider le gestionnaire à prendre une décision rapidement.
- Source : Nielsen Norman Group - Dashboard Design : https://www.nngroup.com/articles/dashboard-design/

## 6. Quel graphique pour quelle donnée
- Le choix dépend de la question : comparaison, évolution dans le temps, répartition.
- Barres : comparer des catégories (ex. réservations par ligne). Courbe : évolution dans le temps (ex. ventes par jour). Camembert : répartition simple (à éviter si trop de catégories).
- Il faut garder un graphique lisible, avec titres et légendes.
- Source : Data to Viz - choisir un graphique : https://www.data-to-viz.com/

## 7. Modifications du profil qui demandent une vérification
- Certaines actions sensibles doivent demander une vérification supplémentaire : changer le mot de passe, changer l’e-mail, changer le rôle.
- Pour changer le mot de passe, on demande l’ancien mot de passe avant d’enregistrer le nouveau.
- Cela limite les abus si quelqu’un utilise une session déjà ouverte.
- Source : OWASP Authentication Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html

## 8. États d’un écran
- Un écran ne doit pas gérer seulement le cas “tout va bien”.
- Il faut prévoir : état de chargement, état vide (aucune donnée), état avec données, état d’erreur.
- Exemple : liste des passagers vide -> afficher “Aucun passager” au lieu d’un tableau vide.
- Source : Nielsen Norman Group - Empty State Interface Design : https://www.nngroup.com/articles/empty-state-interface-design/

## 9. Erreurs sans détail technique
- Les messages affichés à l’utilisateur doivent être clairs et simples (quoi faire ensuite), sans détails techniques sensibles.
- On ne montre pas de message SQL, stack trace, chemin de fichier ou détails internes.
- Les détails techniques sont gardés dans les logs côté serveur pour le développeur.
- Source : OWASP Error Handling Cheat Sheet : https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html
