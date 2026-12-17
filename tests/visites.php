<?php

declare(strict_types=1);

// Dans deux terminaux à la racine du projet, lancer le serveur puis le test.
// php -S 127.0.0.1:8032 -t public
// php tests/visites.php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../src/demarrage.php';

function verifierCarte(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException("Échec : $test");
    }
    echo "OK : $test" . PHP_EOL;
}

// On teste directement le JSON renvoyé par PHP sans passer par le JavaScript.
function lireCarte(array $acces, int $statut = 200, string $methode = 'GET'): array
{
    $entetes = [];
    if ($acces) {
        $entetes[] = 'X-Id-Visite: ' . $acces['id'];
        $entetes[] = 'X-Jeton-Visite: ' . $acces['jeton'];
    }

    $contexte = stream_context_create(['http' => [
        'method' => $methode,
        'header' => $entetes,
        'timeout' => 5,
        'follow_location' => 0,
        'ignore_errors' => true
    ]]);
    $texte = file_get_contents('http://127.0.0.1:8032/api/carte.php', false, $contexte);
    $ligne = $http_response_header[0] ?? '';
    if ($texte === false || !str_contains($ligne, " $statut ")) {
        throw new RuntimeException("Réponse attendue : $statut. Réponse reçue : $ligne");
    }
    $carte = json_decode($texte, true, 16, JSON_THROW_ON_ERROR);
    if ($statut >= 400 && empty($carte['erreur'])) {
        throw new RuntimeException("Il manque le message d'erreur.");
    }
    return $carte;
}

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotVisites($bdd);
$parties = [];

try {
    lireCarte([], 401);
    lireCarte([], 405, 'POST');
    echo "OK : accès sans visite et méthode POST refusés" . PHP_EOL;

    // On prépare deux parties indépendantes pour vérifier les deux versions.
    foreach ([ModeJeu::Noir, ModeJeu::Blanc] as $mode) {
        $jeton = bin2hex(random_bytes(32));
        $empreinte = hash('sha256', $jeton);
        $id = $depot->creer($empreinte, $mode);
        $acces = ['id' => $id, 'jeton' => $jeton];
        $parties[$mode->value] = $acces;
        lireCarte($acces, 403);

        // Le premier compagnon est shiny uniquement dans notre partie Blanc.
        $visite = $depot->trouver($id, $empreinte);
        $shiny = $mode === ModeJeu::Blanc;
        $visite->tirerShiny(fn(int $min, int $max) => $shiny ? $min : $max);
        $visite->choisir($visite->presente()['choix'][0]['id']);
        $depot->sauvegarder($visite);

        $carte = lireCarte($acces);
        $lieux = $carte['lieux'];
        verifierCarte($carte['visite']['mode'] === $mode->value && $carte['visite']['total'] === 0,
            "Départ sans découverte en version {$mode->value}");
        verifierCarte(count($lieux) === 5 && array_sum(array_column($lieux, 'verrouille')) === 1,
            'Quatre lieux accessibles et un lieu verrouillé');
        foreach ($lieux as $lieu) {
            if ($lieu['x'] < 0 || $lieu['x'] > 100 || $lieu['y'] < 0 || $lieu['y'] > 100
                || $lieu['grotte'] !== $lieu['verrouille'] || $lieu['trouves'] !== 0) {
                throw new RuntimeException('Repère incorrect pour ' . $lieu['nom']);
            }
        }
        verifierCarte($carte['conseil'] !== '' && $carte['reprise'] !== ''
            && ($carte['secret'] !== null) === $shiny, 'Dialogues du compagnon');
    }

    $noir = $parties['Noir'];
    $blanc = $parties['Blanc'];
    lireCarte(['id' => $noir['id'], 'jeton' => $blanc['jeton']], 401);
    echo "OK : le jeton d'une autre visite est refusé" . PHP_EOL;

    // On simule les découvertes de Noir pour vérifier le cadenas sans attendre la route d'ajout.
    $rencontres = $bdd->query("SELECT id, pokemon_id, lieu_id FROM rencontres
        WHERE actif = 1 AND mode = 'Noir' ORDER BY condition_acces, lieu_id, id")->fetchAll();
    $ajouter = $bdd->prepare('INSERT INTO decouvertes (visite_id, rencontre_id, pokemon_id) VALUES (?, ?, ?)');
    $attendus = [];
    foreach ($rencontres as $index => $rencontre) {
        $ajouter->execute([$noir['id'], $rencontre['id'], $rencontre['pokemon_id']]);
        $lieuId = $rencontre['lieu_id'];
        $attendus[$lieuId] = ($attendus[$lieuId] ?? 0) + 1;
        $total = $index + 1;
        if (!in_array($total, [1, 7, 8, 9], true)) {
            continue;
        }

        $carte = lireCarte($noir);
        verifierCarte($carte['visite']['total'] === $total && $carte['visite']['ordinaires'] === min(8, $total),
            "Compteurs pour $total Pokémon");
        foreach ($carte['lieux'] as $lieu) {
            if ($lieu['trouves'] !== ($attendus[$lieu['id']] ?? 0)) {
                throw new RuntimeException('Nombre de découvertes incorrect pour ' . $lieu['nom']);
            }
            if ($lieu['grotte']) {
                verifierCarte($lieu['verrouille'] === ($total < 8), "État de la grotte à $total");
            }
        }
    }
    verifierCarte(count($rencontres) === 9 && lireCarte($blanc)['visite']['total'] === 0,
        'Les neuf découvertes de Noir restent séparées de Blanc');
} finally {
    // Ces deux visites sont temporaires. On retire seulement les données créées par le test.
    $retirer = $bdd->prepare('DELETE FROM decouvertes WHERE visite_id = ?');
    $supprimer = $bdd->prepare('DELETE FROM visites WHERE id = ? AND empreinte_visite = ?');
    foreach ($parties as $partie) {
        $retirer->execute([$partie['id']]);
        $supprimer->execute([$partie['id'], hash('sha256', $partie['jeton'])]);
    }
}
