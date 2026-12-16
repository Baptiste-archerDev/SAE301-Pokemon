<?php

declare(strict_types=1);

// PHP appelle cette fonction quand il rencontre une classe qui n'est pas encore chargée.
spl_autoload_register(function (string $classe): void {
    // Chaque classe du projet porte le même nom que son fichier.
    foreach (['', 'Modele/', 'Donnees/', 'Services/'] as $dossier) {
        $chemin = __DIR__ . '/' . $dossier . $classe . '.php';
        if (is_file($chemin)) {
            require_once $chemin;
            return;
        }
    }
});

// On affiche les dates de la visite à l'heure de Paris.
date_default_timezone_set('Europe/Paris');
