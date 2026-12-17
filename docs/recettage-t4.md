## T4 — Carte et parcours de découverte

Tom Paccard · 17 décembre 2026 · develop 1eb3cb9 (PR nº 75)

Tests automatisés avec Playwright sur Windows et Chrome 159.0.8154.59, serveur PHP 8.4 local et base MariaDB de test. Deux visites distinctes avec Vipélierre, cookies refusés. Les requêtes passent par les API du projet.

### Carte

| Profil | Dimensions en pixels CSS |
| --- | --- |
| Chrome sur ordinateur | 768 × 1024, 1024 × 768, 1280 × 720, 1440 × 900 |
| Chrome avec écran tactile simulé | 320 × 568, 375 × 667, 414 × 896, 844 × 390, 390 × 844 |

Sur les neuf formats, la carte ne provoque aucun défilement horizontal. Les cinq repères sont centrés à un pixel près sur les coordonnées prévues. Leurs libellés correspondent aux destinations de la liste.

### Parcours à reproduire

1. Choisir Noir sur ordinateur puis Blanc dans une deuxième visite avec émulation tactile. Confirmer le compagnon.
2. Ouvrir la forêt par son repère, le désert par la liste, le mont par son repère et Volucité par la liste. Dans chaque lieu, ouvrir la fiche et ajouter la rencontre de jour puis celle de nuit. Repasser au jour depuis la carte entre les lieux.
3. En forêt, basculer du portrait au paysage puis revenir au portrait sans recharger la scène mobile. La visite se poursuit et les deux découvertes sont comptées.
4. À Volucité, revenir à la carte dès la septième découverte. Attendre la mise à jour du compteur. Tenter la grotte, fermer le message et retourner à Volucité pour la huitième découverte.
5. Ouvrir la grotte, ajouter le légendaire et revenir à la carte.

| Vérification | Noir sur ordinateur | Blanc en émulation tactile |
| --- | --- | --- |
| Retour à la carte | Focus rendu au bouton utilisé | Focus rendu au bouton utilisé |
| Grotte à 7/8 | Refus HTTP 403 et message explicatif | Même refus |
| Grotte à 8/8 | Ouverte, Zekrom | Ouverte, Reshiram |
| Bilan final | 9/9, Pokédex complet | 9/9, Pokédex complet |

Sur un retour rapide, le compteur a brièvement affiché la valeur précédente avant la fin du rafraîchissement. Les contrôles portent sur la carte actualisée.

### À compléter

- [ ] Sur téléphone physique, noter le modèle et le navigateur, tester les repères au doigt, la rotation dans une scène et le retour à la carte.
- [ ] Après publication, noter URL et date, puis vérifier sur le site hébergé le choix du compagnon, une destination, le changement de moment et le retour.
