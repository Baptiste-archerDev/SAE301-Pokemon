<?php

declare(strict_types=1);

// On utilise des données fictives pour tester les classes sans connexion à MySQL.
require_once __DIR__ . '/../src/ErreurSite.php';
require_once __DIR__ . '/../src/Saisie.php';
foreach (['ModeJeu', 'Lieu', 'Pokemon', 'Rencontre', 'Decouverte', 'Anecdote', 'Compagnon', 'Visite'] as $classe) {
    require_once __DIR__ . "/../src/Modele/$classe.php";
}

// On arrête le test dès que le résultat ne correspond pas à ce qu'on attend.
function verifier(bool $resultat, string $test): void
{
    if (!$resultat) {
        echo "Échec : $test" . PHP_EOL;
        exit(1);
    }
    echo "OK : $test" . PHP_EOL;
}

// Certaines actions doivent être refusées. On vérifie aussi le code de l'erreur.
function verifierRefus(callable $action, int $code, string $test): void
{
    try {
        $action();
    } catch (ErreurSite $erreur) {
        verifier($erreur->getCode() === $code, $test);
        return;
    }
    verifier(false, $test);
}

// Prépare les lieux et les trois compagnons de la visite.
$foret = new Lieu(1, 'Forêt', 'Arbres', 25, 40, 'jour.webp', 'nuit.webp', 'Ordinaire', true);
$grotte = new Lieu(5, 'Grotte', 'Rochers', 50, 80, 'grotte.webp', null, 'Grotte', true);
$compagnons = [
    1 => new Compagnon(1, 'Vipélierre', 'plante.webp', 'plante-shiny.webp'),
    2 => new Compagnon(2, 'Gruikui', 'feu.webp', 'feu-shiny.webp'),
    3 => new Compagnon(3, 'Moustillon', 'eau.webp', 'eau-shiny.webp')
];

// Vérifie que le compagnon raconte la bonne anecdote.
$ami = $compagnons[1];
$anecdote = new Anecdote(1, 'Une feuille bouge.', 1, 1);
$ami->anecdotes[] = $anecdote;
verifier($ami->anecdote($foret) === $anecdote, 'Anecdote de la forêt');
verifier($ami->anecdote($grotte) === null, 'Aucune anecdote pour la grotte');
verifier(!$anecdote->concerne($foret, $compagnons[2]), 'Autre compagnon');
$anecdote->modifier('  Un bruit !  ');
verifier($anecdote->lire() === 'Un bruit !', 'Espaces retirés');
verifierRefus(fn() => $anecdote->modifier('  '), 422, 'Texte vide refusé');
verifierRefus(fn() => $anecdote->modifier(str_repeat('é', 33000)), 422, 'Limite de stockage');
verifier($anecdote->lire() === 'Un bruit !', 'Ancienne anecdote conservée');

// On simule un tirage gagnant en renvoyant le plus petit nombre possible.
$noir = new Visite(1, 'test', ModeJeu::Noir, 'Jour', new DateTime(), false, null, null, $compagnons);
verifier(!$noir->peutAcceder($foret), 'Pas de visite sans compagnon');
verifierRefus(fn() => $noir->choisir(1), 422, 'Tirage obligatoire');
$minimum = fn(int $min, int $max) => $min;
$maximum = fn(int $min, int $max) => $max;
verifier($noir->tirerShiny($minimum) === $ami, 'Premier compagnon shiny');
verifier($noir->tirerShiny($maximum) === $ami, 'Tirage gagnant conservé');
$choix = $noir->presente()['choix'];
verifier(count($choix) === 3 && $choix[0]['image'] === 'plante-shiny.webp', 'Trois choix et image shiny');
verifierRefus(fn() => $noir->choisir(99), 422, 'Identifiant inconnu');
$noir->choisir(1);
verifier($noir->estShiny() && !isset($noir->presente()['choix']), 'Choix confirmé');
verifier($ami->conseil($noir) === $ami->dire('shiny'), 'Dialogue shiny');
verifierRefus(fn() => $noir->choisir(2), 409, 'Changement de compagnon refusé');

// La seconde visite possède son propre tirage et sa propre progression.
$blanc = new Visite(2, 'test', ModeJeu::Blanc, 'Jour', new DateTime(), false, null, null, $compagnons);
$blanc->tirerShiny($maximum);
verifier($blanc->tirerShiny($minimum) === null, 'Tirage perdant conservé');
$blanc->choisir(3);
verifier(!$blanc->estShiny() && $blanc->presente()['compagnon']['type'] === 'Eau', 'Moustillon ordinaire');

// Teste les conditions de la rencontre en forêt.
$chinchidou = new Pokemon(1, 572, 'Chinchidou', 'Normal', null, 'Test', '1.webp', 'Ordinaire', true);
$jour = new Rencontre(1, ModeJeu::Noir, 'Jour', 0, true, $foret, $chinchidou);
verifier($jour->estDisponible($noir), 'Rencontre de jour');
verifier(!$jour->estDisponible($blanc), 'Autre version refusée');
$noir->changerMoment('Nuit');
verifier(!$jour->estDisponible($noir), 'Rencontre du jour indisponible la nuit');
verifierRefus(fn() => $noir->changerMoment('Matin'), 422, 'Moment incorrect');
verifier($noir->moment === 'Nuit', 'Moment conservé après erreur');
$noir->changerMoment('Jour');
$premiere = new Decouverte(1, new DateTime(), $jour);
verifier($premiere->pokemon() === $chinchidou && $premiere->correspondA($jour), 'Pokémon et rencontre retrouvés');
$noir->decouvertes[1] = $premiere;

// Ajoute sept autres fiches fictives pour tester le seuil de la grotte.
for ($id = 2; $id <= 8; $id++) {
    if ($id === 8) {
        verifier(!$noir->peutAcceder($grotte) && $noir->compterOrdinaires() === 7, 'Grotte fermée à sept');
    }
    $pokemon = new Pokemon($id, $id, "Test $id", 'Normal', null, 'Test', 'test.webp', 'Ordinaire', true);
    $rencontre = new Rencontre($id, ModeJeu::Noir, 'Jour', 0, true, $foret, $pokemon);
    $noir->decouvertes[$id] = new Decouverte($id, new DateTime(), $rencontre);
}
verifier($noir->peutAcceder($grotte) && $ami->conseil($noir) === $ami->dire('grotte'), 'Grotte ouverte à huit');
verifier($blanc->presente()['total'] === 0, 'Progressions séparées');

// Les légendaires dépendent de la version et restent accessibles la nuit.
$zekrom = new Pokemon(9, 644, 'Zekrom', 'Dragon', 'Électrik', 'Test', 'z.webp', 'Légendaire', true);
$reshiram = new Pokemon(10, 643, 'Reshiram', 'Dragon', 'Feu', 'Test', 'r.webp', 'Légendaire', true);
$finale = new Rencontre(9, ModeJeu::Noir, 'Indifférent', 8, true, $grotte, $zekrom);
$incorrecte = new Rencontre(10, ModeJeu::Noir, 'Indifférent', 8, true, $grotte, $reshiram);
verifier(!$incorrecte->estDisponible($noir), 'Reshiram refusé dans Noir');
verifier($finale->estDisponible($noir), 'Zekrom de jour');
$noir->changerMoment('Nuit');
verifier($finale->estDisponible($noir), 'Zekrom de nuit');
$noir->decouvertes[9] = new Decouverte(9, new DateTime(), $finale);
$bilan = $noir->presente();
verifier($bilan['total'] === 9 && $bilan['ordinaires'] === 8, 'Neuf fiches dont huit ordinaires');
verifier($noir->peutAcceder($grotte), 'Grotte toujours accessible après le légendaire');
