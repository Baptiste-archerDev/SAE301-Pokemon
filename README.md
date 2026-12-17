# PokéSafari

SAE 301 « Développer des parcours utilisateur au sein d'un SI », BUT MMI, 2026-2027.

**URL du site en ligne :** [à renseigner si déployé]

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