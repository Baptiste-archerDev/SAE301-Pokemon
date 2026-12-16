<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/demarrage.php';

// On arrête le test dès que le résultat est différent de celui attendu.
function verifierVisite(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("Échec : $message");
    }
    echo "OK : $message" . PHP_EOL;
}

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotVisites($bdd);

// Chaque partie de test a sa propre empreinte.
$cleNoir = hash('sha256', random_bytes(32));
$cleBlanc = hash('sha256', random_bytes(32));

// On regroupe les écritures pour pouvoir toutes les annuler à la fin.
$bdd->beginTransaction();
try {
    $compagnons = $depot->compagnons();
    verifierVisite(count($compagnons) === 3, 'Les trois compagnons sont disponibles');

    $idNoir = $depot->creer($cleNoir, ModeJeu::Noir);
    $idBlanc = $depot->creer($cleBlanc, ModeJeu::Blanc);
    verifierVisite($idNoir !== $idBlanc, 'Chaque visite a son propre identifiant');
    verifierVisite($depot->trouver($idNoir, $cleBlanc) === null, 'Une autre empreinte ne donne pas accès à la visite');

    $noir = $depot->trouver($idNoir, $cleNoir, true);
    verifierVisite($noir?->mode === ModeJeu::Noir && $noir->moment === 'Jour', 'La visite Noir commence de jour');
    verifierVisite(!$noir->tirageShinyEffectue && $noir->compagnon === null, 'Aucun tirage ni choix au départ');

    // On impose les deux résultats possibles pour éviter un test aléatoire.
    $gagnant = fn(int $min, int $max) => $min;
    $perdant = fn(int $min, int $max) => $max;
    $shiny = $noir->tirerShiny($gagnant);
    $noir->choisir($shiny->id);
    $noir->changerMoment('Nuit');
    $depot->sauvegarder($noir);

    // On relit les données depuis MySQL pour vérifier ce qui a été enregistré.
    $relue = $depot->trouver($idNoir, $cleNoir);
    verifierVisite($relue->compagnon?->id === $shiny->id && $relue->estShiny(), 'Le compagnon choisi reste shiny');
    verifierVisite($relue->tirerShiny($perdant)?->id === $shiny->id, 'Le tirage gagnant reste enregistré');
    verifierVisite($relue->moment === 'Nuit', 'La nuit est conservée');

    $blanc = $depot->trouver($idBlanc, $cleBlanc, true);
    verifierVisite($blanc->mode === ModeJeu::Blanc && $blanc->moment === 'Jour', 'La visite Blanc reste indépendante');
    $blanc->tirerShiny($perdant);
    $depot->sauvegarder($blanc);
    $relue = $depot->trouver($idBlanc, $cleBlanc);
    verifierVisite($relue->tirageShinyEffectue && $relue->tirerShiny($gagnant) === null, 'Un tirage perdant ne se rejoue pas');
} finally {
    // Même si un test échoue, les visites fictives ne restent pas dans la base.
    $bdd->rollBack();
}

verifierVisite(
    $depot->trouver($idNoir, $cleNoir) === null && $depot->trouver($idBlanc, $cleBlanc) === null,
    'Les deux visites de test ont été retirées'
);
