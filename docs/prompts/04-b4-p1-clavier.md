# B4 · P1 · Tester le parcours au clavier et avec un utilisateur

- **Branche** : `feature/tests-clavier` → `develop`
- **Fichiers** : `package.json`, `tests/navigateur.cjs`, `tests/clavier.cjs`, `tests/accessibilite.cjs`, `docs/recette.md`, `docs/accessibilite.json`, `public/assets/css/style.css` ; deuxième passe : `public/index.html`, `public/assets/js/visite.js`, `public/assets/js/pokedex.js`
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

## 3. Deuxième passe après T4 (18/12/2026)

> Refais la tâche B4 en fonction des nouveaux commits du dépôt.

Après la fusion de B4, `develop` a reçu 53 commits (T4a à T4p, A3a, K3, L4a). Le premier test clavier passait encore, mais il ne voyait pas les nouveautés. Les deux tests ont donc été étendus :

| Nouveauté de `develop` | Ce que le test vérifie maintenant |
| --- | --- |
| Carrousel des compagnons (T4c) | Flèches gauche et droite, chevron « Compagnon suivant » |
| Grotte verrouillée (T4g) | Explication dans la liste des destinations, retour au conseil |
| Message d’erreur et « Réessayer » (T4j) | Panne simulée de `api/moment.php` avec `page.route` |
| Modes paysage (T4k, T4o) | Format 844×390 dans axe-core |
| Reprise et étoile shiny (T4l) | Actualisation puis « Reprendre la progression », étoile si elle existe |
| Connexion et catalogue admin (A3a, K3, L4a) | Connexion, menu, fenêtres et signalements, au clavier et avec axe-core |

Le passage du focus vers le menu admin se fait avec Maj+Tab : `atteindre(selecteur, 'Shift+Tab')`.

## 4. Résultat

Voir [recette.md](../recette.md) : 34 commandes atteintes au clavier, et 0 violation automatique sur 65 affichages après deux corrections (nom de la liste des destinations, numéro de page du Pokédex).
