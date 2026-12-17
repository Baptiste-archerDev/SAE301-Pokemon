<?php
declare(strict_types=1);

require dirname(__DIR__, 3) . '/src/demarrage.php';

SessionAdmin::api(['GET'], function (): array {
    $depot = new DepotAdministration(ConnexionBDD::instance()->connexion());
    // On lit tous les compteurs dans la même transaction.
    return $depot->transaction(fn() => $depot->statistiques());
});
