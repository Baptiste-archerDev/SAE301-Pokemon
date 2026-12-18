# Recette PokéSafari

## B4 · P1 · Clavier, accessibilité et essai utilisateur

### Commandes de contrôle

Le site doit tourner en local (par exemple `php -S 127.0.0.1:8000 -t public`), puis :

```sh
npm install
node tests/navigateur.cjs http://127.0.0.1:8000 --clavier
node tests/navigateur.cjs http://127.0.0.1:8000 --accessibilite
```

Pour tester aussi le back-office, créer un compte de test avec `php scripts/creer-admin.php`, puis renseigner `SAFARI_ADMIN_EMAIL` et `SAFARI_ADMIN_MOT_DE_PASSE` avant de lancer les deux commandes. Sans ces variables, seule la visite est testée.

### Résultats clavier et accessibilité (18/12/2026, Chromium, `develop` après T4p)

Cette deuxième passe reprend B4 après les tâches T4a à T4p, la connexion admin (A3a) et le catalogue (L4a, K3). La base de test est `sql/schema.sql` puis `sql/donnees-test.sql`, avec un compte admin de test.

- Avec `--clavier`, **34 commandes** sont atteintes uniquement par Tab, Maj+Tab ou le déplacement naturel du focus (35 avec un compagnon shiny). Aucun focus n’est forcé par script. Pour chaque commande, le test vérifie que le contour de focus est visible (`outlineStyle !== 'none'`). Le champ de recherche fait exception : son contour est dessiné sur la barre qui l’entoure (`.barre:focus-within`).
- Le parcours testé :
  - version Noir et acceptation du cookie ;
  - carrousel des compagnons (T4c) : flèche droite puis flèche gauche, chevron « Compagnon suivant », puis « Choisir » ;
  - grotte verrouillée (T4g) : la liste des destinations affiche l’explication, puis le bouton du compagnon revient au conseil ;
  - repère de la carte, rencontre et ajout au Pokédex, puis Échap ;
  - étoile du compagnon shiny, si le tirage l’a donné (T4l) ;
  - journal (saisie et enregistrement) et signalement, puis Échap ;
  - description, Pokédex, recherche « chin » et filtre par type (flèche bas, puis Échap) ;
  - fiche ouverte depuis la collection, puis Échap deux fois (fiche, puis Pokédex) ;
  - retour à la carte, boutons Jour et Nuit (`aria-pressed`) ;
  - panne simulée de l’API (T4j) : « Réessayer » relance la demande, puis la croix ferme un second message ;
  - actualisation de la page et « Reprendre la progression » : le bilan affiche 1 / 9 ;
  - back-office : connexion au clavier, lien « Aller au contenu », menu, fenêtre « Ajouter une fiche » fermée par Échap, filtre des signalements et déconnexion.
- Avec `--accessibilite`, **axe-core 4.14.1** a examiné **65 affichages** : **0 violation automatique** (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`). Les écrans de la visite sont examinés sur ordinateur (1440×960), sur mobile en portrait (390×844) et en paysage (844×390, ajouté pour T4k et T4o) :
  - accueil, consentement et carrousel des compagnons ;
  - carte, grotte verrouillée, lieu et description ;
  - fiche, puis fiche après ajout ;
  - collection et filtre ;
  - journal, signalement et confirmation ;
  - message d’erreur avec « Réessayer », reprise de la progression et carte après reprise.

  Le back-office est examiné sur ordinateur et sur mobile : connexion, connexion refusée, Lieux, Rencontres et anecdotes, Fiches Pokémon, Statistiques, Signalements, fenêtre « Ajouter une fiche » et médiathèque. Un passage avec un compagnon shiny forcé dans la base de test a aussi examiné l’étoile, sans violation.

  Le relevé complet est dans [accessibilite.json](accessibilite.json).
- **Corrections apportées pendant cette passe** :
  - `label-content-name-mismatch` (WCAG 2.5.3) sur la liste des destinations, après une première découverte. Le nom lu (« Forêt d’Empoigne · 1/2 ») ne reprenait pas le texte affiché. La ligne se nomme maintenant par son texte visible, avec un séparateur réservé aux lecteurs d’écran. Le repère de la carte, qui n’a pas de texte, garde son `aria-label` (`visite.js`, `index.html`).
  - `aria-prohibited-attr` sur le numéro de page du Pokédex : un `aria-label` sur un simple `span` est ignoré par les lecteurs d’écran. Le texte « Page 1 sur 2 » est maintenant lu, et « 1 / 2 » reste affiché (`pokedex.js`).
- **Rappel de la première passe (17/12)** : le bouton « Retour » du choix des compagnons était trop petit (`target-size`). Ce bouton est devenu « Versions » avec T4c.
- **À vérifier à la main** : axe-core ne peut pas conclure sur `color-contrast` (textes posés sur des images ou des dégradés). Il signale aussi `label-content-name-mismatch` sur les croix « × » du journal et du message d’erreur : leur nom (« Fermer le journal », « Fermer le message ») est volontaire, car le symbole n’a pas de sens à l’oral.
- Noms accessibles vérifiés : « Compagnon précédent », « Compagnon suivant », « Page précédente », « Page suivante », « Fermer le journal », « Fermer le message » et « Ouvrir le Pokédex ».
- Les tests tournent avec `prefers-reduced-motion: reduce`. Les 16 fichiers de tests PHP passent (`php scripts/recette-locale.php`).

Ces contrôles automatiques ne constituent pas une certification d’accessibilité.

### Protocole d’essai utilisateur anonymisé

- **Consigne donnée sans guider** : « Démarre une visite, trouve un Pokémon de nuit et ajoute-le au Pokédex, puis laisse une note personnelle dans ton journal. »
- **Profil** : participant n° 1, extérieur au groupe, identité non relevée.

| Étape | Hésitations ou blocages observés | Correction apportée | Re-test |
| --- | --- | --- | --- |
| Passer à la nuit | *(à remplir après la passation)* | | |
| Trouver et ajouter le Pokémon | | | |
| Écrire une note dans le journal | | | |

- **Appareil et navigateur** : *(à remplir)*
- **Statut** : l’essai utilisateur réel reste à mener.
