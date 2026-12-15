# B1 · P0 · Créer le Pokédex et les fiches

- **Branche** : `feature/pokedex` → `develop`
- **Fichiers** : `public/index.php` (demandé en `index.html` dans les prompts, passé en PHP à la demande de l'équipe), `public/assets/css/fenetres.css`, `public/assets/js/pokedex.js`, `public/assets/fonts/press-start-2p-latin.woff2`
- **Outil / modèle** : Claude Code (Claude Opus 5.5)

## 1. Objectif

Structurer le panneau Pokédex et la fiche Pokémon, les mettre en forme d'après la maquette Figma et afficher une première version locale, sans appel réseau (l'API arrive à l'étape B2).

## 2. Prompts utilisés

Deux prompts itératifs ont été envoyés. La première version ne parlait pas de la maquette ; la seconde demande de suivre Figma et de signaler toute approximation.

### Prompt 1 : structure HTML du Pokédex et de la fiche

> Je suis en BUT MMI et je travaille sur le projet PokéSafari. Utilise HTML5, CSS3 et JavaScript natif, sans CMS ni framework. Je veux réaliser l'étape B1 · P0 : créer la structure HTML du panneau Pokédex et de la fenêtre modale de fiche Pokémon dans public/index.html. Avant de produire le code, consulte la maquette vivante Figma du projet […]. Respecte les écrans Pokédex et fiche présents dans cette maquette […]. Si le contenu ou les mesures exactes ne sont pas visibles, demande-moi les captures ou les liens de frame concernés au lieu d'inventer une disposition.
>
> Contraintes fonctionnelles : bouton `#ouvrir-pokedex` (`aria-controls`, `aria-expanded`, intitulé `.lecteur`) ; panneau `aside#pokedex` (header avec `h2#titre-pokedex` et `output#compteur`, `.feuillet` avec `form#recherche`, `#filtrer`, `#liste-types`, `#resultats`, `ul#collection`, footer avec `#pagination` et `#replier`) ; `dialog#fiche` (`#fermer-fiche`, `.portrait.sprite`, `.details-fiche`) ; templates `#modele-fiche`, `#modele-case`, `#modele-inconnu` (case inconnue totalement anonyme pour les lecteurs d'écran). Contraintes de fidélité visuelle et format attendu : modifier uniquement public/index.html.

### Prompt 2 : CSS et rendu local adaptés à Figma

> Je poursuis la tâche B1 · P0 […]. Utilise uniquement les composants, espacements, formes, proportions, couleurs, typographies et états visibles dans la maquette Figma. […] Modifie uniquement public/assets/css/fenetres.css et public/assets/js/pokedex.js.
>
> Contraintes CSS : panneau ancré en bas à droite, grille 3 × 3, 2 colonnes sous 680 px, superposition centrée sous 960 px, fiche plein écran en `100dvh`, portrait centré et carte en bas, états survol / focus / actif / désactivé / erreur.
> Contraintes JS : aucun `fetch`, exemples 0, 1 ou 9 fiches (compagnon exclu), clonage des templates, aucune donnée d'un Pokémon non découvert dans le DOM, ouverture de la fiche au clic, Échap, `aria-expanded`, `inert` sur mobile, retour du focus, pas de piège de focus entre la fiche et le Pokédex. Format : modifications exactes, écarts Figma / code, checklist de validation.

## 3. Résultat et validation

- Valeurs reprises du relevé Figma (`/mnt/project-files/maquette-pokedex/releve-pokedex.md`) : panneau 572 px, coque `#962924`, écran `#F7EDDC`, cases 158 × 121 avec gap 16, bordures pixel en 4 couches, cartouche N° / types `#19273E` rayon 4 px, police Press Start 2P (hébergée localement, sous-ensemble latin, 12 Ko).
- Exemples : `index.php?exemple=0`, `?exemple=1` (par défaut, comme la maquette) et `?exemple=9`.
- Testé dans Chromium (1440 × 960 et 390 × 844) : compteur 0/9, 1/9, 9/9 ; cases inconnues sans nom ; Échap ferme d'abord le menu des types, puis la fiche (focus rendu à la case), puis le panneau (focus rendu à `#ouvrir-pokedex`) ; arrière-plan `inert` en superposition ; aucune erreur console.

## 4. Écarts avec la maquette (approximations signalées)

- **Icône Pokédex replié** : l'image « Pack PokéSafari · 7 » n'est pas exportée dans le dépôt. Le bouton est dessiné en CSS aux mêmes dimensions (124 × 158, 54 × 69 sur mobile) en attendant l'image.
- **Sprites** : aucune illustration Pokémon dans le dépôt. Les exemples utilisent des SVG de remplacement intégrés (pas de requête, pas de 404).
- **États 0/9 et 9/9** et **Pokédex ouvert sur mobile** : non dessinés dans Figma, déduits de l'état 1/9 (0/9 = 9 cases « ? » et un message, 9/9 = 9 cases ; mobile = superposition centrée en 2 colonnes).
- **Coins en escalier** : réalisés avec `clip-path`, qui coupe aussi le contour aux angles. Le focus clavier est donc dessiné à l'intérieur du composant (`outline-offset` négatif).
- **Pokédex ouvert** : le bouton d'ouverture est masqué (`visibility: hidden`) comme dans la maquette, où le panneau remplace l'icône ; il reste annoncé `aria-expanded="true"`.
- **Menu des types** : il s'ouvre, se ferme et mémorise le choix, mais le filtrage et la recherche seront branchés sur l'API à l'étape B2.
