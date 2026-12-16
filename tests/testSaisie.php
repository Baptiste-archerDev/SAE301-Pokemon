<?php

declare(strict_types=1);

// Le démarrage charge automatiquement Saisie, ModeJeu et ErreurSite.
require_once __DIR__ . '/../src/demarrage.php';

// Un identifiant peut venir de MySQL sous forme de nombre ou de l'URL sous forme de texte.
if (Saisie::entier('42') !== 42 || Saisie::entier(1) !== 1 || Saisie::entier('4294967295') !== 4294967295) {
    throw new RuntimeException('Mauvaise conversion des identifiants.');
}

if (Saisie::mode('Noir') !== ModeJeu::Noir || Saisie::mode('Blanc') !== ModeJeu::Blanc) {
    throw new RuntimeException('La version choisie ne correspond pas.');
}

// Chaque essai doit déclencher une erreur de saisie.
$essais = [
    'zéro' => fn() => Saisie::entier(0),
    'nombre négatif' => fn() => Saisie::entier(-1),
    'décimal' => fn() => Saisie::entier(1.5),
    'booléen' => fn() => Saisie::entier(true),
    'tableau' => fn() => Saisie::entier([]),
    'texte après le nombre' => fn() => Saisie::entier('1a'),
    'limite MySQL dépassée' => fn() => Saisie::entier('4294967296'),
    'limite personnalisée dépassée' => fn() => Saisie::entier(4, 3),
    'version inconnue' => fn() => Saisie::mode('Rouge'),
    'version absente' => fn() => Saisie::mode(null),
];

foreach ($essais as $nom => $essai) {
    try {
        $essai();
    } catch (ErreurSite $erreur) {
        if ($erreur->getCode() === 422) {
            continue;
        }
        throw $erreur;
    }

    throw new RuntimeException("Valeur acceptée par erreur : $nom");
}

echo "OK : identifiants, versions Noir et Blanc et 10 saisies refusées." . PHP_EOL;
