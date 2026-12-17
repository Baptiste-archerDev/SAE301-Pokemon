<?php
declare(strict_types=1);

// Ce script se lance uniquement dans le terminal.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/demarrage.php';

$email = trim($argv[1] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    fwrite(STDERR, "Utilisation : php scripts/creer-admin.php adresse@example.org\n");
    exit(1);
}
fwrite(STDERR, "Mot de passe sur l’entrée standard (visible en saisie directe)\n");
$motDePasse = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($motDePasse) < 12 || strlen($motDePasse) > 72 || str_contains($motDePasse, "\0")) {
    fwrite(STDERR, "Choisis un mot de passe de 12 à 72 octets.\n");
    exit(1);
}
try {
    $depot = new DepotAdministration(ConnexionBDD::instance()->connexion());
    if ($depot->compte($email)) {
        fwrite(STDERR, "Cette adresse est déjà utilisée.\n");
        exit(1);
    }
    $depot->creerCompte($email, $motDePasse);
    echo "Compte administrateur créé.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Création impossible. Vérifie la configuration, les droits et l’import SQL.\n");
    exit(1);
}
