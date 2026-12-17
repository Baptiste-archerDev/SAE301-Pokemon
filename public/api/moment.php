<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

Http::repondre(function (): array {
    Http::methode(['POST']);
    $donnees = Http::donnees();
    $moment = Saisie::choix($donnees['moment'] ?? null, ['Jour', 'Nuit']);
    $idLieu = isset($donnees['lieu_id']) ? Saisie::entier($donnees['lieu_id']) : null;
    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    return $depot->transaction(function () use ($depot, $moment, $idLieu): array {
        // On bloque les autres modifications de cette visite le temps du changement.
        $visite = Navigateur::visiteActive($depot, true);
        $visite->changerMoment($moment);
        $parcours = new Parcours($depot, $visite);

        // Sans lieu, on reste sur la carte. Sinon on recharge le décor et la rencontre.
        $reponse = $idLieu === null ? $parcours->carte() : $parcours->scene($idLieu);

        // Si le lieu est verrouillé, on n'arrive pas ici et le moment reste inchangé.
        $depot->sauvegarder($visite);
        return $reponse;
    });
});
