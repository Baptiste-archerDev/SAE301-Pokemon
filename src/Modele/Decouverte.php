<?php

declare(strict_types=1);

// Une découverte garde la trace d'une rencontre ajoutée au Pokédex.
class Decouverte
{
    public function __construct(
        public int $id,
        public DateTime $dateDecouverte,
        public Rencontre $rencontre
    ) {}

    // On retrouve le Pokémon en passant par la rencontre enregistrée.
    public function pokemon(): Pokemon
    {
        return $this->rencontre->pokemon;
    }

    // Le légendaire ne compte pas parmi les huit espèces qui ouvrent la grotte.
    public function estOrdinaire(): bool
    {
        return !$this->rencontre->estLegendaire();
    }

    // Deux objets peuvent représenter la même rencontre en base.
    public function correspondA(Rencontre $rencontre): bool
    {
        return $this->rencontre->id === $rencontre->id;
    }
}
