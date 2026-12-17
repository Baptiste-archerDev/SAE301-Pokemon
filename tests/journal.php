<?php

declare(strict_types=1);

// Dans deux terminaux à la racine du projet, lancer le serveur puis le test.
// php -S 127.0.0.1:8032 -t public
// php tests/journal.php
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../src/demarrage.php';

function verifierJournal(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException("Échec : $test");
    }
    echo "OK : $test" . PHP_EOL;
}

// Même principe que tests/visites.php : on lit le JSON renvoyé par PHP.
function appelerJournal(string $route, array $acces, int $statut = 200, string $methode = 'GET', ?array $donnees = null): array
{
    $entetes = [];
    if ($acces) {
        $entetes[] = 'X-Id-Visite: ' . $acces['id'];
        $entetes[] = 'X-Jeton-Visite: ' . $acces['jeton'];
    }
    $contenu = '';
    if ($donnees !== null) {
        $entetes[] = 'Content-Type: application/json';
        $entetes[] = 'X-PokeSafari: 1';
        $contenu = json_encode($donnees, JSON_THROW_ON_ERROR);
    }

    $contexte = stream_context_create(['http' => [
        'method' => $methode,
        'header' => $entetes,
        'content' => $contenu,
        'timeout' => 5,
        'ignore_errors' => true
    ]]);
    $texte = file_get_contents('http://127.0.0.1:8032/api/' . $route, false, $contexte);
    $ligne = $http_response_header[0] ?? '';
    if ($texte === false || !str_contains($ligne, " $statut ")) {
        throw new RuntimeException("$route : réponse attendue $statut, reçue $ligne $texte");
    }
    return json_decode($texte, true, 16, JSON_THROW_ON_ERROR);
}

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotVisites($bdd);

// Deux visites séparées pour vérifier que les notes restent privées.
$parties = [];
foreach (['A', 'B'] as $nom) {
    $jeton = bin2hex(random_bytes(32));
    $id = $depot->creer(hash('sha256', $jeton), ModeJeu::Noir);
    // Même si un test échoue, on retire seulement la visite créée ici et ses messages.
    register_shutdown_function(function () use ($bdd, $id, $jeton): void {
        $empreinte = hash('sha256', $jeton);
        $bdd->prepare('DELETE FROM observations WHERE visite_id = ?')->execute([$id]);
        $bdd->prepare('DELETE FROM signalements WHERE visite_id = ?')->execute([$id]);
        $bdd->prepare('DELETE FROM visites WHERE id = ? AND empreinte_visite = ?')
            ->execute([$id, $empreinte]);
    });

    $visite = $depot->trouver($id, hash('sha256', $jeton));
    $visite->tirerShiny(fn(int $min, int $max) => $max);
    $visite->choisir($visite->presente()['choix'][0]['id']);
    $depot->sauvegarder($visite);
    $parties[$nom] = ['id' => $id, 'jeton' => $jeton];
}
[$a, $b] = [$parties['A'], $parties['B']];

// Accès et méthode
appelerJournal('observations.php', [], 405);
appelerJournal('signalements.php', [], 405);
appelerJournal('observations.php', [], 401, 'POST', ['lieu_id' => 1, 'texte' => 'Bonjour']);
appelerJournal('signalements.php', [], 401, 'POST', ['lieu_id' => 1, 'texte' => 'Bonjour']);
echo 'OK : routes protégées (GET refusé, visite obligatoire)' . PHP_EOL;

// Longueur du texte : vide, espaces, 300 et 301 caractères (accents comptés comme 1)
appelerJournal('observations.php', $a, 422, 'POST', ['lieu_id' => 1, 'texte' => '']);
appelerJournal('observations.php', $a, 422, 'POST', ['lieu_id' => 1, 'texte' => "   \n  "]);
appelerJournal('observations.php', $a, 422, 'POST', ['lieu_id' => 1, 'texte' => str_repeat('é', 301)]);
appelerJournal('observations.php', $a, 422, 'POST', ['lieu_id' => 1, 'texte' => ['tableau']]);
appelerJournal('observations.php', $a, 422, 'POST', ['lieu_id' => 0, 'texte' => 'Bonjour']);
$longue = appelerJournal('observations.php', $a, 200, 'POST', ['lieu_id' => 1, 'texte' => str_repeat('é', 300)]);
verifierJournal(mb_strlen($longue['texte']) === 300 && is_int($longue['id']), 'Une note de 300 caractères est acceptée, 0 et 301 refusées');

$note = appelerJournal('observations.php', $a, 200, 'POST', ['lieu_id' => 1, 'texte' => "  Émolga plane près du rocher.  "]);
verifierJournal($note['texte'] === 'Émolga plane près du rocher.'
    && (new DateTime($note['date'])) <= new DateTime('+1 minute'), 'La note est nettoyée et datée par MySQL');

// La grotte reste verrouillée tant qu'il n'y a pas huit découvertes ordinaires.
appelerJournal('observations.php', $a, 403, 'POST', ['lieu_id' => 5, 'texte' => 'Grotte']);
appelerJournal('signalements.php', $a, 403, 'POST', ['lieu_id' => 5, 'texte' => 'Grotte']);
echo 'OK : impossible d’écrire sur la grotte verrouillée' . PHP_EOL;

// Le lieu renvoie les notes de la visite, de la plus récente à la plus ancienne.
$foretA = appelerJournal('lieu.php?id=1', $a);
verifierJournal(count($foretA['notes']) === 2 && $foretA['notes'][0]['id'] === $note['id'],
    'La visite A relit ses deux notes, la plus récente en premier');
$foretB = appelerJournal('lieu.php?id=1', $b);
verifierJournal($foretB['notes'] === [], 'La visite B ne voit pas les notes de A');
$desertA = appelerJournal('lieu.php?id=2', $a);
verifierJournal($desertA['notes'] === [], 'Les notes de la forêt n’apparaissent pas dans le désert');

// Le modèle refuse aussi la lecture par une autre visite.
$visiteB = $depot->trouver($b['id'], hash('sha256', $b['jeton']));
$ligne = $bdd->query('SELECT * FROM observations WHERE id = ' . (int) $note['id'])->fetch();
try {
    Observation::depuisLigne($ligne)->lire($visiteB);
    verifierJournal(false, 'Observation::lire refuse une autre visite');
} catch (ErreurSite $erreur) {
    verifierJournal($erreur->getCode() === 403, 'Observation::lire refuse une autre visite (403)');
}

// Signalement : statut EN_ATTENTE, rangé à part des observations.
$avant = (int) $bdd->query('SELECT COUNT(*) FROM observations')->fetchColumn();
appelerJournal('signalements.php', $b, 422, 'POST', ['lieu_id' => 2, 'texte' => str_repeat('a', 301)]);
$reponse = appelerJournal('signalements.php', $b, 200, 'POST', ['lieu_id' => 2, 'texte' => 'L’image du désert ne charge pas.']);
verifierJournal($reponse === ['statut' => 'EN_ATTENTE'], 'Le signalement répond seulement « EN_ATTENTE »');
$enregistre = $bdd->query('SELECT * FROM signalements WHERE visite_id = ' . (int) $b['id'])->fetch();
verifierJournal($enregistre['statut'] === 'EN_ATTENTE' && $enregistre['administrateur_id'] === null
    && (int) $enregistre['lieu_id'] === 2, 'Le signalement est en base, sans administrateur');
verifierJournal((int) $bdd->query('SELECT COUNT(*) FROM observations')->fetchColumn() === $avant,
    'Un signalement n’ajoute rien au journal privé');

// Modèle Signalement : une décision demande un administrateur et ne se prend qu'une fois.
$signalement = Signalement::depuisLigne($enregistre);
$signalement->valider(1);
verifierJournal($signalement->statut === StatutSignalement::Valide && $signalement->administrateurId === 1,
    'valider() garde l’administrateur exigé par MySQL');
try {
    $signalement->refuser(1);
    verifierJournal(false, 'Un signalement traité ne change plus');
} catch (ErreurSite $erreur) {
    verifierJournal($erreur->getCode() === 409, 'Un signalement traité ne change plus (409)');
}
