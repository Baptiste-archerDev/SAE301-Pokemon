-- Jeu de données de test du groupe. Importer une fois après schema.sql.
-- Affectations du cadre Figma 73:276. Les descriptions proviennent de Veille
-- et des dialogues du document de conception. Pas de visite ni de compte fictif.
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO compagnons (id, nom, image, image_shiny) VALUES
    (1, 'Vipélierre', '/assets/images/compagnons/vipelierre.webp', '/assets/images/compagnons/vipelierre-shiny.webp'),
    (2, 'Gruikui', '/assets/images/compagnons/gruikui.webp', '/assets/images/compagnons/gruikui-shiny.webp'),
    (3, 'Moustillon', '/assets/images/compagnons/moustillon.webp', '/assets/images/compagnons/moustillon-shiny.webp');

-- Position au centre des repères sur le cadre de 1440 × 960.
INSERT INTO lieux (id, nom, description, position_x, position_y, image_jour, image_nuit, categorie) VALUES
    (1, 'Forêt d’Empoigne', 'La Forêt d''Empoigne est une vaste forêt au sud-est d''Unys, qui relie Maillard au Pont Sagiciel.', 75.83, 65.16, '/assets/images/lieux/foret-jour.webp', '/assets/images/lieux/foret-nuit.webp', 'Ordinaire'),
    (2, 'Désert Délassant', 'Le Désert Délassant est un vaste désert balayé par des tempêtes de sable.', 41.53, 63.8, '/assets/images/lieux/desert-jour.webp', '/assets/images/lieux/desert-nuit.webp', 'Ordinaire'),
    (3, 'Mont Foré', 'Le Mont Foré est une grande montagne labyrinthique. Certains accès de la montagne dépendent de la saison.', 77.78, 25.89, '/assets/images/lieux/mont-jour.webp', '/assets/images/lieux/mont-nuit.webp', 'Ordinaire'),
    (4, 'Volucité', 'Volucité est une métropole de la région d''Unys, à l''instar de Doublonville à Johto, de Féli-Cité à Sinnoh, ou encore Illumis à Kalos. Il en résulte une architecture générale très concentrée et élevée en hauteur, montrant une très forte densité démographique. Cette ville représente Manhattan.', 52.01, 85.36, '/assets/images/lieux/volucite-jour.webp', '/assets/images/lieux/volucite-nuit.webp', 'Ordinaire'),
    (5, 'Grotte légendaire', 'Après huit découvertes ordinaires, la grotte s’ouvre de jour comme de nuit.', 65.83, 11.46, '/assets/images/lieux/grotte-jour.webp', '/assets/images/lieux/grotte-nuit.webp', 'Grotte');

-- Minotaupe et Symbios sont des fiches de réserve sans rencontre active.
INSERT INTO pokemons (id, numero_pokedex, nom, type_principal, type_secondaire, description, image, categorie) VALUES
    (1, 572, 'Chinchidou', 'Normal', NULL, 'Il lui faut bien une journée entière pour laver sa queue à l’eau de source après s’en être servi pour nettoyer son nid et épousseter son corps.', '/assets/images/pokemons/chinchidou.webp', 'Ordinaire'),
    (2, 609, 'Lugulabre', 'Spectre', 'Feu', 'Lugulabre enveloppe sa victime de ses flammes, puis aspire son âme et la consume, ne laissant que son corps, telle une coquille vide.', '/assets/images/pokemons/lugulabre.webp', 'Ordinaire'),
    (3, 637, 'Pyrax', 'Insecte', 'Feu', 'Son corps brûlant le rend impopulaire dans les régions chaudes. Toutefois, on le vénère comme l’incarnation du soleil dans les régions froides.', '/assets/images/pokemons/pyrax.webp', 'Ordinaire'),
    (4, 625, 'Scalproie', 'Ténèbres', 'Acier', 'Il dirige des cohortes de Scalpion. Les groupes qui sont vaincus lors de guerres de territoires rejoignent les vainqueurs.', '/assets/images/pokemons/scalproie.webp', 'Ordinaire'),
    (5, 567, 'Aéroptéryx', 'Roche', 'Vol', 'Il savait voler, mais il semble qu’il était beaucoup plus doué pour chasser ses proies sur la terre ferme.', '/assets/images/pokemons/aeropteryx.webp', 'Ordinaire'),
    (6, 635, 'Trioxhydre', 'Ténèbres', 'Dragon', 'Seule sa tête centrale est dotée d’un cerveau. Ce Pokémon est très intelligent, mais il ne pense qu’à tout détruire.', '/assets/images/pokemons/trioxhydre.webp', 'Ordinaire'),
    (7, 587, 'Émolga', 'Électrik', 'Vol', 'Il virevolte dans le ciel en libérant des gerbes d’électricité. Son vol est gracieux, mais peut s’avérer dangereux.', '/assets/images/pokemons/emolga.webp', 'Ordinaire'),
    (8, 571, 'Zoroark', 'Ténèbres', NULL, 'On dit que ceux qui osent tenter de le capturer restent prisonniers des paysages illusoires qu’il peut créer.', '/assets/images/pokemons/zoroark.webp', 'Ordinaire'),
    (9, 644, 'Zekrom', 'Dragon', 'Électrik', 'Observe sa queue. Tu vois la lumière bleue courir entre les plaques ?', '/assets/images/pokemons/zekrom.webp', 'Légendaire'),
    (10, 643, 'Reshiram', 'Dragon', 'Feu', 'Reshiram… Regarde les plumes de ses ailes et la lueur de sa queue.', '/assets/images/pokemons/reshiram.webp', 'Légendaire'),
    (11, 530, 'Minotaupe', 'Sol', 'Acier', 'Observe ses grandes griffes. À ton avis, à quoi lui servent-elles ?', '/assets/images/pokemons/minotaupe.webp', 'Ordinaire'),
    (12, 579, 'Symbios', 'Psy', NULL, 'Regarde ses bras. Vois-tu les formes dans la matière verte ?', '/assets/images/pokemons/symbios.webp', 'Ordinaire');

INSERT INTO rencontres (lieu_id, pokemon_id, mode, moment, condition_acces) VALUES
    (1, 1, 'Noir', 'Jour', 0),
    (1, 2, 'Noir', 'Nuit', 0),
    (2, 3, 'Noir', 'Jour', 0),
    (2, 4, 'Noir', 'Nuit', 0),
    (3, 5, 'Noir', 'Jour', 0),
    (3, 6, 'Noir', 'Nuit', 0),
    (4, 7, 'Noir', 'Jour', 0),
    (4, 8, 'Noir', 'Nuit', 0),
    (5, 9, 'Noir', 'Indifférent', 8),
    (1, 1, 'Blanc', 'Jour', 0),
    (1, 2, 'Blanc', 'Nuit', 0),
    (2, 3, 'Blanc', 'Jour', 0),
    (2, 4, 'Blanc', 'Nuit', 0),
    (3, 5, 'Blanc', 'Jour', 0),
    (3, 6, 'Blanc', 'Nuit', 0),
    (4, 7, 'Blanc', 'Jour', 0),
    (4, 8, 'Blanc', 'Nuit', 0),
    (5, 10, 'Blanc', 'Indifférent', 8);

INSERT INTO anecdotes (compagnon_id, lieu_id, texte) VALUES
    (1, 1, 'Cette forêt relie Maillard au Pont Sagiciel. Un vrai passage sous les feuilles.'),
    (2, 1, 'Entre Maillard et le Pont Sagiciel, il y a cette forêt. Et combien d’arbres, à ton avis ?'),
    (3, 1, 'On est au sud-est d’Unys. Ce chemin relie Maillard au Pont Sagiciel !'),
    (1, 2, 'Les tempêtes de sable effacent les traces. Repère plutôt les reliefs.'),
    (2, 2, '« Délassant », vraiment ? J’ai du sable jusque dans le groin !'),
    (3, 2, 'Le vent déplace le sable. Tu crois qu’on retrouverait nos pas ?'),
    (1, 3, 'Selon la saison, certains passages du mont changent. Une carte ne dit pas tout.'),
    (2, 3, 'Ici, même les chemins changent avec les saisons. Et on dit que c’est moi qui me perds !'),
    (3, 3, 'C’est un vrai labyrinthe. Certains passages changent selon la saison !'),
    (1, 4, 'Les rues sont serrées. Pour trouver de la place, la ville a grandi en hauteur.'),
    (2, 4, 'J’ai voulu compter les étages. J’ai eu mal au cou avant la fin !'),
    (3, 4, 'Regarde tout en haut ! D’ici, les immeubles ont l’air de se toucher.'),
    (1, 5, 'Cette fois, prends le temps de regarder les détails.'),
    (2, 5, 'Je voulais tester l’écho. Après réflexion, je vais chuchoter.'),
    (3, 5, 'J’aime bien revenir ici avec toi. On regarde encore un peu ?');

COMMIT;