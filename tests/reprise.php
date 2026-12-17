<?php

declare(strict_types=1);

// Dans un premier terminal : php -S 127.0.0.1:8032 -t public
// Dans un deuxième terminal : php tests/reprise.php
require_once __DIR__ . '/../src/demarrage.php';

if (PHP_SAPI !== 'cli') {
    exit;
}

function verifierReprise(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException("Échec : $test");
    }
    echo "OK : $test" . PHP_EOL;
}

// Sans données, on simule le chargement de l'accueil. Avec des données, on simule un clic.
function demanderVisite(?array $donnees, string $cookie = '', int $statut = 200, array $acces = []): array
{
    $entetes = ['X-PokeSafari: 1', 'Content-Type: application/json'];
    if ($cookie !== '') {
        $entetes[] = 'Cookie: safari_visite=' . $cookie;
    }
    if ($acces) {
        $entetes[] = 'X-Id-Visite: ' . $acces['id_visite'];
        $entetes[] = 'X-Jeton-Visite: ' . $acces['jeton'];
    }

    $options = [
        'method' => $donnees === null ? 'GET' : 'POST',
        'header' => $entetes,
        'ignore_errors' => true,
        'follow_location' => 0,
        'timeout' => 5
    ];
    if ($donnees !== null) {
        $options['content'] = json_encode($donnees, JSON_THROW_ON_ERROR);
    }

    $contexte = stream_context_create(['http' => $options]);
    $texte = file_get_contents('http://127.0.0.1:8032/api/visite.php', false, $contexte);
    if ($texte === false || !str_contains($http_response_header[0], " $statut ")) {
        throw new RuntimeException("Réponse HTTP inattendue. Code attendu : $statut");
    }

    // On sépare la valeur du cookie de ses options pour vérifier sa durée et sa protection.
    $valeur = '';
    $optionsCookie = '';
    foreach ($http_response_header as $ligne) {
        if (str_starts_with($ligne, 'Set-Cookie: safari_visite=')) {
            [$valeur, $optionsCookie] = explode(';', substr($ligne, strlen('Set-Cookie: safari_visite=')), 2);
        }
    }
    return [json_decode($texte, true, 16, JSON_THROW_ON_ERROR), $valeur, strtolower($optionsCookie)];
}

$bdd = ConnexionBDD::instance()->connexion();
$creees = [];
$reprendre = ['action' => 'reprendre'];
try {
    [$accueil] = demanderVisite(null);
    verifierReprise($accueil === ['reprise' => false], 'Aucune sauvegarde au départ');
    demanderVisite($reprendre, '', 401);

    // Le premier onglet accepte le cookie et démarre une partie Noir.
    [$noir, $cookie, $options] = demanderVisite(['action' => 'nouvelle', 'mode' => 'Noir', 'memoriser' => true]);
    $creees[] = $noir;
    verifierReprise(str_starts_with($cookie, $noir['id_visite'] . '.'), 'Identifiant présent dans le cookie');
    verifierReprise(str_contains($options, 'max-age=7776000') && str_contains($options, 'httponly')
        && str_contains($options, 'samesite=lax') && str_contains($options, 'path=/api/'), 'Cookie protégé pendant 90 jours');

    [$accueil, , $renouvellement] = demanderVisite(null, $cookie);
    verifierReprise($accueil === ['reprise' => true] && $renouvellement === '', 'Actualiser affiche seulement la possibilité de reprendre');
    [$avantChoix] = demanderVisite($reprendre, $cookie);
    verifierReprise($avantChoix === $noir, 'Même tirage avant le choix du compagnon');

    $choix = ['action' => 'confirmer', 'compagnon_id' => $noir['choix'][0]['id']];
    demanderVisite($choix, $cookie, 401);
    [$confirmation] = demanderVisite($choix, $cookie, 200, $noir);
    [$suite, $renouvele] = demanderVisite($reprendre, $cookie);
    verifierReprise($suite['compagnon'] === $confirmation['compagnon'] && $renouvele === $cookie,
        'Le compagnon est conservé après une reprise manuelle');

    // On ajoute une découverte à la première visite pour tester une vraie reprise.

    [$autreNoir, $autreCookie] = demanderVisite(['action' => 'nouvelle', 'mode' => 'Noir', 'memoriser' => true]);
    $creees[] = $autreNoir;
    $ajout = $bdd->prepare("INSERT INTO decouvertes (visite_id, rencontre_id, pokemon_id)
        SELECT ?, id, pokemon_id FROM rencontres
        WHERE actif = 1 AND mode = 'Noir' AND condition_acces = 0 ORDER BY id LIMIT 1");
    $ajout->execute([$noir['id_visite']]);
    [$collection] = demanderVisite($reprendre, $cookie);
    verifierReprise($collection['total'] === 1 && $collection['ordinaires'] === 1,
        'La reprise retrouve le Pokémon ordinaire');

    // On confirme à nouveau le même compagnon après avoir découvert un Pokémon.
    [$deuxiemeChoix] = demanderVisite($choix, $cookie, 200, $noir);
    verifierReprise($deuxiemeChoix['total'] === 1 && $deuxiemeChoix['ordinaires'] === 1,
        'Confirmer deux fois le même compagnon conserve les compteurs');

    [$autreCollection] = demanderVisite($reprendre, $autreCookie);
    verifierReprise($autreCollection['total'] === 0, 'Deux visites Noir gardent des collections séparées');

    // On refuse une demande qui présente le bon numéro avec un secret incorrect.
    $fauxCookie = $noir['id_visite'] . '.' . str_repeat('0', 64);
    [, , $effacement] = demanderVisite($reprendre, $fauxCookie, 401);
    verifierReprise(str_contains($effacement, 'max-age=0'), 'Sauvegarde invalide supprimée');

    // Le deuxième onglet refuse les cookies. Le premier conserve son accès en mémoire.
    [$blanc, , $effacement] = demanderVisite(['action' => 'nouvelle', 'mode' => 'Blanc', 'memoriser' => false], $cookie);
    $creees[] = $blanc;
    verifierReprise(str_contains($effacement, 'max-age=0'), 'Le refus efface le cookie précédent');
    [$premierOnglet] = demanderVisite($choix, '', 200, $noir);
    verifierReprise($premierOnglet['mode'] === 'Noir' && $blanc['mode'] === 'Blanc', 'Les deux onglets restent indépendants');

    [$sansAccord, , $options] = demanderVisite(['action' => 'nouvelle', 'mode' => 'Blanc']);
    $creees[] = $sansAccord;
    verifierReprise($options === '', 'Aucun cookie sans accord explicite');
} finally {
    // On retire seulement les parties créées par ce test.
    $retirer = $bdd->prepare('DELETE FROM decouvertes WHERE visite_id = ?');
    $supprimer = $bdd->prepare('DELETE FROM visites WHERE id = ? AND empreinte_visite = ?');
    foreach ($creees as $partie) {
        $retirer->execute([$partie['id_visite']]);
        $supprimer->execute([$partie['id_visite'], hash('sha256', $partie['jeton'])]);
    }
}
