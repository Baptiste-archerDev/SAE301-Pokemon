<?php

declare(strict_types=1);

// Dans un autre terminal, lancer php -S 127.0.0.1:8032 -t public
if (PHP_SAPI !== 'cli') {
    exit;
}

// On reste sur le serveur local et on ne suit pas les redirections.
function testerAcces(string $chemin, int $attendu, string $methode = 'GET', array $donnees = []): array
{
    $options = [
        'method' => $methode,
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => 5
    ];
    if ($methode === 'POST') {
        $options['header'] = ['X-PokeSafari: 1', 'Content-Type: application/json'];
        $options['content'] = json_encode($donnees, JSON_THROW_ON_ERROR);
    }

    $contexte = stream_context_create(['http' => $options]);
    $texte = @file_get_contents('http://127.0.0.1:8032' . $chemin, false, $contexte);
    if ($texte === false) {
        throw new RuntimeException('Vérifie le serveur local sur le port 8032.');
    }

    $entetes = $http_response_header ?? [];
    $statut = $entetes[0] ?? '';
    // Le serveur PHP peut renvoyer index.html pour une adresse inconnue.
    // On accepte cette réponse uniquement si elle est identique à l'accueil.
    if ($attendu === 404 && str_contains($statut, ' 200 ')
        && $texte === file_get_contents(__DIR__ . '/../public/index.html')) {
        return $entetes;
    }
    if (!str_contains($statut, " $attendu ")) {
        throw new RuntimeException("$methode $chemin : réponse attendue $attendu, reçue $statut");
    }

    // Une erreur de l’API doit donner un message, sans renvoyer les données de la visite.
    if (str_starts_with($chemin, '/api/')) {
        $reponse = json_decode($texte, true, 16, JSON_THROW_ON_ERROR);
        if ($attendu === 200) {
            if ($reponse !== ['reprise' => false]) {
                throw new RuntimeException('Une visite est proposée sans cookie.');
            }
        } elseif (!is_array($reponse) || array_keys($reponse) !== ['erreur']
            || !is_string($reponse['erreur']) || trim($reponse['erreur']) === '') {
            throw new RuntimeException("Réponse inattendue pour $chemin.");
        }
    }
    return $entetes;
}

// On vérifie d'abord que le serveur répond bien à la racine du site.
testerAcces('/', 200);
testerAcces('/api/visite.php', 200);

// On refuse aussi une copie accidentelle dans public, même si le serveur la masque.
foreach (['/.env', '/config/local.php', '/sql/schema.sql', '/src/demarrage.php',
          '/scripts/verifier-serveur.php', '/tests/testServeur.php'] as $chemin) {
    if (file_exists(__DIR__ . '/../public' . $chemin)) {
        throw new RuntimeException("Fichier privé présent dans public : $chemin");
    }
    testerAcces($chemin, 404);
}
echo "OK : les fichiers privés restent hors du site local." . PHP_EOL;

// Sans numéro et jeton de visite, même une demande bien remplie doit être refusée.
foreach (['carte.php', 'lieu.php?id=1', 'pokedex.php'] as $route) {
    testerAcces('/api/' . $route, 401);
}
testerAcces('/api/moment.php', 401, 'POST', ['moment' => 'Nuit']);
testerAcces('/api/decouvertes.php', 401, 'POST', ['lieu_id' => 1, 'rencontre_id' => 1]);
foreach (['observations.php', 'signalements.php'] as $route) {
    testerAcces('/api/' . $route, 401, 'POST', ['lieu_id' => 1, 'texte' => 'Test local']);
}
echo "OK : les sept accès sans visite sont refusés." . PHP_EOL;

// Tant que la session admin manque, le catalogue doit rester indisponible.
if (!is_file(__DIR__ . '/../src/Services/SessionAdmin.php')) {
    testerAcces('/admin/', 503);
    echo "À refaire après A3a : la connexion admin est indisponible." . PHP_EOL;
} else {
    $entetes = testerAcces('/admin/', 302);
    if (!in_array('Location: /admin/connexion.php', $entetes, true)) {
        throw new RuntimeException('La page admin doit renvoyer vers la connexion.');
    }
    testerAcces('/admin/connexion.php', 200);
    echo "OK : sans session, on arrive sur la page de connexion." . PHP_EOL;
}
