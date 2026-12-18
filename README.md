# PokéSafari

SAE 301 « Développer des parcours utilisateur au sein d'un SI », BUT MMI, 2026-2027.

**URL du site en ligne :** https://ws-8ba6c.sitequest.eu/

## Liens du projet

- [Maquettes Figma](https://www.figma.com/design/QKs4aDTzZnnYHnrQMy2B4j/SAE-301---Pok%C3%A9mon?node-id=0-1&t=G2hRJf2YSIahSA44-1) : parcours utilisateurs, MCD (Merise), schéma relationnel (MLD) et diagramme de classes UML
- [Trello, sprint 1](https://trello.com/b/2Vs1DXRu/sae-301-pok%C3%A9mont)
- [Trello, sprint 2](https://trello.com/b/5JFIRTOA/sae-301-pok%C3%A9mon-sprint-2)
- [Crédits des animations de survol](docs/credits-animations.md)

## Sommaire

1. [Le projet](#1-le-projet)
2. [Ce que le visiteur peut choisir](#2-ce-que-le-visiteur-peut-choisir)
3. [Besoins des visiteurs](#3-besoins-des-visiteurs)
4. [Fonctionnalités](#4-fonctionnalités)
5. [Choix techniques](#5-choix-techniques)
6. [Contraintes fonctionnelles](#6-contraintes-fonctionnelles)
7. [Règles de gestion](#7-règles-de-gestion)
8. [Travail en équipe avec Git](#8-travail-en-équipe-avec-git)
9. [Organisation et échéances](#9-organisation-et-échéances)

## 1. Le projet

PokéSafari est un site de visite virtuelle en 2D inspiré de Pokémon Noir et Blanc. Le visiteur choisit une destination sur la carte, explore une illustration du lieu et découvre les Pokémon qui y vivent. Un compagnon l'accompagne pendant la visite, lui raconte des anecdotes sur le lieu et le guide vers les découvertes qui lui manquent.

La carte contient quatre lieux accessibles dès le départ et une grotte légendaire à débloquer. Dans chacun des quatre lieux ouverts, une rencontre est possible le jour et une autre la nuit. Le but de la visite est de compléter son Pokédex et de découvrir le Pokémon légendaire du mode choisi.

## 2. Ce que le visiteur peut choisir

- **Le mode Noir ou Blanc.** Ce choix change certaines rencontres et la découverte secrète à la fin de la visite. La progression est enregistrée pour chaque mode.
- **Le compagnon.** Le visiteur choisit un compagnon parmi trois. Le compagnon apparaît en bas à gauche et ses anecdotes varient selon le lieu et le compagnon choisi.
- **Le moment de la journée.** Le visiteur passe du jour à la nuit depuis la carte ou un lieu. Ce réglage change l'ambiance du décor et la rencontre proposée.
- **Les lieux et l'ordre de visite.** Le visiteur peut ouvrir les lieux accessibles dans l'ordre qu'il souhaite, revenir sur la carte et reprendre son exploration à son rythme.

## 3. Besoins des visiteurs

| Besoin | Formulation du point de vue du visiteur |
| --- | --- |
| Me repérer dans la région | « Je veux voir quels lieux je peux visiter et choisir celui qui m'intéresse. » |
| Découvrir ce qui rend un lieu particulier | « Je veux comprendre ce que j'observe dans le paysage et découvrir une anecdote sur cet endroit. » |
| Personnaliser ma visite | « Je veux choisir mon compagnon et voir un lieu de jour ou de nuit. » |
| Être guidé pendant l'exploration | « Quand j'ai trouvé un Pokémon, je veux savoir ce qu'il me reste à découvrir et où je peux aller ensuite. » |
| Retrouver mes découvertes | « Je veux consulter les Pokémon que j'ai observés et retrouver une espèce par son nom ou son type. » |
| Comprendre ma progression | « Quand une grotte est verrouillée, je veux savoir ce qu'il me manque pour y accéder. » |

## 4. Fonctionnalités

### Côté visiteur

- **Préparation de la visite.** Le visiteur choisit sa version, Pokémon Noir ou Pokémon Blanc, puis l'un des trois compagnons. La version détermine la découverte légendaire finale. Le compagnon détermine les anecdotes racontées pendant la visite. À la première ouverture du choix des compagnons, il y a 1 chance sur 500 (0,2 %) que l'un des trois apparaisse en shiny. Le visiteur choisit librement parmi les trois. Recharger la page garde le même résultat.
- **Carte interactive.** La carte en 2D présente quatre lieux ouverts et une grotte légendaire. Le visiteur choisit lui-même où aller. Sélectionner un point ouvre la scène du lieu. La grotte affiche un cadenas tant que les huit découvertes ordinaires ne sont pas dans le Pokédex.
- **Visite d'un lieu.** La scène présente le paysage, une courte description du lieu et deux Pokémon à découvrir. Le compagnon affiche une anecdote sur l'endroit. Cliquer sur un Pokémon ouvre sa fiche descriptive avec son nom, son type et le bouton « Ajouter au Pokédex ».
- **Choix jour / nuit.** Le visiteur sélectionne le jour ou la nuit sur la carte. Le décor et le Pokémon rencontré changent selon le moment choisi.
- **Compagnon et conseils.** Le compagnon raconte des anecdotes et suggère une rencontre à découvrir. Quand le lieu est terminé, il propose un autre lieu.
- **Fiches et Pokédex.** Le Pokédex affiche les fiches déjà découvertes et leur nombre. La barre de recherche permet de saisir tout ou partie d'un nom, ou le numéro exact d'un Pokémon. Le filtre par type peut être utilisé seul ou avec la recherche. Si aucun résultat ne correspond, le Pokédex affiche un message. Une fiche est enregistrée une seule fois par visite.
- **Animations de survol et accessibilité motrice.** Le survol ou le focus clavier des cartes compagnons et de la rencontre déclenche les animations WebP prévues (avec retour à l'image d'origine), tout en restant désactivées si la préférence système `prefers-reduced-motion: reduce` est active.
- **Découverte légendaire.** Après les huit découvertes ordinaires, la grotte s'ouvre. Le visiteur y rencontre Reshiram ou Zekrom selon le mode Noir ou Blanc.
- **Progression et grotte.** La carte indique la condition pour ouvrir la grotte. Le visiteur retrouve sa progression dans le même navigateur.
- **Notes d'observation.** Le visiteur peut écrire une note personnelle sur un lieu. Il la retrouve dans ses notes dès l'envoi, quel que soit son statut. L'administrateur peut la lire pour la vérifier.

### Côté administration

- **Gestion des lieux.** L'administrateur peut créer, consulter, modifier et supprimer un lieu de la carte d'Unys. Pour chaque lieu, il renseigne son nom, sa position sur la carte, sa description et son illustration de jour et, si elle existe, son illustration de nuit. Il lui associe les deux Pokémon à découvrir et les anecdotes propres à chaque compagnon.
- **Gestion des rencontres et des anecdotes.** L'administrateur choisit quel Pokémon apparaît dans chaque lieu selon le mode et le moment de la journée. Il gère aussi les anecdotes par lieu et par compagnon. Le compagnon suggère la suite selon les découvertes restantes. Le visiteur choisit librement son prochain lieu.
- **Fiches Pokémon.** L'administrateur peut ajouter, consulter, modifier et supprimer les fiches Pokémon.
- **Modération des notes.** L'administrateur lit les notes des visiteurs et choisit de les valider ou de les refuser. Les notes restent personnelles.
- **Statistiques.** L'administrateur consulte les visites enregistrées et les statistiques, comme le nombre de visites par mode et les découvertes les plus fréquentes.

## 5. Choix techniques

### Langages et bibliothèques

L'interface utilise HTML pour les pages, CSS pour la mise en page et les effets Jour / Nuit, et JavaScript pour les interactions. La carte est une image 2D. La position des boutons est définie en pourcentage (`position`) pour qu'ils restent au bon endroit quand la carte change de taille. Le clic, le clavier et le tactile utilisent les mêmes boutons.

Le serveur utilise PHP 8.4 en programmation orientée objet. Les classes séparent les règles du parcours, la sauvegarde des découvertes et la modération (les notes). La classe `ConnexionBDD` réunit les paramètres de connexion et utilise PDO avec le pilote `pdo_mysql`. Les données saisies sont envoyées à MySQL par des requêtes préparées.

Les pages utilisent JavaScript natif et la fonction `fetch()` pour les échanges AJAX. Le lieu, le Pokédex et ses filtres se mettent à jour sans recharger toute la page. Les fiches et les lignes du Pokédex réutilisent des modèles HTML avec la balise `<template>`. La carte utilise des boutons HTML et du CSS.

CMS non autorisé.

### Base de données MySQL

Chaque table a un identifiant interne. Les champs qui finissent par `_id` relient les tables. Les illustrations restent dans le dossier du site : la base garde le chemin vers chaque fichier.

Le schéma relationnel (MLD), le MCD (Merise) et le diagramme de classes UML sont dans Figma.

| Table | Informations enregistrées |
| --- | --- |
| `compagnons` | Nom, illustration normale et illustration shiny si elle existe. |
| `lieux` | Nom, description, position, image de jour, image de nuit facultative, catégorie et état actif. |
| `pokemons` | Nom, numéro du Pokédex, type principal, second type facultatif, description, image, catégorie et état actif. |
| `rencontres` | Lieu, Pokémon, mode Noir ou Blanc, moment Jour, Nuit ou indifférent, condition d'accès et état actif. |
| `anecdotes` | Lieu, compagnon et texte de l'anecdote. |
| `visites` | Empreinte de l'identifiant du navigateur, mode, compagnon choisi, moment, date de début, état du tirage et compagnon proposé en shiny. |
| `decouvertes` | Visite, Pokémon, rencontre et date de découverte. |
| `observations` | Visite, lieu, texte, date, statut (en attente, validée ou refusée) et administrateur qui a traité la note, s'il y en a un. |
| `administrateurs` | E-mail et empreinte du mot de passe. |

Une visite est enregistrée par navigateur et par mode. Elle commence quand le visiteur ouvre le choix des compagnons. La base garde le résultat du tirage, même quand aucun shiny ne sort. Le compagnon choisi est enregistré à la confirmation. Si le visiteur choisit celui qui lui a été proposé en shiny, le site affiche son image shiny.

Une clé unique empêche d'ajouter deux fois la même fiche à la même visite. Le numéro affiché dans le Pokédex et l'identifiant interne sont deux champs distincts, ce qui permet de gérer les formes d'un même Pokémon : deux formes peuvent avoir le même numéro dans le Pokédex, mais chacune a son propre identifiant dans la base pour que le site puisse les distinguer.

La recherche porte sur les fiches déjà découvertes dans le mode en cours. Elle accepte une partie du nom ou un numéro exact. Le filtre par type fonctionne seul ou avec la recherche et tient compte des deux types de la fiche quand elle en a deux.

### API du site

Le navigateur appelle les fichiers PHP du dossier `api`. Une requête GET lit les données. Une requête POST envoie une action, comme ajouter une découverte. L'API répond en JSON, un format simple à lire en JavaScript. Le site utilise ses propres données dans MySQL pour les fiches, les rencontres et la progression.

| Requête | Rôle |
| --- | --- |
| `POST /api/visite.php` | Démarrer ou reprendre une visite Noir ou Blanc, envoyer le résultat du tirage shiny à l'écran de choix et enregistrer le compagnon quand le visiteur confirme. |
| `GET /api/carte.php` | Charger les lieux, les cadenas et l'avancement de la visite. |
| `POST /api/moment.php` | Enregistrer le choix Jour / Nuit. |
| `GET /api/lieu.php?id=…` | Charger les images, la description, l'anecdote, la rencontre disponible et les notes personnelles de la visite en cours. |
| `POST /api/decouvertes.php` | Ajouter une rencontre au Pokédex et renvoyer le compteur mis à jour. |
| `GET /api/pokedex.php?q=…&type=…` | Chercher par nom ou numéro et filtrer les fiches par type. |
| `POST /api/observations.php` | Enregistrer une note personnelle sur un lieu et la mettre en attente de vérification. |
| `GET /api/admin/contenus.php` | Consulter les contenus et les notes à traiter. |
| `POST /api/admin/contenus.php` | Créer, modifier ou retirer un contenu, valider ou refuser une note. |
| `GET /api/admin/statistiques.php` | Consulter le nombre de visites par mode et les découvertes les plus fréquentes. |

Le serveur retrouve la visite depuis le cookie du navigateur. Il vérifie le mode, le lieu, le moment et les découvertes déjà faites avant d'ajouter une rencontre ou d'ouvrir la grotte. Il enregistre les notes comme du texte et retrouve les notes personnelles à partir de la visite et du cookie. Le visiteur les voit dès l'envoi. L'administrateur les retrouve dans le back-office pour les vérifier.

### Connexion administrateur

L'administrateur ouvre `admin/connexion.php` et saisit son e-mail et son mot de passe. Le compte est créé par l'équipe via un script exécuté en ligne de commande. PHP enregistre une empreinte du mot de passe avec `password_hash()`.

À la connexion, `password_verify()` vérifie le mot de passe. S'il est bon, PHP ouvre une session avec un nouvel identifiant. La session permet au serveur de reconnaître l'administrateur quand il change de page.

Le serveur vérifie que l'administrateur est connecté avant d'ouvrir une page du back-office ou d'accepter une action. Pour valider ou refuser une note, par exemple, le formulaire envoie aussi un code de sécurité appelé jeton CSRF. Le serveur compare ce code à celui qu'il a créé pour cette session. Si le code manque ou ne correspond pas, le serveur refuse l'action. Cela empêche une autre page web de changer le statut d'une note à la place de l'administrateur.

La déconnexion ferme la session. Le cookie n'est pas lisible par JavaScript et il est transmis uniquement en HTTPS sur le site en ligne.

Le visiteur explore sans compte. Un cookie séparé contient un identifiant aléatoire qui permet de retrouver son Pokédex dans le même navigateur.

### Installation et organisation du code

Pour le développement en local, le projet utilise PHP 8.4, le pilote `pdo_mysql`, MySQL et Git. Depuis le dossier du projet, cette commande démarre le site :

```bash
php -S localhost:8000 -t public
```

Les fichiers sont rangés par rôle :

| Emplacement | Contenu |
| --- | --- |
| `public/index.html` | Page d'accueil |
| `public/assets/css/style.css` | Mise en page |
| `public/assets/js/` | Interactions (par exemple `carte.js` et `pokedex.js`) |
| `public/assets/images/` | Carte et illustrations, avec des sous-dossiers pour les lieux, les compagnons et les Pokémon |
| `public/admin/` | Pages du back-office |
| `public/api/` | Points d'entrée de l'API |
| `src/` | Classes PHP privées |
| `sql/schema.sql` | Création des tables |
| `sql/donnees-test.sql` | Lieux, compagnons, fiches et rencontres pour tester un premier parcours |

Les fichiers SQL peuvent être importés avec MySQL ou phpMyAdmin.

La mise en ligne utilise un serveur PHP avec MySQL et HTTPS. Le dossier `public` est la seule partie publiée. Les identifiants de connexion à la base restent dans la configuration du serveur, en dehors du dépôt Git.

Le développement commence par un lieu, avec ses rencontres de jour et de nuit et leur ajout au Pokédex. Les autres lieux et la grotte sont ajoutés ensuite. La dernière étape couvre le back-office, la modération et les statistiques.

### Écoconception et vérifications du site

- **Images.** La carte et les scènes utilisent des images WebP compressées, avec une taille adaptée au téléphone et à l'ordinateur. La carte principale se charge à l'accueil. Les scènes se chargent quand le visiteur ouvre un lieu et les miniatures du Pokédex se chargent quand elles approchent de l'écran.
- **Jour et nuit.** JavaScript change une classe CSS pour adapter l'ambiance. Une seconde image est utilisée seulement quand le décor de nuit a besoin d'une illustration différente. Le serveur enregistre le moment choisi pour garder la rencontre cohérente avec l'écran.
- **Requêtes et cache.** Le site charge le lieu demandé et met à jour seulement la partie de l'écran qui change. La recherche attend que le visiteur ait fini de taper avant d'envoyer la requête. Le navigateur peut garder en cache les images et les fichiers CSS et JavaScript. Le Pokédex, la progression et les réponses du back-office restent propres à la visite ou à la session.
- **Code et accessibilité.** Le HTML utilise des titres, des boutons et des formulaires avec des libellés. Les images utiles ont un texte de remplacement et le focus du clavier reste visible. Le CSS source reste lisible et la version publiée est minifiée. La version publiée est testée avec la console ouverte pour repérer les erreurs et retirer les messages de débogage.
- **Contrôle avant mise en ligne.** Les tests portent sur l'accueil, un lieu et le Pokédex, sur téléphone et sur ordinateur. Les outils du navigateur servent à mesurer le poids des pages, le nombre de requêtes et le temps de chargement. Ils permettent aussi de vérifier le chargement des scènes et le cache.

### Modélisation et tests

Les diagrammes sont dans Figma.

- **Diagramme de classes UML.** Il présente les classes de PokéSafari, leurs attributs, leurs méthodes et les liens entre elles. Une visite a un compagnon après confirmation. Elle peut proposer un shiny et contenir de zéro à neuf découvertes. Chaque découverte appartient à une seule visite. Une rencontre relie un lieu à un Pokémon et précise le mode, le moment et la condition d'accès.
- **MCD.** Il montre les données du site et leurs liens. Une visite peut proposer un compagnon shiny et enregistrer le compagnon choisi. Elle peut aussi contenir jusqu'à neuf découvertes.
- **MLD.** Il montre comment ces données sont rangées dans MySQL, quels champs gardent le tirage shiny et le compagnon choisi, et quelles clés relient les tables.

Les tests vérifient :

- que le résultat du tirage shiny est gardé à l'actualisation, y compris quand aucun shiny ne sort ;
- le passage du jour à la nuit ;
- l'absence de doublon dans le Pokédex ;
- l'ouverture de la grotte après huit découvertes ordinaires ;
- le bon fonctionnement des notes personnelles : l'auteur voit sa note dès l'envoi, les autres visiteurs ne la voient pas et l'administrateur peut la valider ou la refuser.

## 6. Contraintes fonctionnelles

- **Accès à la visite.** La carte s'ouvre après le choix du mode et du compagnon. Quatre lieux sont accessibles dès le départ. La grotte est visible avec un cadenas et une indication sur la règle d'ouverture.
- **Navigation.** Depuis un lieu, le visiteur peut revenir à la carte, changer le moment de la journée ou ouvrir son Pokédex. Fermer une fiche ramène à la scène en cours.
- **Accessibilité.** Chaque lieu a un nom et un bouton utilisable au clavier et sur écran tactile. Une liste permet aussi d'ouvrir les lieux. Le texte « Verrouillé » accompagne les cadenas.
- **Continuité de la visite.** Le site conserve le mode, le résultat du tirage shiny, le compagnon choisi, le moment et les découvertes. Dans le même navigateur, le visiteur retrouve sa progression tant que son cookie est disponible.
- **États de l'interface.** Le site indique quand un lieu charge, quand la recherche ne donne aucun résultat et quand une action échoue. En cas d'erreur d'enregistrement, le compteur reste au dernier résultat confirmé par le serveur.

## 7. Règles de gestion

### Démarrage et rencontres

- Une visite est liée à un navigateur et à un mode. La première ouverture d'un mode démarre en journée et le serveur effectue le tirage shiny. La carte s'ouvre quand le visiteur confirme son compagnon. Quand il revient dans ce mode, le site retrouve le même tirage et reprend sa progression.
- Dans chaque mode, chacun des quatre lieux ordinaires propose un Pokémon le jour et un autre la nuit. Les huit Pokémon ordinaires d'un même mode sont distincts. Le serveur choisit la rencontre à partir du mode, du lieu et du moment enregistré.
- Une anecdote correspond à un lieu et à un compagnon. Si le visiteur a fait une seule des deux découvertes du lieu, le compagnon lui indique le moment de la seconde. Après les deux, il l'oriente vers un lieu incomplet ou lui annonce que la grotte légendaire est ouverte.

### Découvertes et Pokédex

- Le compagnon invite le visiteur à ajouter le Pokémon depuis sa fiche. Quand le visiteur clique sur « Ajouter au Pokédex », le serveur vérifie que la rencontre est disponible. La base enregistre la fiche une seule fois par visite. Le serveur limite la progression à huit fiches ordinaires et une fiche légendaire. Un deuxième clic affiche « Déjà découvert » et le compteur reste au même nombre.
- Le compteur indique le nombre de fiches découvertes sur neuf. Les huit fiches ordinaires ouvrent la grotte. La fiche du légendaire complète le Pokédex du mode en cours.
- La barre de recherche accepte une partie du nom ou le numéro exact du Pokédex. Le filtre par type compare le type principal et le second type s'il existe. La recherche et le filtre s'appliquent ensemble aux fiches déjà découvertes dans le mode en cours.

### Ouverture de la grotte

La grotte s'ouvre quand les huit Pokémon ordinaires du mode en cours ont été ajoutés au Pokédex. Une fois ouverte, elle propose le légendaire lié au mode, Reshiram ou Zekrom.

### Notes et administration

- Une note contient de 1 à 300 caractères après avoir retiré les espaces au début et à la fin. Elle est liée au lieu et à la visite. Seuls son auteur, depuis le même navigateur et le même mode, et les administrateurs peuvent la consulter.
- Une nouvelle note est « En attente ». Le visiteur la retrouve dans ses notes dès l'envoi. L'administrateur peut la passer à « Validée » ou « Refusée ». La note reste personnelle quel que soit son statut.
- L'administrateur peut modifier les textes, les visuels et les rencontres. Le site vérifie que chaque mode garde huit Pokémon ordinaires différents après une modification. Les fiches déjà ajoutées au Pokédex restent dans l'historique.
- Le serveur réserve la gestion des contenus, la modération et les statistiques aux administrateurs connectés.

## 8. Travail en équipe avec Git

### Branches

| Branche | Contenu |
| --- | --- |
| `main` | Version stable, celle qui est mise en ligne et rendue |
| `develop` | Version commune, où le travail de l'équipe est réuni |
| `feature/conception` | Cahier des charges, parcours utilisateur, wireframes, charte, UML |
| `feature/base-de-donnees` | Schéma SQL et données de test |
| `feature/back-poo` | Classes PHP, connexion à la base (singleton) |
| `feature/api` | API REST |
| `feature/front-integration` | Pages responsives |
| `feature/parcours-visiteur` | Personnalisation, étapes en AJAX, contributions |
| `feature/administration` | Back-office : CRUD, modération, statistiques |
| `feature/qualite` | Accessibilité, éco-conception, SEO, mentions légales, tests |

Une nouvelle tâche peut avoir sa propre branche, par exemple `feature/pokedex`.

### Nommage

Format : `type/nom-en-francais`, en minuscules, sans accents, mots séparés par des tirets.

- `feature/` : nouvelle fonctionnalité ou nouveau lot de travail
- `fix/` : correction d'un bug, à partir de `develop`
- `hotfix/` : correction urgente du site en ligne, à partir de `main`

### Méthode de travail

1. Avant de commencer, récupérer la dernière version commune :
   ```bash
   git fetch
   git switch feature/api
   git pull
   git merge origin/develop
   ```
2. Si deux personnes doivent modifier le même fichier, elles se mettent d'accord avant de commencer.
3. Faire des commits petits et réguliers : `type: description` (`feat`, `fix`, `docs`, `style`, `refactor`, `test`). Exemple : `feat: ajoute la route de liste des étapes`.
4. Pousser la branche, puis ouvrir une Pull Request vers `develop`.
5. Un autre membre relit et teste les changements avant la fusion.
6. En cas de conflit, les personnes concernées comparent leurs modifications et testent le résultat avant de fusionner.
7. Fusionner `develop` dans `main` à chaque jalon, avec un tag (`v1.0`, `v2.0`).

Chaque membre commit **avec son propre compte** : l'absence de participation entraîne un gros malus individuel.

## 9. Organisation et échéances

### Équipe

| Membre | Rôle | Branches principales |
| --- | --- | --- |
| `@Baptiste-archerDev` | à compléter | à compléter |
| `@Skyzzvisuals` | à compléter | à compléter |
| `@lemarwaris32-sudo` | à compléter | à compléter |
| `@AlphaKodossaNjr` | à compléter | à compléter |
| `@KevinDuclos667` | à compléter | à compléter |

Le suivi agile se fait sur Trello (voir [Liens du projet](#liens-du-projet)).

### Échéances

| Date | Rendu |
| --- | --- |
| 14/12/2026, 8h15 | Rendu intermédiaire : gestion de projet, wireframes, cahier des charges, choix techniques, UML |
| 18/12/2026, 18h00 | Site (tag `v1.0`) |
| 05/01/2027, 18h00 | Code finalisé et optimisé (tag `v2.0`) |
| 06/01/2027 | Soutenance, puis démarche et valorisation avant 23h59 |

### Usage de l'IA

Le sujet demande de conserver tous les prompts utilisés pour l'architecture, les données et les tests, et de les justifier si nécessaire. Les ranger dans `docs/prompts/`.

## Mentions légales

Projet étudiant à but pédagogique, non commercial et non affilié à Nintendo, Game Freak, Creatures ou The Pokémon Company. Pokémon et les noms associés sont des marques de leurs propriétaires respectifs.
