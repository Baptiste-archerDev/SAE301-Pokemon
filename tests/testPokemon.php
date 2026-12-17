<?php

// Active la vérification stricte des types
declare(strict_types=1);

// Importe la classe Pokemon
require_once __DIR__ . '/../src/Modele/Pokemon.php';

// Crée Chinchidou avec un seul type
$chinchidou = new Pokemon(
    1,                          // Identifiant
    572,                        // Numéro du Pokédex
    "Chinchidou",               // Nom
    "Normal",                   // Type principal
    null,                       // Aucun type secondaire
    "Un petit Pokémon gris.",   // Description
    "chinchidou.webp",          // Image
    "Ordinaire",                // Catégorie
    true                        // Pokémon actif
);

// Crée Lugulabre avec deux types
$lugulabre = new Pokemon(
    2,                          // Identifiant
    609,                        // Numéro du Pokédex
    "Lugulabre",                // Nom
    "Spectre",                  // Type principal
    "Feu",                      // Type secondaire
    "Un lustre mystérieux.",    // Description
    "lugulabre.webp",           // Image
    "Ordinaire",                // Catégorie
    true                        // Pokémon actif
);

// Affiche les informations de Chinchidou
echo $chinchidou->nom . PHP_EOL;
echo $chinchidou->typePrincipal . PHP_EOL;

// Affiche les informations de Lugulabre
echo $lugulabre->nom . PHP_EOL;
echo $lugulabre->typePrincipal . PHP_EOL;
echo $lugulabre->typeSecondaire . PHP_EOL;

// Simule une ligne MySQL pour tester la classe sans connexion à la base
$ligne = [
    'id' => '3',
    'numero_pokedex' => '587',
    'nom' => 'Émolga',
    'type_principal' => 'Électrik',
    'type_secondaire' => 'Vol',
    'description' => 'Il plane entre les arbres.',
    'image' => 'emolga.webp',
    'categorie' => 'Ordinaire',
    'actif' => '0'
];
$emolga = Pokemon::depuisLigne($ligne);

// Chaque test doit retourner true pour réussir
$tests = [
    'Type principal' => $chinchidou->aPourType('Normal'),
    'Type secondaire en minuscules' => $lugulabre->aPourType('feu'),
    'Type absent' => !$lugulabre->aPourType('Eau'),
    'Majuscule accentuée' => $emolga->aPourType('électrik'),
    'Fiche avec un seul type' => $chinchidou->fiche()['types'] === ['Normal'],
    'Conversion du champ actif' => $emolga->actif === false,
    'Fiche complète depuis une ligne' => $emolga->fiche() === [
        'id' => 3,
        'numero' => 587,
        'nom' => 'Émolga',
        'types' => ['Électrik', 'Vol'],
        'description' => 'Il plane entre les arbres.',
        'image' => 'emolga.webp'
    ]
];

// Affiche le résultat de chaque test et signale les erreurs au terminal
foreach ($tests as $nom => $reussi) {
    if (!$reussi) {
        echo "Échec : $nom" . PHP_EOL;
        exit(1);
    }
    echo "OK : $nom" . PHP_EOL;
}
