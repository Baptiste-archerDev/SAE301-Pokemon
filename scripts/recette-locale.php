<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$racine = dirname(__DIR__);
require $racine . '/src/demarrage.php';

// On ne reprend jamais la configuration habituelle par défaut.
$fichier = isset($argv[1]) ? realpath($argv[1]) : false;
if (!$fichier || !is_file($fichier)) {
    fwrite(STDERR, "Indique le fichier PHP de la base de test." . PHP_EOL);
    exit(1);
}
$config = require $fichier;
if (!in_array($config['hote'] ?? '', ['localhost', '127.0.0.1', '::1'], true)
    || !str_ends_with($config['base'] ?? '', '_test')) {
    fwrite(STDERR, "Utilise une base locale dont le nom finit par _test." . PHP_EOL);
    exit(1);
}

// Le serveur et les tests doivent utiliser la même base.
putenv('SAFARI_CONFIG=' . $fichier);
$serveur = null;
$code = 1;
try {
    $bdd = ConnexionBDD::instance()->connexion();
    if ($bdd->query('SELECT DATABASE()')->fetchColumn() !== $config['base']) {
        throw new RuntimeException('La base ouverte ne correspond pas à la configuration.');
    }

    // Si le port est pris, on ne doit pas envoyer les tests à un autre site.
    $adresse = '127.0.0.1:8032';
    $port = @stream_socket_server('tcp://' . $adresse);
    if (!$port) {
        throw new RuntimeException('Le port 8032 est déjà utilisé. Arrête le serveur avant le test.');
    }
    fclose($port);

    $serveur = proc_open([PHP_BINARY, '-S', $adresse, '-t', 'public'], [
        1 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'],
        2 => ['redirect', 1]
    ], $tuyaux, $racine);
    if (!is_resource($serveur)) {
        throw new RuntimeException('Impossible de lancer PHP.');
    }

    // On attend que le serveur accepte les connexions.
    $pret = false;
    for ($i = 0; $i < 50; $i++) {
        usleep(100000);
        if (!proc_get_status($serveur)['running']) {
            break;
        }
        $socket = @stream_socket_client('tcp://' . $adresse, $numero, $message, 0.2);
        if ($socket) {
            fclose($socket);
            $pret = true;
            break;
        }
    }
    if (!$pret) {
        throw new RuntimeException('Vérifie que le port 8032 est libre.');
    }

    $tests = glob($racine . '/tests/*.php');
    if (!$tests) {
        throw new RuntimeException('Aucun test trouvé.');
    }
    foreach ($tests as $test) {
        $commande = [PHP_BINARY, 'tests/' . basename($test)];
        if (basename($test) === 'testAcces.php') {
            $commande[] = '--complet';
        }
        if (!proc_get_status($serveur)['running']) {
            throw new RuntimeException('Le serveur local est arrêté.');
        }
        $processus = proc_open($commande, [], $tuyaux, $racine);
        if (!is_resource($processus) || proc_close($processus) !== 0) {
            throw new RuntimeException('Échec de ' . basename($test));
        }
    }
    echo count($tests) . " fichiers de tests réussis." . PHP_EOL;
    $code = 0;
} catch (Throwable $e) {
    fwrite(STDERR, $e instanceof RuntimeException && !$e instanceof PDOException
        ? $e->getMessage() . PHP_EOL : "Vérifie PHP et la base locale." . PHP_EOL);
} finally {
    // On arrête seulement le serveur lancé par ce script.
    if (is_resource($serveur)) {
        proc_terminate($serveur);
        proc_close($serveur);
    }
}
exit($code);
