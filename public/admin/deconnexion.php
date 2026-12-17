<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/demarrage.php';
SessionAdmin::ouvrir();
try {
    // Ouvrir un lien ne doit pas déconnecter le compte.
    Http::methode(['POST']);
    SessionAdmin::verifierJeton($_POST['csrf'] ?? null);
    SessionAdmin::fermer();
    header('Location: /admin/connexion.php', true, 303);
} catch (ErreurSite $e) {
    http_response_code($e->getCode());
    header('Content-Type: text/plain; charset=utf-8');
    echo $e->getMessage();
}
