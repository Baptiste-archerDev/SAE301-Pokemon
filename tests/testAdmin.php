<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/src/demarrage.php';

// Ce test ne crée aucun compte dans MySQL.
function refusAttendu(callable $action, int $code): void
{
    try {
        $action();
    } catch (ErreurSite $e) {
        if ($e->getCode() === $code) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException("Le serveur aurait dû refuser la demande ($code).");
}

SessionAdmin::ouvrir();
refusAttendu(fn() => SessionAdmin::exigerCompte(), 401);
refusAttendu(fn() => SessionAdmin::verifierJeton(null), 403);
refusAttendu(fn() => SessionAdmin::verifierJeton('incorrect'), 403);
SessionAdmin::verifierJeton($_SESSION['csrf']);
SessionAdmin::fermer();

$secret = bin2hex(random_bytes(16));
$compte = new Administrateur(1, 'test@example.org', password_hash($secret, PASSWORD_DEFAULT));
if (!$compte->verifier($secret) || $compte->verifier('incorrect')) {
    throw new RuntimeException('Erreur de vérification du mot de passe.');
}
echo "OK : compte, session et jeton." . PHP_EOL;
