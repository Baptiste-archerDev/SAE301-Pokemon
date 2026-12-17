<?php

declare(strict_types=1);

require_once __DIR__ . '/../scripts/verifier-serveur.php';

// On simule une table absente sans supprimer de données dans MySQL.
$sql = file_get_contents(__DIR__ . '/../sql/schema.sql');
preg_match_all('/^CREATE TABLE\s+(\w+)/im', $sql, $resultats);
$tables = $resultats[1];
if (count($tables) !== 10 || tablesManquantes($tables) !== []) {
    throw new RuntimeException('La liste du contrôle ne correspond plus au schéma SQL.');
}

foreach ($tables as $nom) {
    $incomplet = array_diff($tables, [$nom]);
    if (tablesManquantes($incomplet) !== [$nom]) {
        throw new RuntimeException("La table manquante $nom aurait dû être signalée.");
    }
}
echo "OK : schéma complet et dix cas de table absente." . PHP_EOL;
