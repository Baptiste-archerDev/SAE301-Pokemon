<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

Http::repondre(function (): array {
    Http::methode(['POST']);
    $donnees = Http::donnees();
    $idLieu = Saisie::entier($donnees['lieu_id'] ?? null);
    $idRencontre = Saisie::entier($donnees['rencontre_id'] ?? null);
    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    return $depot->transaction(function () use ($depot, $idLieu, $idRencontre): array {
        // En cas de double clic, le deuxième ajout attend la fin du premier.
        $visite = Navigateur::visiteActive($depot, true);
        $parcours = new Parcours($depot, $visite);
        return $parcours->ajouter($idLieu, $idRencontre);
    });
});
