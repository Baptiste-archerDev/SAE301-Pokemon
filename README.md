# SAE301-Pokemon

SAE 301 « Développer des parcours utilisateur au sein d'un SI », BUT MMI, 2026-2027.

## Le projet

Un site web dynamique qui propose une **visite virtuelle adaptative** sur le thème de Pokémon. Le visiteur personnalise son parcours (profil, durée, thème) et ajoute des informations au fil de la visite. Un back-office permet de gérer les contenus et de modérer les contributions.

**URL du site en ligne :** à compléter

## Fonctionnalités attendues

| Côté visiteur | Côté administration |
| --- | --- |
| Choix et personnalisation du parcours | CRUD des lieux, étapes et parcours |
| Affichage dynamique des étapes | Modération des contributions |
| Ajout de contributions | Statistiques et parcours enregistrés |

## Choix techniques

À valider par le groupe avant le rendu intermédiaire.

- Front : HTML, CSS, JavaScript (AJAX avec `fetch`, templates HTML)
- Back : PHP orienté objet, API REST en JSON
- Base de données : MySQL
- CMS non autorisé

## Branches

| Branche | Contenu |
| --- | --- |
| `main` | Version stable, celle qui est mise en ligne et rendue |
| `develop` | Intégration du travail de toute l'équipe |
| `feature/conception` | Cahier des charges, parcours utilisateur, wireframes, charte, UML |
| `feature/base-de-donnees` | Schéma SQL et données de test |
| `feature/back-poo` | Classes PHP, connexion à la base (singleton) |
| `feature/api` | API REST |
| `feature/front-integration` | Pages responsives |
| `feature/parcours-visiteur` | Personnalisation, étapes en AJAX, contributions |
| `feature/administration` | Back-office : CRUD, modération, statistiques |
| `feature/qualite` | Accessibilité, éco-conception, SEO, mentions légales, tests |

### Nommage

Format : `type/nom-en-francais`, en minuscules, sans accents, mots séparés par des tirets.

- `feature/` : nouvelle fonctionnalité ou nouveau lot de travail
- `fix/` : correction d'un bug, à partir de `develop`
- `hotfix/` : correction urgente du site en ligne, à partir de `main`

### Méthode de travail

1. Se placer sur sa branche et récupérer les nouveautés :
   ```bash
   git switch feature/api
   git pull
   git merge origin/develop
   ```
2. Faire des commits petits et réguliers : `type: description`
   (`feat`, `fix`, `docs`, `style`, `refactor`, `test`).
   Exemple : `feat: ajoute la route de liste des étapes`
3. Pousser, puis ouvrir une Pull Request vers `develop`.
4. Un autre membre relit avant la fusion.
5. Fusionner `develop` dans `main` à chaque jalon, avec un tag (`v1.0`, `v2.0`).

Chaque membre commit **avec son propre compte** : l'absence de participation entraîne un gros malus individuel.

## Organisation de l'équipe

| Membre | Rôle | Branches principales |
| --- | --- | --- |
| à compléter | | |
| à compléter | | |
| à compléter | | |
| à compléter | | |
| à compléter | | |

Suivi en méthode agile : à compléter (lien vers le tableau GitHub Projects ou Trello).

## Échéances

| Date | Rendu |
| --- | --- |
| 14/12/2026, 8h15 | Rendu intermédiaire : gestion de projet, wireframes, cahier des charges, choix techniques, UML |
| 18/12/2026, 18h00 | Site (tag `v1.0`) |
| 05/01/2027, 18h00 | Code finalisé et optimisé (tag `v2.0`) |
| 06/01/2027 | Soutenance, puis démarche et valorisation avant 23h59 |

## Usage de l'IA

Le sujet demande de conserver tous les prompts utilisés pour l'architecture, les données et les tests, et de les justifier si nécessaire. Les ranger dans `docs/prompts/`.

## Mentions légales

Projet étudiant à but pédagogique, non commercial et non affilié à Nintendo, Game Freak, Creatures ou The Pokémon Company. Pokémon et les noms associés sont des marques de leurs propriétaires respectifs.
