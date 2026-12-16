<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/demarrage.php';

// On utilise le jeu de données de test. Aucune ligne de la base n'est modifiée.
class DepotTestLieux extends Depot
{
    public function chercher(int $id): ?Lieu
    {
        // MySQL remplace le paramètre :id par la valeur reçue.
        $ligne = $this->ligne('SELECT * FROM lieux WHERE id = :id', ['id' => $id]);
        if ($ligne === null) {
            return null;
        }

        return Lieu::depuisLigne($ligne);
    }

    public function liste(): array
    {
        return $this->lignes('SELECT id, nom FROM lieux ORDER BY id');
    }
}

// Pour tester une panne, lancer ce fichier avec --panne et une configuration de test inaccessible.
$panne = in_array('--panne', $argv, true);
try {
    $pdo = ConnexionBDD::instance()->connexion();
} catch (ErreurSite $erreur) {
    if ($panne && $erreur->getCode() === 503 && $erreur->getMessage() === 'Connexion à la base de données impossible.') {
        echo "OK : panne signalée sans afficher les identifiants." . PHP_EOL;
        exit(0);
    }

    echo $erreur->getMessage() . PHP_EOL;
    exit(1);
}

if ($panne) {
    throw new RuntimeException('La connexion a réussi alors que le test attendait une panne.');
}

// Les deux appels doivent renvoyer exactement le même objet PDO.
if ($pdo !== ConnexionBDD::instance()->connexion()) {
    throw new RuntimeException('Deux connexions différentes ont été ouvertes.');
}
echo "OK : une seule connexion PDO." . PHP_EOL;

$depot = new DepotTestLieux($pdo);
$foret = $depot->chercher(1);
if ($foret === null || $foret->nom !== 'Forêt d’Empoigne' || $foret->positionX !== 75.83) {
    throw new RuntimeException('Vérifie le lieu 1 dans les données de test.');
}
echo "OK : " . $foret->nom . PHP_EOL;

if ($depot->chercher(4294967295) !== null) {
    throw new RuntimeException('Le lieu de test censé être absent existe.');
}
echo "OK : un lieu absent renvoie null." . PHP_EOL;

// On vérifie que la transaction renvoie le résultat de la lecture.
$lieux = $depot->transaction(fn() => $depot->liste());
if (count($lieux) !== 5 || $pdo->inTransaction()) {
    throw new RuntimeException('La lecture des cinq lieux a échoué.');
}
echo "OK : cinq lieux récupérés." . PHP_EOL;

// On provoque une erreur pour vérifier que la transaction se termine aussi en cas d'échec.
try {
    $depot->transaction(function () {
        throw new ErreurSite('Annulation du test.');
    });
    throw new RuntimeException("L'erreur a été ignorée.");
} catch (ErreurSite $erreur) {
    if ($pdo->inTransaction() || $erreur->getMessage() !== 'Annulation du test.') {
        throw $erreur;
    }
}
echo "OK : transaction annulée en cas d'erreur." . PHP_EOL;
