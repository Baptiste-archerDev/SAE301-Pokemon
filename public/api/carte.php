<?php
 declare(strict_types=1); require_once __DIR__ . '/../../src/demarrage.php'; ApiVisite::traiter('GET', function (Parcours $parcours): array { return $parcours->carte(); }); 