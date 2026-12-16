<?php

// Active la vérification stricte des types
declare(strict_types=1);

// Importe notre classe Lieu
require_once __DIR__ . '/../src/Modele/Lieu.php';

// Crée un objet représentant la Forêt d'Empoigne
$foret = new Lieu(
    1,                          // Identifiant
    "Forêt d'Empoigne",         // Nom
    "Une forêt mystérieuse",    // Description
    25.5,                       // Position horizontale
    40.2,                       // Position verticale
    "foret-jour.webp",          // Image de jour
    "foret-nuit.webp",          // Image de nuit
    "Ordinaire",                // Catégorie
    true                        // Lieu actif
);

// Affiche les informations du lieu
echo $foret->nom . PHP_EOL;
echo $foret->description . PHP_EOL;
echo $foret->imageJour . PHP_EOL;

// Vérifie si la forêt est une grotte
if ($foret->estGrotte()) {
    echo "Ce lieu est une grotte." . PHP_EOL;
} else {
    echo "Ce lieu est un lieu ordinaire." . PHP_EOL;
}

// Affiche le chemin de l'image de jour
echo $foret->image('Jour') . PHP_EOL;

// Affiche le chemin de l'image de nuit
echo $foret->image('Nuit') . PHP_EOL;

// Crée un nouveau lieu sans image de nuit
$grotte = new Lieu(
    5,                          // Identifiant
    "Grotte légendaire",        // Nom
    "Une grotte mystérieuse",   // Description
    50.0,                       // Position horizontale
    80.0,                       // Position verticale
    "grotte.webp",              // Image de jour
    null,                       // Aucune image de nuit
    "Grotte",                   // Catégorie
    true                        // Lieu actif
);

// Vérifie si le lieu est une grotte
if ($grotte->estGrotte()) {
    echo "Ce lieu est une grotte." . PHP_EOL;
}

// Demande l'image de nuit
echo $grotte->image('Nuit') . PHP_EOL;

// Simule une ligne récupérée depuis la base de données
$ligne = [
    'id' => 2,
    'nom' => 'Désert Délassant',
    'description' => 'Un immense désert de sable',
    'position_x' => 35.5,
    'position_y' => 60.2,
    'image_jour' => 'desert-jour.webp',
    'image_nuit' => 'desert-nuit.webp',
    'categorie' => 'Ordinaire',
    'actif' => 1
];

// Affiche le nom contenu dans notre tableau
echo $ligne['nom'] . PHP_EOL;

// Transforme notre tableau en objet Lieu
$desert = Lieu::depuisLigne($ligne);

// Affiche les informations de notre nouvel objet
echo $desert->nom . PHP_EOL;
echo $desert->description . PHP_EOL;
echo $desert->image('Nuit') . PHP_EOL;