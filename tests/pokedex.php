<?php

declare(strict_types=1);

// Dans deux terminaux à la racine du projet, lancer le serveur puis le test.
// php -S 127.0.0.1:8032 -t public
// php tests/pokedex.php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../src/demarrage.php';

function verifierPokedex(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException("Échec : $test");
    }
    echo "OK : $test" . PHP_EOL;
}

// Même principe que tests/visites.php : on lit le JSON renvoyé par PHP.
function appelerApi(string $route, array $acces, int $statut = 200, string $methode = 'GET', ?array $donnees = null): array
{
    $entetes = [];
    if ($acces) {
        $entetes[] = 'X-Id-Visite: ' . $acces['id'];
        $entetes[] = 'X-Jeton-Visite: ' . $acces['jeton'];
    }
    $contenu = '';
    if ($donnees !== null) {
        $entetes[] = 'Content-Type: application/json';
        $entetes[] = 'X-PokeSafari: 1';
        $contenu = json_encode($donnees, JSON_THROW_ON_ERROR);
    }
    $contexte = stream_context_create(['http' => [
        'method' => $methode,
        'header' => $entetes,
        'content' => $contenu,
        'timeout' => 5,
        'ignore_errors' => true
    ]]);
    $texte = file_get_contents('http://127.0.0.1:8032/api/' . $route, false, $contexte);
    $ligne = $http_response_header[0] ?? '';
    if ($texte === false || !str_contains($ligne, " $statut ")) {
        throw new RuntimeException("$route : réponse attendue $statut, reçue $ligne $texte");
    }
    return json_decode($texte, true, 16, JSON_THROW_ON_ERROR);
}

function appelerPokedex(array $parametres, array $acces, int $statut = 200, string $methode = 'GET'): array
{
    return appelerApi('pokedex.php?' . http_build_query($parametres), $acces, $statut, $methode);
}

// Noms des fiches renvoyées, dans l'ordre d'affichage.
function noms(array $reponse): array
{
    return array_column($reponse['fiches'], 'nom');
}

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotVisites($bdd);

// Deux visites Noir : A a quatre découvertes, B aucune.
$parties = [];
foreach (['A', 'B'] as $nom) {
    $jeton = bin2hex(random_bytes(32));
    $id = $depot->creer(hash('sha256', $jeton), ModeJeu::Noir);
    $visite = $depot->trouver($id, hash('sha256', $jeton));
    $visite->tirerShiny(fn(int $min, int $max) => $max);
    $visite->choisir($visite->presente()['choix'][0]['id']);
    $depot->sauvegarder($visite);
    $parties[$nom] = ['id' => $id, 'jeton' => $jeton];
}
[$a, $b] = [$parties['A'], $parties['B']];

try {
    // On remplit le Pokédex de A par les mêmes routes que le joueur (moment.php puis decouvertes.php).
    // Ordre voulu : Émolga (Volucité, jour), Lugulabre (forêt, nuit), Chinchidou (forêt, jour), Pyrax (désert, jour).
    foreach ([[4, 'Jour'], [1, 'Nuit'], [1, 'Jour'], [2, 'Jour']] as [$lieuId, $moment]) {
        $scene = appelerApi('moment.php', $a, 200, 'POST', ['moment' => $moment, 'lieu_id' => $lieuId]);
        appelerApi('decouvertes.php', $a, 200, 'POST', ['lieu_id' => $lieuId, 'rencontre_id' => $scene['rencontre']['id']]);
    }

    // Accès et méthode
    appelerPokedex([], [], 401);
    appelerPokedex([], $a, 405, 'POST');
    echo 'OK : route protégée (visite obligatoire, POST refusé)' . PHP_EOL;

    // Filtre vide : toutes les découvertes, dans l'ordre de découverte
    $tout = appelerPokedex(['q' => '', 'type' => ''], $a);
    verifierPokedex($tout['total'] === 4 && noms($tout) === ['Émolga', 'Lugulabre', 'Chinchidou', 'Pyrax'], 'Filtre vide : 4 fiches dans l’ordre de découverte');
    verifierPokedex(appelerPokedex([], $a)['fiches'] === $tout['fiches'], 'Sans paramètres : même résultat que le filtre vide');
    verifierPokedex(array_keys($tout['fiches'][0]) === ['id', 'numero', 'nom', 'types', 'description', 'image'], 'Chaque fiche contient id, numéro, nom, types, description et image');
    verifierPokedex(in_array('Dragon', $tout['types'], true) && !in_array('Psy', $tout['types'], true)
        && count($tout['types']) === count(array_unique($tout['types'])), 'Types du menu : ceux de la version, sans doublon ni fiche de réserve');

    // Nom partiel, sans tenir compte des accents ni des majuscules
    verifierPokedex(noms(appelerPokedex(['q' => 'emol'], $a)) === ['Émolga'], '« emol » trouve Émolga');
    verifierPokedex(noms(appelerPokedex(['q' => 'ÉMOL'], $a)) === ['Émolga'], '« ÉMOL » trouve Émolga');
    verifierPokedex(noms(appelerPokedex(['q' => '  lugu  '], $a)) === ['Lugulabre'], 'Les espaces autour de la recherche sont ignorés');

    // Numéro exact
    verifierPokedex(noms(appelerPokedex(['q' => '60'], $a)) === [], '« 60 » ne trouve pas 609');
    verifierPokedex(noms(appelerPokedex(['q' => '609'], $a)) === ['Lugulabre'], '« 609 » trouve Lugulabre');
    verifierPokedex(noms(appelerPokedex(['q' => '0587'], $a)) === ['Émolga'], '« 0587 » trouve le numéro 587');

    // Jokers SQL cherchés comme du texte
    foreach (['%', '_', '%a%', 'e_o', '!', "'"] as $joker) {
        verifierPokedex(noms(appelerPokedex(['q' => $joker], $a)) === [], "« $joker » est cherché comme du texte (aucun résultat)");
    }

    // Type principal ou secondaire, seul ou avec le nom
    verifierPokedex(noms(appelerPokedex(['type' => 'Feu'], $a)) === ['Lugulabre', 'Pyrax'], 'Type Feu (secondaire) : Lugulabre et Pyrax');
    verifierPokedex(noms(appelerPokedex(['type' => 'Vol'], $a)) === ['Émolga'], 'Type Vol : Émolga');
    verifierPokedex(noms(appelerPokedex(['q' => 'pyr', 'type' => 'Feu'], $a)) === ['Pyrax'], 'Nom + type : « pyr » + Feu donne Pyrax');
    verifierPokedex(noms(appelerPokedex(['q' => '609', 'type' => 'Spectre'], $a)) === ['Lugulabre'], 'Numéro + type : 609 + Spectre donne Lugulabre');
    verifierPokedex(noms(appelerPokedex(['q' => 'emol', 'type' => 'Feu'], $a)) === [], 'Nom + mauvais type : aucun résultat');
    verifierPokedex(noms(appelerPokedex(['type' => 'Dragon'], $a)) === [], 'Type sans découverte : aucun résultat');

    // Une visite ne voit jamais les découvertes d'une autre
    $autre = appelerPokedex(['q' => 'emol'], $b);
    verifierPokedex($autre['total'] === 0 && $autre['fiches'] === [], 'La visite B ne voit pas les découvertes de A');

    // Paramètres invalides
    appelerPokedex(['q' => str_repeat('é', 101)], $a, 422);
    appelerPokedex(['type' => str_repeat('a', 25)], $a, 422);
    appelerPokedex(['q' => ['tableau']], $a, 422);
    verifierPokedex(count(appelerPokedex(['q' => str_repeat('é', 100)], $a)['fiches']) === 0, 'q : 100 caractères acceptés, 101 et tableau refusés (422)');

    echo PHP_EOL . 'Tous les tests du Pokédex sont passés.' . PHP_EOL;
} finally {
    // Ces deux visites sont temporaires. On retire seulement les données créées par le test.
    $retirer = $bdd->prepare('DELETE FROM decouvertes WHERE visite_id = ?');
    $supprimer = $bdd->prepare('DELETE FROM visites WHERE id = ? AND empreinte_visite = ?');
    foreach ($parties as $partie) {
        $retirer->execute([$partie['id']]);
        $supprimer->execute([$partie['id'], hash('sha256', $partie['jeton'])]);
    }
}
