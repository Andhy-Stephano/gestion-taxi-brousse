# Charte graphique - Gestion taxi-brousse

## Identite
- **Logo / marque** : texte « Taxi-brousse » (pas d'image lourde).
- **Ton des messages** : professionnel et rassurant, phrases courtes, pas de jargon technique.

## Couleurs
| Role | Valeur | Usage |
|---|---|---|
| Principale | `#0b5cad` | boutons principaux, liens, en-tete de tableau |
| Principale foncee | `#103a63` | barre de navigation, titres |
| Accent (succes) | `#1b7f3a` | messages de succes, badge « livree » |
| Danger | `#b00020` | erreurs, suppression, badge « annulee » |
| Fond | `#f4f7fb` | arriere-plan de page |
| Texte | `#1a1a1a` | texte courant |

## Typographie
- Police : Arial, Helvetica, sans-serif (police systeme, deja installee, chargement rapide).
- Tailles : titre `28px`, sous-titre `20px`, texte `16px` (mobile lisible sans zoom).

## Composants
- **Boutons (3 niveaux maximum)** :
  1. `.btn` (action principale, fond bleu) ;
  2. `.btn.btn-secondary` (action secondaire, fond clair) ;
  3. `.btn.btn-danger` (action destructive, rouge).
- **Champs** : hauteur minimale 44px, bordure visible, focus bleu (`outline`).
- **Tableaux** : en-tete sur fond clair, lignes separees par une bordure fine, scroll horizontal sur mobile.
- **Messages** : texte + fond colore (pas seulement la couleur), liste des erreurs.

## Accessibilite
- Boutons et liens : zone cliquable d'au moins 44x44px.
- Focus visible au clavier (`outline` bleu).
- Contraste : texte fonce `#1a1a1a` sur fond clair `#f4f7fb`, et texte blanc sur bleu `#0b5cad`.

## Responsive
- Grille fluide (`auto-fit`, `minmax`).
- Sous 700px : titres plus petits, en-tete empile, lignes de formulaire en une colonne.
