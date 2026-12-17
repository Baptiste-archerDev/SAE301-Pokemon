<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/src/demarrage.php';

$depot = new DepotContenus(ConnexionBDD::instance()->connexion());
$avant = $depot->catalogue();
$lieu = $avant['lieux'][0];
// On annule volontairement la transaction après une modification.
try {
    $depot->transaction(function () use ($depot, $lieu) {
        $depot->verrouiller();
        $id = $depot->ajouterLieu([
            'Essai ' . bin2hex(random_bytes(6)), 'Brouillon', '20', '30',
            $lieu['image_jour'], $lieu['image_nuit'], $lieu['categorie']
        ]);
        $depot->remplacerLieu($lieu['id'], $id);
        throw new RuntimeException('Annulation du test');
    });
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'Annulation du test') throw $e;
}
if ($avant !== $depot->catalogue()) {
    throw new RuntimeException('Le catalogue a changé.');
}
try {
    Illustrations::verifier('/hors-du-site.webp', 'lieux');
    throw new RuntimeException('Chemin incorrect accepté.');
} catch (ErreurSite $e) {
    if ($e->getCode() !== 422) throw $e;
}
echo "OK : remplacement annulé et image inconnue refusée." . PHP_EOL;
