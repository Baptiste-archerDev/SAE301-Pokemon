<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/demarrage.php';
SessionAdmin::ouvrir();
$erreur = '';
$email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
try {
    if (Http::methode(['GET', 'POST']) === 'POST') {
        // On vérifie le formulaire avant de lire le compte.
        SessionAdmin::verifierJeton($_POST['csrf'] ?? null);
        $motDePasse = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
        SessionAdmin::connecter($email, $motDePasse);
        header('Location: /admin/', true, 303);
        exit;
    }
    if (isset($_SESSION['administrateur'])) {
        SessionAdmin::exigerCompte();
        header('Location: /admin/');
        exit;
    }
} catch (ErreurSite $e) {
    http_response_code($e->getCode());
    $erreur = $e->getMessage();
} catch (Throwable $e) {
    http_response_code(500);
    $erreur = 'Connexion au serveur impossible. Réessaie dans un instant.';
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Connexion · Administration PokéSafari</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
    <link rel="stylesheet" href="/assets/css/connexion.css">
</head>
<body class="connexion">
    <main>
        <p>PokéSafari</p>
        <h1>Administration</h1>
        <form action="/admin/connexion.php" method="post">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <label>E-mail
                <input type="email" name="email" autocomplete="username" maxlength="254" required
                    value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            </label>
            <label>Mot de passe
                <input name="mot_de_passe" type="password" autocomplete="current-password" required>
            </label>
            <?php if ($erreur): ?>
                <p class="erreur" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif ?>
            <button type="submit" class="principal">Se connecter</button>
            <a href="/">Retour à la visite</a>
        </form>
    </main>
</body>
</html>
