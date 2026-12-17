<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// Envoie un signalement à l'équipe. Il reste en attente jusqu'à la décision d'un administrateur.
Http::repondre(function (): array {
    Http::methode(['POST']);
    $donnees = Http::donnees();
    $idLieu = Saisie::entier($donnees['lieu_id'] ?? null);
    $texte = Saisie::texte($donnees['texte'] ?? null, 300, 'signalement');
    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    return $depot->transaction(function () use ($depot, $idLieu, $texte): array {
        $visite = Navigateur::visiteActive($depot);
        $lieu = (new Parcours($depot, $visite))->lieu($idLieu);
        $signalement = $depot->signaler($visite, $lieu, $texte);
        // Le visiteur ne reçoit que le statut, pas les informations de l'équipe.
        return ['statut' => $signalement->statut->value];
    });
});
