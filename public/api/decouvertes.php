<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// Le serveur vérifie que la rencontre correspond bien au lieu choisi.
ApiVisite::traiter('POST', function (Parcours $parcours, array $donnees): array {
    $idLieu = Saisie::entier($donnees['lieu_id'] ?? null);
    $idRencontre = Saisie::entier($donnees['rencontre_id'] ?? null);
    return $parcours->ajouter($idLieu, $idRencontre);
});
