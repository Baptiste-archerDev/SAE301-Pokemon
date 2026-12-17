<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/src/demarrage.php';

$bdd = ConnexionBDD::instance()->connexion();
$depot = new DepotAdministration($bdd);
// Les lignes de test sont annulées même si une vérification échoue.
$bdd->beginTransaction();
try {
    $avant = $depot->statistiques();
    $mail = bin2hex(random_bytes(12)) . '@example.invalid';
    $depot->creerCompte($mail, bin2hex(random_bytes(24)));
    $admin = $depot->compte($mail);
    $bdd->prepare("INSERT INTO visites (empreinte_visite, mode) VALUES (?, 'Noir')")
        ->execute([bin2hex(random_bytes(32))]);
    $visite = (int) $bdd->lastInsertId();
    foreach (['VALIDE', 'REFUSE'] as $decision) {
        $bdd->prepare("INSERT INTO signalements (visite_id, lieu_id, texte) VALUES (?, 1, 'Test')")
            ->execute([$visite]);
        $id = (int) $bdd->lastInsertId();
        $depot->traiter($id, $decision, $admin);
        if (!in_array($id, array_column($depot->signalements($decision), 'id'), true)) {
            throw new RuntimeException('Signalement absent.');
        }
        try {
            $depot->traiter($id, $decision, $admin);
            throw new RuntimeException('Deuxième décision acceptée.');
        } catch (ErreurSite $e) {
            if ($e->getCode() !== 409) throw $e;
        }
    }
    $apres = $depot->statistiques();
    if ($apres['modes']['Noir'] !== $avant['modes']['Noir'] + 1
        || $apres['modes']['Blanc'] !== $avant['modes']['Blanc']) {
        throw new RuntimeException('Compteurs incorrects.');
    }
    foreach ($apres['visites'] as $ligne) {
        if (array_diff(array_keys($ligne), ['mode', 'date', 'total', 'lieux'])) {
            throw new RuntimeException('Donnée inattendue dans les statistiques.');
        }
    }
    echo "OK : décisions, compteurs et confidentialité." . PHP_EOL;
} finally {
    $bdd->rollBack();
}
