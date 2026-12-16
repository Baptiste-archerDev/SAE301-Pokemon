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
    $catalogue = $depot->catalogue();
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
</head>
<body>
<header>
    <strong>PokéSafari / Administration</strong>
    <form action="/admin/deconnexion.php" method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($jeton, ENT_QUOTES, 'UTF-8') ?>">
        <button>Se déconnecter</button>
    </form>
</header>
<main>
    <h1>Catalogue</h1>
    <div class="colonnes">
        <?php foreach (['lieux' => 'Lieux', 'fiches' => 'Pokémon'] as $groupe => $titre): ?>
            <section>
                <h2><?= $titre ?></h2>
                <ul>
                    <?php foreach ($catalogue[$groupe] as $ligne): ?>
                        <li><?= htmlspecialchars($ligne['nom'], ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>