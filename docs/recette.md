# Recette PokéSafari

## B4 · P1 · Clavier, accessibilité et essai utilisateur

### Commandes de contrôle

Le site doit tourner en local (par exemple `php -S 127.0.0.1:8000 -t public`), puis :

```sh
npm install
node tests/navigateur.cjs http://127.0.0.1:8000 --clavier
node tests/navigateur.cjs http://127.0.0.1:8000 --accessibilite
```

### Résultats clavier et accessibilité (17/12/2026, Chromium)

- Avec `--clavier`, **18 commandes** sont atteintes uniquement par Tabulation ou par le déplacement naturel du focus. Aucun focus n’est forcé par script. Pour chaque commande, le test vérifie que le contour de focus est visible (`outlineStyle !== 'none'`). Le champ de recherche fait exception : son contour est dessiné sur la barre qui l’entoure (`.barre:focus-within`).
- Le parcours testé :
  - version Noir et refus des cookies ;
  - choix du deuxième compagnon et confirmation ;
  - repère de la carte, rencontre et ajout au Pokédex, puis Échap ;
  - journal (saisie et enregistrement) et signalement, puis Échap ;
  - description, Pokédex, recherche « chin » et filtre par type (flèche bas, puis Échap) ;
  - fiche ouverte depuis la collection, puis Échap deux fois (fiche, puis Pokédex) ;
  - retour à la carte et passage à la nuit.
- Avec `--accessibilite`, **axe-core 4.14.1** a examiné **25 affichages** sur ordinateur (1440×960) et sur mobile (390×844) : **0 violation automatique** (`wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa`). Les écrans examinés :
  - accueil, consentement et compagnons ;
  - carte, lieu et description ;
  - fiche, puis fiche après ajout ;
  - collection et filtre ;
  - journal, signalement et confirmation.

  Le relevé complet est dans [accessibilite.json](accessibilite.json).
- **Correction apportée** : au premier passage, axe-core a relevé une violation `target-size` sur le bouton « Retour » du choix des compagnons, trop petit sur ordinateur et sur mobile. Les boutons de `.selection-actions` font maintenant au moins 44 px de haut. Le second passage ne trouve plus aucune violation.
- **À vérifier à la main** : axe-core n’a pas pu conclure sur `color-contrast` (textes posés sur des images ou des dégradés) ni sur `aria-prohibited-attr`.
- **Back-office non examiné** : la page `admin/connexion.php` n’existe pas encore dans `develop`. Le script l’examinera dès qu’elle existera et qu’un compte de test sera fourni dans `SAFARI_ADMIN_EMAIL` et `SAFARI_ADMIN_MOT_DE_PASSE`.
- Noms accessibles vérifiés : « Page précédente », « Page suivante », « Fermer le journal » et « Ouvrir le Pokédex ».
- Les tests tournent avec `prefers-reduced-motion: reduce`.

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
