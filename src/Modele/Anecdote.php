<?php

declare(strict_types=1);

// Chaque compagnon raconte une anecdote différente selon le lieu.
class Anecdote
{
    public function __construct(
        public int $id,
        private string $texte,
        public int $lieuId,
        public int $compagnonId
    ) {}

    // Le texte est privé pour que toute modification passe par modifier().
    public function lire(): string
    {
        return $this->texte;
    }

    public function modifier(string $texte): void
    {
        $nouveauTexte = Saisie::texte($texte, 65535, 'anecdote');

        // MySQL limite un champ TEXT à 65 535 octets. Un accent peut en prendre plusieurs.
        if (strlen($nouveauTexte) > 65535) {
            throw new ErreurSite('Cette anecdote dépasse la capacité de stockage.');
        }

        // On conserve l'ancien texte si une vérification échoue.
        $this->texte = $nouveauTexte;
    }

    // Les deux identifiants doivent correspondre en même temps.
    public function concerne(Lieu $lieu, Compagnon $compagnon): bool
    {
        return $this->lieuId === $lieu->id && $this->compagnonId === $compagnon->id;
    }
}
