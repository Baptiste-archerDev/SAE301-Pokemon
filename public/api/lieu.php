<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// Exemple : /api/lieu.php?id=1 pour ouvrir la forêt.
Http::repondre(function (): array {
    Http::methode(['GET']);
    $id = Saisie::entier($_GET['id'] ?? null);
    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    // Le mode et le moment viennent de la visite enregistrée, jamais de l'URL.
    return $depot->transaction(function () use ($depot, $id): array {
        $visite = Navigateur::visiteActive($depot);
        $parcours = new Parcours($depot, $visite);
        return $parcours->scene($id);
    });
});
