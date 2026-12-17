<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

ApiVisite::traiter('POST', function (Parcours $parcours, array $donnees, DepotVisites $depot): array {
    $moment = Saisie::choix($donnees['moment'] ?? null, ['Jour', 'Nuit']);
    $idLieu = isset($donnees['lieu_id']) ? Saisie::entier($donnees['lieu_id']) : null;
    $parcours->visite->changerMoment($moment);

    // Si le lieu est verrouillé, on garde le moment enregistré avant la demande.
    $reponse = $idLieu === null ? $parcours->carte() : $parcours->scene($idLieu);
    $depot->sauvegarder($parcours->visite);
    return $reponse;
});
