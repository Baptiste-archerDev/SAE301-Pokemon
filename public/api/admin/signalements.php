<?php
declare(strict_types=1);

require dirname(__DIR__, 3) . '/src/demarrage.php';

SessionAdmin::api(['GET', 'POST'], function (Administrateur $admin, string $methode, array $donnees): array {
    $depot = new DepotAdministration(ConnexionBDD::instance()->connexion());
    if ($methode === 'GET') {
        $statut = Saisie::choix($_GET['statut'] ?? 'EN_ATTENTE', ['EN_ATTENTE', 'VALIDE', 'REFUSE']);
        return ['signalements' => $depot->signalements($statut)];
    }

    // Le compte vient de la session, jamais du formulaire.
    $id = Saisie::entier($donnees['id'] ?? null);
    $decision = Saisie::choix($donnees['statut'] ?? null, ['VALIDE', 'REFUSE']);
    $depot->traiter($id, $decision, $admin);
    return ['id' => $id, 'statut' => $decision, 'administrateur_id' => $admin->id];
});
