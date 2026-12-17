<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// Exemple : /api/pokedex.php?q=emol&type=Vol
// q : morceau du nom ou numéro exact. type : un type du menu, vide pour tous.
Http::repondre(function (): array {
    Http::methode(['GET']);
    $recherche = $_GET['q'] ?? '';
    $type = $_GET['type'] ?? '';

    // Un tableau (q[]=...) ou un texte trop long est refusé avant d'interroger MySQL.
    if (!is_string($recherche) || !is_string($type)
        || !mb_check_encoding($recherche, 'UTF-8') || !mb_check_encoding($type, 'UTF-8')
        || mb_strlen($recherche) > 100 || mb_strlen($type) > 24) {
        throw new ErreurSite('Recherche invalide.');
    }

    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    // Lecture seule : la visite et ses découvertes sont lues ensemble.
    return $depot->transaction(function () use ($depot, $recherche, $type): array {
        $visite = Navigateur::visiteActive($depot);
        $parcours = new Parcours($depot, $visite);
        return $parcours->pokedex(trim($recherche), trim($type));
    });
});
