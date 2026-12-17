<?php

declare(strict_types=1);

// Une observation est une note privée : seule la visite qui l'a écrite peut la relire.
final class Observation
{
    public function __construct(
        public readonly ?int $id,
        private string $texte,
        public readonly DateTime $creeeLe,
        public readonly int $lieuId,
        private ?int $visiteId = null
    ) {}

    // Une ligne de la table observations devient un objet.
    public static function depuisLigne(array $ligne): self
    {
        // La connexion MySQL enregistre les dates en UTC.
        return new self(
            (int) $ligne['id'],
            $ligne['texte'],
            new DateTime($ligne['creee_le'], new DateTimeZone('UTC')),
            (int) $ligne['lieu_id'],
            (int) $ligne['visite_id']
        );
    }

    // Même limite que la colonne VARCHAR(300) et la contrainte CHECK de MySQL.
    public function texteValide(): bool
    {
        $taille = mb_strlen($this->texte);
        return $taille >= 1 && $taille <= 300;
    }

    // La note est rattachée une seule fois à la visite qui l'écrit.
    public function enregistrer(Visite $visite): void
    {
        $this->texte = Saisie::texte($this->texte, 300, 'note');
        if (!$this->texteValide() || $this->visiteId !== null) {
            throw new ErreurSite('Cette note ne peut pas être enregistrée.');
        }
        $this->visiteId = $visite->id;
    }

    public function estVisiblePar(Visite $visite): bool
    {
        return $this->visiteId !== null && $this->visiteId === $visite->id;
    }

    // Le texte reste privé : on ne le lit qu'en présentant la bonne visite.
    public function lire(Visite $visite): array
    {
        if (!$this->estVisiblePar($visite)) {
            throw new ErreurSite('Note privée.', 403);
        }
        return [
            'id' => $this->id,
            'texte' => $this->texte,
            'date' => $this->creeeLe->format(DATE_ATOM)
        ];
    }
}
