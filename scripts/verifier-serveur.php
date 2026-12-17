<?php

declare(strict_types=1);

// Ce contrôle se lance dans le terminal, jamais depuis une page du site.
if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once __DIR__ . '/../src/demarrage.php';

function verifierServeur(): bool
{
    $erreurs = [];
    if (PHP_VERSION_ID < 80400) {
        $erreurs[] = 'Utilise PHP 8.4 ou plus récent.';
    }

    // PDO sert à lire MySQL et mbstring permet de traiter les textes accentués.
    foreach (['pdo_mysql', 'mbstring'] as $extension) {
        if (!extension_loaded($extension)) {
            $erreurs[] = "Active l’extension $extension.";
        }
    }

    // GD sera utilisé par la gestion des images de l’administration.
    if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
        echo "À prévoir pour K3 : activer GD avec la lecture et l’écriture WebP." . PHP_EOL;
    }

    if (extension_loaded('pdo_mysql')) {
        try {
            $bdd = ConnexionBDD::instance()->connexion();
            // On lit seulement la liste des tables de la base utilisée par le site.
            $tables = $bdd->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")
                ->fetchAll(PDO::FETCH_COLUMN);
            $manquantes = tablesManquantes($tables);
            if ($manquantes) {
                $erreurs[] = 'Tables absentes ou inaccessibles : ' . implode(', ', $manquantes);
            }
        } catch (Throwable $e) {
            // Les détails de connexion doivent rester sur le serveur.
            $erreurs[] = 'Vérifie la configuration MySQL et les droits de lecture.';
        }
    }

    foreach ($erreurs as $message) {
        fwrite(STDERR, $message . PHP_EOL);
    }
    return !$erreurs;
}

function tablesManquantes(array $tables): array
{
    // Ces noms correspondent aux tables créées dans sql/schema.sql.
    $attendues = [
        'compagnons', 'lieux', 'pokemons', 'rencontres', 'anecdotes',
        'visites', 'decouvertes', 'observations', 'administrateurs', 'signalements'
    ];
    return array_values(array_diff($attendues, $tables));
}

// Le test peut charger les fonctions sans lancer la connexion réelle.
if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    if (!verifierServeur()) {
        exit(1);
    }
    echo "OK : PHP " . PHP_VERSION . ", pdo_mysql, mbstring et les dix tables MySQL." . PHP_EOL;
}
