<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/src/demarrage.php';

// Après la déconnexion, le navigateur doit redemander la page au serveur.
header('Cache-Control: no-store');
if (!class_exists(SessionAdmin::class)) {
    http_response_code(503);
    exit('Connexion administrateur indisponible.');
}

try {
    // On vérifie le compte avant de lire les données.
    SessionAdmin::ouvrir();
    SessionAdmin::exigerCompte();
    $jeton = $_SESSION['csrf'] ?? '';
    if (!is_string($jeton) || $jeton === '') {
        throw new RuntimeException();
    }
    session_write_close();
} catch (ErreurSite $e) {
    header('Location: /admin/connexion.php');
    exit;
} catch (Throwable $e) {
    http_response_code(503);
    exit('Session indisponible.');
}

try {
    $depot = new DepotContenus(ConnexionBDD::instance()->connexion());
    // On protège les caractères spéciaux avant de placer les données dans la page.
    $json = json_encode($depot->catalogue(), JSON_HEX_TAG | JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(503);
    exit('Catalogue indisponible.');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion du catalogue · PokéSafari</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script defer src="/assets/js/admin.js"></script>
</head>
<body>
<header>
    <strong>PokéSafari / Administration</strong>
    <form action="/admin/deconnexion.php" method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($jeton, ENT_QUOTES, 'UTF-8') ?>">
        <button>Se déconnecter</button>
    </form>
</header>
<main><h1>Catalogue</h1><div id="gestion"></div></main>
<script type="application/json" id="catalogue"><?= $json ?></script>
</body>
</html>