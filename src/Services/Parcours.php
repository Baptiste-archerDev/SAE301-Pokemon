<?php

declare(strict_types=1);

final class Parcours
{
    // Chaque lieu et chaque rencontre sont rangés par identifiant.
    private array $lieux;
    private array $rencontres;

    public function __construct(private DepotVisites $depot, public readonly Visite $visite)
    {
        // On charge les lieux avant les rencontres car chaque rencontre a besoin de son lieu.
        $this->lieux = $depot->lieux();
        $this->rencontres = $depot->parcours($visite, $this->lieux);
    }
}
