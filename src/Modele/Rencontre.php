<?php

declare(strict_types=1);

// Une rencontre indique où et quand un Pokémon peut apparaître.
class Rencontre
{
    // Dans le constructeur, chaque paramètre marqué public devient un attribut de la rencontre.
    public function __construct(
        public int $id,
        public ModeJeu $mode,
        public string $moment,
        public int $conditionAcces, // Nombre de découvertes ordinaires nécessaires
        public bool $actif,
        public Lieu $lieu,
        public Pokemon $pokemon
    ) {}

    // La catégorie appartient à la fiche du Pokémon.
    public function estLegendaire(): bool
    {
        return $this->pokemon->categorie === 'Légendaire';
    }

    // Vérifie la rencontre en fonction de la partie en cours.
    public function estDisponible(Visite $visite): bool
    {
        // On écarte les rencontres désactivées et celles de l'autre version.
        if (!$this->actif || !$this->pokemon->actif || $this->mode !== $visite->mode) {
            return false;
        }

        // La visite doit donner accès au lieu et respecter le nombre demandé.
        if (!$visite->peutAcceder($this->lieu) || $visite->compterOrdinaires() < $this->conditionAcces) {
            return false;
        }

        // Seul le légendaire de cette version apparaît dans la grotte, à toute heure.
        if ($this->estLegendaire()) {
            return $this->lieu->estGrotte()
                && $this->moment === 'Indifférent'
                && $this->pokemon->nom === $this->mode->legendaire();
        }

        // Ailleurs, le Pokémon dépend du moment choisi par le visiteur.
        return !$this->lieu->estGrotte() && $this->moment === $visite->moment;
    }
}
