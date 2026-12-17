# B4 · P1 · Tester le parcours au clavier et avec un utilisateur

- **Branche** : `feature/tests-clavier` → `develop`
- **Fichiers** : `package.json`, `tests/navigateur.cjs`, `tests/clavier.cjs`, `tests/accessibilite.cjs`, `docs/recette.md`, `docs/accessibilite.json`, `public/assets/css/style.css`
- **Outil / modèle** : Claude Code (Claude Opus 5.5)

## 1. Prompts utilisés

### Prompt 1 : suite automatisée clavier et accessibilité

> Je suis en BUT MMI et je réalise la tâche B4 · P1 de PokéSafari (tests Playwright + `@axe-core/playwright` en Node.js CommonJS). Je dois écrire deux modules de test automatisés pour valider le parcours complet au clavier et l'accessibilité WCAG 2.2 AA : `tests/clavier.cjs` (`reducedMotion: 'reduce'`, aucun focus forcé, fonction `atteindre(selecteur)` qui appuie sur Tab jusqu'à 36 fois et vérifie le contour) et `tests/accessibilite.cjs` (`AxeBuilder`, tags `wcag2a` à `wcag22aa`, formats 1440×960 et 390×844, bilan dans `accessibilite.json`, échec si une violation).

### Prompt 2 : protocole d'essai utilisateur et recette

> Aide-moi à rédiger un protocole court d'essai utilisateur non guidé, une grille d'observation et une synthèse des résultats techniques, en précisant qu'un contrôle automatique ne vaut pas certification.

## 2. Adaptation au code de `develop`

Les scripts de départ utilisaient les sélecteurs de la version SITE-PokeSafari. Ils ont été repris avec ceux de `develop` :

| SITE | develop |
| --- | --- |
| `.version.noir` | `a[data-mode="Noir"]` |
| `[value=refuser]`, `[value=accepter]` | `#refuser-cookies`, `#accepter-cookies` |
| `#confirmer` | `#confirmer-compagnon` |
| `[data-moment=Nuit]` | `#moment` |
| `#quitter` | absent dans develop : le test finit par le passage à la nuit sur la carte |

Il a aussi fallu ajouter le lanceur `tests/navigateur.cjs`, qui n'existait pas encore.

## 3. Résultat

Voir [recette.md](../recette.md) : 18 commandes atteintes au clavier, et 0 violation automatique sur 25 affichages après correction de la taille du bouton « Retour ».
