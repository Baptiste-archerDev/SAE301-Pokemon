<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// Ajoute une note au journal privé du lieu. Elle n'est jamais envoyée à l'équipe.
Http::repondre(function (): array {
    Http::methode(['POST']);
    $donnees = Http::donnees();
    $idLieu = Saisie::entier($donnees['lieu_id'] ?? null);
    $texte = Saisie::texte($donnees['texte'] ?? null, 300, 'note');
    $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

    return $depot->transaction(function () use ($depot, $idLieu, $texte): array {
        $visite = Navigateur::visiteActive($depot);
        // lieu() refuse un lieu fermé ou la grotte encore verrouillée.
        $lieu = (new Parcours($depot, $visite))->lieu($idLieu);
        return $depot->noter($visite, $lieu, $texte);
    });
});
