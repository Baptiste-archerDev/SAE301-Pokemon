# Plan de recettage — PokéSafari

Grille de vérification fonctionnelle, technique, d'accessibilité et d'écoconception à valider avant les jalons `v1.0` (18/12/2026) et `v2.0` (05/01/2027).

## 1. Parcours visiteur (tests fonctionnels)

| # | Scénario testé | Résultat attendu | Statut |
| --- | --- | --- | --- |
| T01 | Tirage shiny au premier choix de compagnon + rechargement | Le résultat (shiny ou non) est conservé à l'actualisation | [ ] À tester |
| T02 | Passage Jour / Nuit depuis la carte et depuis un lieu | Le décor, l'ambiance CSS et la rencontre changent et restent enregistrés | [ ] À tester |
| T03 | Ajout d'un Pokémon au Pokédex puis second clic | Un seul enregistrement en BDD, affichage « Déjà découvert », compteur inchangé | [ ] À tester |
| T04 | Déblocage de la grotte légendaire | Verrouillée avant 8 découvertes ordinaires, ouverte dès la 8e avec Reshiram ou Zekrom selon le mode | [ ] À tester |
| T05 | Recherche et filtre du Pokédex | Recherche par nom partiel / numéro exact + filtre par type (principal et secondaire) | [ ] À tester |
| T06 | Notes d'observation personnelles | Visible par son auteur dès l'envoi (statut « En attente »), invisible aux autres visiteurs | [ ] À tester |

## 2. Back-office et sécurité

| # | Scénario testé | Résultat attendu | Statut |
| --- | --- | --- | --- |
| A01 | Accès back-office sans session | Redirection / refus serveur (401/403) | [ ] À tester |
| A02 | Connexion et déconnexion administrateur | Session sécurisée (`password_verify()`), fermeture complète à la déconnexion | [ ] À tester |
| A03 | CRUD lieux, Pokémon, rencontres et anecdotes | Création, modification et suppression fonctionnelles via l'API avec jeton CSRF | [ ] À tester |
| A04 | Modération des notes | Passage en « Validée » ou « Refusée » enregistré avec l'administrateur concerné | [ ] À tester |
| A05 | Consultation des statistiques | Nombre de visites par mode et découvertes les plus fréquentes exacts | [ ] À tester |

## 3. Qualité, accessibilité et écoconception

- [ ] Responsive vérifié sur mobile et ordinateur (accueil, carte, lieu, Pokédex, administration)
- [ ] Navigation complète au clavier avec focus visible sur les lieux, fiches et formulaires
- [ ] Textes alternatifs (`alt`) présents sur les images utiles et libellés sur tous les champs
- [ ] Mention textuelle « Verrouillé » associée au cadenas de la grotte
- [ ] Images compressées (WebP/PNG/SVG) et chargement différé (`loading="lazy"`) des miniatures
- [ ] Zéro erreur dans la console navigateur et zéro avertissement PHP
