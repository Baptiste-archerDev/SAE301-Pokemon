<?php

declare(strict_types=1);

// Lancer le serveur local dans un autre terminal avec php -S 127.0.0.1:8032 -t public
// Puis lancer php tests/testApiVisite.php depuis la racine du projet.
require_once __DIR__ . '/../src/demarrage.php';

if (PHP_SAPI !== 'cli') {
    exit;
}

// Envoie une demande au serveur local et vérifie le code HTTP et la réponse JSON.
function appelerVisite(array $donnees, int $statut, ?array $acces = null): array
{
    $entetes = ['Content-Type: application/json', 'X-PokeSafari: 1'];
    if ($acces !== null) {
        $entetes[] = 'X-Id-Visite: ' . $acces['id_visite'];
        $entetes[] = 'X-Jeton-Visite: ' . $acces['jeton'];
    }

    $contexte = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => $entetes,
        'content' => json_encode($donnees, JSON_THROW_ON_ERROR),
        'timeout' => 5,
        'follow_location' => 0,
        // On veut aussi lire le message JSON quand l'API refuse une demande.
        'ignore_errors' => true
    ]]);

    $texte = file_get_contents('http://127.0.0.1:8032/api/visite.php', false, $contexte);
    $ligne = $http_response_header[0] ?? '';
    if ($texte === false || !str_contains($ligne, " $statut ")) {
        throw new RuntimeException("Réponse attendue : $statut. Réponse reçue : $ligne");
    }

    $reponse = json_decode($texte, true, 16, JSON_THROW_ON_ERROR);
    if ($statut >= 400 && !isset($reponse['erreur'])) {
        throw new RuntimeException("Le message d'erreur manque.");
    }
    return $reponse;
}

function testerApi(bool $resultat, string $test): void
{
    if (!$resultat) {
        throw new RuntimeException("Échec : $test");
    }
    echo "OK : $test" . PHP_EOL;
}

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotVisites($bdd);
$creees = [];

try {
    appelerVisite(['action' => 'nouvelle', 'mode' => 'Rouge'], 422);
    echo "OK : version inconnue refusée" . PHP_EOL;

    // On crée deux parties pour simuler deux onglets indépendants.
    foreach (['Noir', 'Blanc'] as $mode) {
        $partie = appelerVisite(['action' => 'nouvelle', 'mode' => $mode], 200);
        $creees[$mode] = $partie;
        testerApi($partie['mode'] === $mode && $partie['moment'] === 'Jour'
            && count($partie['choix']) === 3 && $partie['compagnon'] === null, "Trois compagnons en version $mode");

        $visite = $depot->trouver($partie['id_visite'], hash('sha256', $partie['jeton']));
        testerApi($visite?->tirageShinyEffectue === true, "Tirage enregistré en version $mode");
    }

    $noir = $creees['Noir'];
    $blanc = $creees['Blanc'];
    testerApi($noir['jeton'] !== $blanc['jeton'] && $noir['id_visite'] !== $blanc['id_visite'], 'Accès distincts');

    $choix = $noir['choix'][0];
    $demande = ['action' => 'confirmer', 'compagnon_id' => $choix['id']];
    appelerVisite($demande, 401);
    $melange = ['id_visite' => $noir['id_visite'], 'jeton' => $blanc['jeton']];
    appelerVisite($demande, 401, $melange);
    echo "OK : accès absent ou mélangé refusé" . PHP_EOL;

    appelerVisite(['action' => 'confirmer', 'compagnon_id' => 99999], 422, $noir);
    echo "OK : compagnon inconnu refusé" . PHP_EOL;
    $confirmation = appelerVisite($demande, 200, $noir);
    testerApi($confirmation['compagnon'] === $choix, 'Compagnon et apparence conservés');
    testerApi(appelerVisite($demande, 200, $noir) === $confirmation, 'Double clic sans changement');

    // Une fois le choix confirmé, changer de compagnon doit être impossible.
    $demande['compagnon_id'] = $noir['choix'][1]['id'];
    appelerVisite($demande, 409, $noir);
    $relue = $depot->trouver($noir['id_visite'], hash('sha256', $noir['jeton']));
    testerApi($relue->compagnon->id === $choix['id'], 'Choix initial conservé en base');
    $autre = $depot->trouver($blanc['id_visite'], hash('sha256', $blanc['jeton']));
    testerApi($autre->compagnon === null, 'La visite Blanc reste indépendante');
} finally {
    // Les requêtes HTTP ont leur propre connexion. On retire uniquement les parties du test.
    $supprimer = $bdd->prepare('DELETE FROM visites WHERE id = ? AND empreinte_visite = ?');
    foreach ($creees as $partie) {
        $supprimer->execute([$partie['id_visite'], hash('sha256', $partie['jeton'])]);
    }
}
