<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// La carte se consulte sans modifier la visite.
Http::repondre(function (): array {
    Http::methode(['GET']);
    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    // On lit la visite et sa collection ensemble pour garder les compteurs à jour.
    return $depot->transaction(function () use ($depot): array {
        // Le numéro de visite et le jeton viennent de l'onglet qui demande la carte.
        $visite = Navigateur::visiteActive($depot);
        $parcours = new Parcours($depot, $visite);
        return $parcours->carte();
    });
});
