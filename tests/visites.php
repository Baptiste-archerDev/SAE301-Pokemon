<?php

declare(strict_types=1);

// Dans deux terminaux à la racine du projet, lancer le serveur puis le test.
// php -S 127.0.0.1:8032 -t public
// php tests/visites.php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../src/demarrage.php';

function verifierParcours(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException("Échec : $test");
    }
    echo "OK : $test" . PHP_EOL;
}

// On teste directement le JSON renvoyé par PHP sans passer par le JavaScript.
function lireApi(string $route, array $acces, int $statut = 200, string $methode = 'GET', ?array $donnees = null): array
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
        'follow_location' => 0,
        'ignore_errors' => true
    ]]);
    $texte = file_get_contents('http://127.0.0.1:8032/api/' . $route, false, $contexte);
    $ligne = $http_response_header[0] ?? '';
    if ($texte === false || !str_contains($ligne, " $statut ")) {
        throw new RuntimeException("Réponse attendue : $statut. Réponse reçue : $ligne");
    }
    $reponse = json_decode($texte, true, 16, JSON_THROW_ON_ERROR);
    if ($statut >= 400 && empty($reponse['erreur'])) {
        throw new RuntimeException("Il manque le message d'erreur.");
    }
    return $reponse;
}

function verifierCollection(array $acces, array $autre, ModeJeu $mode): void
{
    // On passe par les mêmes routes que le joueur pour remplir le Pokédex.
    $rencontres = [];
    foreach ([1, 2, 3, 4] as $lieuId) {
        foreach (['Jour', 'Nuit'] as $moment) {
            $rencontres[] = [$lieuId, $moment];
        }
    }
    // La grotte doit proposer le légendaire de la version, de jour comme de nuit.
    $rencontres[] = [5, $mode === ModeJeu::Noir ? 'Jour' : 'Nuit'];
    verifierParcours(lireApi('carte.php', $acces)['visite']['total'] === 0,
        "La version {$mode->value} démarre sans découverte de l’autre visite");
    $legendaire = $mode === ModeJeu::Noir ? 'Zekrom' : 'Reshiram';
    $attendus = [];
    foreach ($rencontres as $index => [$lieuId, $moment]) {
        $scene = lireApi('moment.php', $acces, 200, 'POST', ['moment' => $moment, 'lieu_id' => $lieuId]);
        $choix = ['lieu_id' => $lieuId, 'rencontre_id' => $scene['rencontre']['id']];
        $ajout = lireApi('decouvertes.php', $acces, 200, 'POST', $choix);
        $double = lireApi('decouvertes.php', $acces, 200, 'POST', $choix);
        verifierParcours(!$ajout['deja'] && $double['deja'] && $ajout['visite']['total'] === $index + 1
            && $double['visite'] === $ajout['visite'], "Un seul ajout au lieu $lieuId de $moment");
        $attendus[$lieuId] = ($attendus[$lieuId] ?? 0) + 1;
        $total = $index + 1;
        if (!in_array($total, [1, 7, 8, 9], true)) {
            continue;
        }

        if ($total === 1 && $mode === ModeJeu::Noir) {
            $foret = lireApi('lieu.php?id=1', $acces);
            verifierParcours($foret['rencontre']['decouvert'] && !lireApi('lieu.php?id=1', $autre)['rencontre']['decouvert'],
                'La découverte reste liée à la bonne visite');
        }
        if ($total === 7) {
            lireApi('lieu.php?id=5', $acces, 403);
            lireApi('decouvertes.php', $acces, 403, 'POST', ['lieu_id' => 5, 'rencontre_id' => $choix['rencontre_id']]);
            echo "OK : même en accès direct, la grotte reste fermée à sept" . PHP_EOL;
        }
        if ($total >= 8) {
            $grotte = lireApi('lieu.php?id=5', $acces);
            verifierParcours($grotte['rencontre']['pokemon']['nom'] === $legendaire
                && $grotte['rencontre']['decouvert'] === ($total === 9), "Rencontre de $legendaire en version {$mode->value}");
        }

        $carte = lireApi('carte.php', $acces);
        verifierParcours($carte['visite']['total'] === $total && $carte['visite']['ordinaires'] === min(8, $total),
            "Compteurs pour $total Pokémon");
        foreach ($carte['lieux'] as $lieu) {
            if ($lieu['trouves'] !== ($attendus[$lieu['id']] ?? 0)) {
                throw new RuntimeException('Nombre de découvertes incorrect pour ' . $lieu['nom']);
            }
            if ($lieu['grotte']) {
                verifierParcours($lieu['verrouille'] === ($total < 8), "État de la grotte à $total");
            }
        }
    }

    $pokedex = lireApi('pokedex.php', $acces);
    $noms = array_column($pokedex['fiches'], 'nom');
    verifierParcours($pokedex['total'] === 9 && count(array_unique($noms)) === 9
        && end($noms) === $legendaire, "Pokédex {$mode->value} complet avec $legendaire en dernier");
}

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotVisites($bdd);
$parties = [];

try {
    lireApi('carte.php', [], 401);
    lireApi('carte.php', [], 405, 'POST');
    echo "OK : accès sans visite et méthode POST refusés" . PHP_EOL;

    lireApi('lieu.php?id=1', [], 401);
    lireApi('lieu.php?id=1', [], 405, 'POST');

    lireApi('moment.php', [], 405);
    lireApi('moment.php', [], 401, 'POST', ['moment' => 'Nuit']);

    // On prépare deux parties indépendantes pour vérifier les deux versions.
    foreach ([ModeJeu::Noir, ModeJeu::Blanc] as $mode) {
        $jeton = bin2hex(random_bytes(32));
        $empreinte = hash('sha256', $jeton);
        $id = $depot->creer($empreinte, $mode);
        $acces = ['id' => $id, 'jeton' => $jeton];
        $parties[$mode->value] = $acces;
        lireApi('carte.php', $acces, 403);
        lireApi('lieu.php?id=1', $acces, 403);

        lireApi('moment.php', $acces, 403, 'POST', ['moment' => 'Nuit']);

        // Même avec un jeton valide, on ne peut rien ajouter avant de choisir son compagnon.
        lireApi('decouvertes.php', $acces, 403, 'POST', ['lieu_id' => 1, 'rencontre_id' => 1]);

        // Le premier compagnon est shiny uniquement dans notre partie Blanc.
        $visite = $depot->trouver($id, $empreinte);
        $shiny = $mode === ModeJeu::Blanc;
        $visite->tirerShiny(fn(int $min, int $max) => $shiny ? $min : $max);
        $visite->choisir($visite->presente()['choix'][0]['id']);
        $depot->sauvegarder($visite);

        // En ouvrant un lieu, on ne doit pas ajouter le Pokémon au Pokédex.
        $foret = lireApi('lieu.php?id=1&moment=Nuit', $acces);
        verifierParcours($foret['visite']['moment'] === 'Jour'
            && str_ends_with($foret['lieu']['image'], '/foret-jour.webp')
            && $foret['rencontre']['pokemon']['nom'] === 'Chinchidou'
            && !$foret['rencontre']['decouvert'], 'La forêt utilise le moment enregistré malgré le paramètre dans l’URL');
        verifierParcours(!empty($foret['anecdote']) && !empty($foret['conseil']) && $foret['notes'] === []
            && ($foret['secret']['tour'] ?? null) === ($shiny ? 'foret' : null), 'Dialogues et notes de la forêt');

        // Une erreur ne doit pas changer le moment de la visite.
        lireApi('moment.php', $acces, 422, 'POST', ['moment' => 'Soir']);
        lireApi('moment.php', $acces, 422, 'POST', ['moment' => ['Nuit']]);
        lireApi('moment.php', $acces, 422, 'POST', ['moment' => 'Nuit', 'lieu_id' => 0]);
        lireApi('moment.php', $acces, 403, 'POST', ['moment' => 'Nuit', 'lieu_id' => 5]);
        verifierParcours(lireApi('carte.php', $acces)['visite']['moment'] === 'Jour',
            'La visite reste de jour si le lieu est verrouillé');

        // Depuis la forêt, on reçoit directement la scène de nuit.
        $nuit = lireApi('moment.php', $acces, 200, 'POST', ['moment' => 'Nuit', 'lieu_id' => 1]);
        verifierParcours($nuit['visite']['moment'] === 'Nuit'
            && str_ends_with($nuit['lieu']['image'], '/foret-nuit.webp')
            && $nuit['rencontre']['pokemon']['nom'] === 'Lugulabre'
            && $nuit['rencontre']['id'] !== $foret['rencontre']['id'], 'La nuit change le décor et la rencontre');

        verifierParcours(lireApi('lieu.php?id=1', $acces) === $nuit, 'La nuit reste enregistrée');
        if ($mode === ModeJeu::Blanc) {
            verifierParcours(lireApi('carte.php', $parties['Noir'])['visite']['moment'] === 'Jour',
                'Le changement ne touche pas la visite Noir');
        }

        // Depuis la carte, le navigateur envoie seulement le moment.
        $jour = lireApi('moment.php', $acces, 200, 'POST', ['moment' => 'Jour']);
        verifierParcours($jour === lireApi('carte.php', $acces), 'La carte est à jour');
        verifierParcours(lireApi('lieu.php?id=1', $acces) === $foret, 'Retour au jour sans modifier la collection');
        lireApi('lieu.php?id=5', $acces, 403);

        $carte = lireApi('carte.php', $acces);
        $lieux = $carte['lieux'];
        verifierParcours($carte['visite']['mode'] === $mode->value && $carte['visite']['total'] === 0,
            "Départ sans découverte en version {$mode->value}");
        verifierParcours(count($lieux) === 5 && array_sum(array_column($lieux, 'verrouille')) === 1,
            'Quatre lieux accessibles et un lieu verrouillé');
        foreach ($lieux as $lieu) {
            if ($lieu['x'] < 0 || $lieu['x'] > 100 || $lieu['y'] < 0 || $lieu['y'] > 100
                || $lieu['grotte'] !== $lieu['verrouille'] || $lieu['trouves'] !== 0) {
                throw new RuntimeException('Repère incorrect pour ' . $lieu['nom']);
            }
        }
        verifierParcours($carte['conseil'] !== '' && $carte['reprise'] !== ''
            && ($carte['secret'] !== null) === $shiny, 'Dialogues du compagnon');
    }

    $noir = $parties['Noir'];
    $blanc = $parties['Blanc'];
    lireApi('carte.php', ['id' => $noir['id'], 'jeton' => $blanc['jeton']], 401);
    echo "OK : le jeton d'une autre visite est refusé" . PHP_EOL;

    lireApi('lieu.php', $noir, 422);
    lireApi('lieu.php?id=abc', $noir, 422);
    lireApi('lieu.php?id=4294967295', $noir, 404);
    lireApi('lieu.php?id=1', ['id' => $noir['id'], 'jeton' => $blanc['jeton']], 401);
    echo "OK : identifiants invalides, lieu absent et mauvais jeton refusés" . PHP_EOL;

    // Une rencontre ne peut pas être ajoutée depuis un autre lieu ou une autre version.
    $jour = lireApi('lieu.php?id=1', $noir)['rencontre']['id'];
    $essai = ['lieu_id' => 1, 'rencontre_id' => $jour];
    // Mélanger les accès de deux onglets ne doit modifier aucune des deux visites.
    $melange = ['id' => $noir['id'], 'jeton' => $blanc['jeton']];
    lireApi('moment.php', $melange, 401, 'POST', ['moment' => 'Nuit']);
    lireApi('decouvertes.php', $melange, 401, 'POST', $essai);
    foreach ($parties as $partie) {
        $etat = lireApi('carte.php', $partie)['visite'];
        verifierParcours($etat['moment'] === 'Jour' && $etat['total'] === 0,
            'La visite reste intacte après un refus en version ' . $etat['mode']);
    }

    lireApi('decouvertes.php', $noir, 405);
    lireApi('decouvertes.php', [], 401, 'POST', $essai);
    lireApi('decouvertes.php', $noir, 422, 'POST', ['lieu_id' => 1]);
    lireApi('decouvertes.php', $blanc, 409, 'POST', $essai);
    lireApi('decouvertes.php', $noir, 409, 'POST', ['lieu_id' => 2, 'rencontre_id' => $jour]);
    lireApi('moment.php', $noir, 200, 'POST', ['moment' => 'Nuit']);
    lireApi('decouvertes.php', $noir, 409, 'POST', $essai);
    verifierParcours(lireApi('carte.php', $noir)['visite']['total'] === 0, 'Aucun ajout après les refus');

    verifierCollection($noir, $blanc, ModeJeu::Noir);
    verifierParcours(lireApi('carte.php', $blanc)['visite']['total'] === 0,
        'Les neuf découvertes de Noir restent séparées de Blanc');

    // On refait tout le parcours en Blanc sans ajouter de découvertes directement en base.
    $carteNoir = lireApi('carte.php', $noir);
    verifierCollection($blanc, $noir, ModeJeu::Blanc);
    verifierParcours(lireApi('carte.php', $noir) === $carteNoir, 'La partie Noir est restée intacte');

    // Les doubles clics ne doivent pas créer de lignes en plus dans MySQL.
    $compter = $bdd->prepare('SELECT COUNT(*), COUNT(DISTINCT pokemon_id) FROM decouvertes WHERE visite_id = ?');
    foreach ($parties as $version => $partie) {
        $compter->execute([$partie['id']]);
        [$lignes, $especes] = $compter->fetch(PDO::FETCH_NUM);
        verifierParcours($lignes === 9 && $especes === 9, "Neuf Pokémon différents en base pour $version");
    }
} finally {
    // Ces deux visites sont temporaires. On retire seulement les données créées par le test.
    $retirer = $bdd->prepare('DELETE FROM decouvertes WHERE visite_id = ?');
    $supprimer = $bdd->prepare('DELETE FROM visites WHERE id = ? AND empreinte_visite = ?');
    foreach ($parties as $partie) {
        $retirer->execute([$partie['id']]);
        $supprimer->execute([$partie['id'], hash('sha256', $partie['jeton'])]);
    }
}
