<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/demarrage.php';

// Seul le numéro du lieu vient de l'URL. La visite donne le mode et le moment.
ApiVisite::traiter('GET', function (Parcours $parcours, array $donnees): array {
    $id = Saisie::entier($donnees['id'] ?? null);
    return $parcours->scene($id);
});
