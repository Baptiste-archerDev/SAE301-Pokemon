<?php
declare(strict_types=1);

require dirname(__DIR__, 3) . '/src/demarrage.php';

Http::repondre(function (): array {
    SessionAdmin::ouvrir();
    $methode = Http::methode(['GET', 'POST']);
    SessionAdmin::exigerCompte();
    if ($methode === 'POST') {
        SessionAdmin::verifierJeton($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    }
    session_write_close();
    $depot = new DepotContenus(ConnexionBDD::instance()->connexion());
    if ($methode === 'GET') {
        return $depot->transaction(fn() => $depot->catalogue());
    }
    // Le navigateur envoie une image en formulaire et les autres modifications en JSON.
    if (($_POST['action'] ?? '') === 'importer') {
        if (($_SERVER['HTTP_X_POKESAFARI'] ?? '') !== '1'
            || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
            throw new ErreurSite('Origine de la demande non reconnue.', 403);
        }
        return ['image' => Illustrations::importer($_FILES['image'] ?? null)];
    }
    $gestion = new GestionContenus($depot);
    return $gestion->traiter(Http::donnees());
});
