<?php

declare(strict_types=1);

// Un signalement est envoyé à l'équipe, contrairement aux observations qui restent privées.
final class Signalement
{
    // Avec private(set), seul le signalement peut changer son statut (PHP 8.4).
    public function __construct(
        public readonly int $id,
        public readonly string $texte,
        public readonly DateTime $creeeLe,
        public readonly int $visiteId,
        public readonly int $lieuId,
        public private(set) StatutSignalement $statut = StatutSignalement::EnAttente,
        public private(set) ?int $administrateurId = null
    ) {}

    public static function depuisLigne(array $ligne): self
    {
        return new self(
            (int) $ligne['id'],
            $ligne['texte'],
            new DateTime($ligne['creee_le'], new DateTimeZone('UTC')),
            (int) $ligne['visite_id'],
            (int) $ligne['lieu_id'],
            StatutSignalement::from($ligne['statut']),
            $ligne['administrateur_id'] === null ? null : (int) $ligne['administrateur_id']
        );
    }

    public function estEnAttente(): bool
    {
        return $this->statut === StatutSignalement::EnAttente;
    }

    // MySQL exige un administrateur dès que le statut n'est plus EN_ATTENTE.
    public function valider(int $idAdministrateur): void
    {
        $this->decider(StatutSignalement::Valide, $idAdministrateur);
    }

    public function refuser(int $idAdministrateur): void
    {
        $this->decider(StatutSignalement::Refuse, $idAdministrateur);
    }

    private function decider(StatutSignalement $decision, int $idAdministrateur): void
    {
        if (!$this->estEnAttente()) {
            throw new ErreurSite('Ce signalement a déjà été traité.', 409);
        }
        $this->statut = $decision;
        $this->administrateurId = $idAdministrateur;
    }
}
