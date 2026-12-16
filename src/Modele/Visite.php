<?php

declare(strict_types=1);

// Une visite représente une partie dans une seule version du jeu.
class Visite
{
    // La clé de chaque découverte est l'identifiant du Pokémon.
    public array $decouvertes = [];

    // Les autres classes peuvent lire le moment et le compagnon.
    // Avec private(set), seule Visite peut les modifier (PHP 8.4).
    public function __construct(
        public readonly int $id,
        private readonly string $empreinteVisite,
        public readonly ModeJeu $mode,
        public private(set) string $moment,
        public readonly DateTime $commenceeLe,
        public private(set) bool $tirageShinyEffectue,
        public private(set) ?Compagnon $compagnon,
        public private(set) ?Compagnon $compagnonShiny,
        private readonly array $compagnons
    ) {}

    // Refuse les valeurs autres que Jour et Nuit.
    public function changerMoment(string $moment): void
    {
        $this->moment = Saisie::choix($moment, ['Jour', 'Nuit']);
    }

    // On compte uniquement les espèces ordinaires, même après la fin du jeu.
    public function compterOrdinaires(): int
    {
        $total = 0;
        foreach ($this->decouvertes as $decouverte) {
            if ($decouverte->estOrdinaire()) {
                $total++;
            }
        }

        return $total;
    }

    public function peutAcceder(Lieu $lieu): bool
    {
        // Il faut avoir choisi son compagnon et le lieu doit être ouvert.
        if ($this->compagnon === null || !$lieu->actif) {
            return false;
        }

        // Seule la grotte demande huit découvertes ordinaires.
        if ($lieu->estGrotte()) {
            return $this->compterOrdinaires() === 8;
        }

        return true;
    }

    // Les tests peuvent fournir une fonction qui choisit des nombres connus.
    public function tirerShiny(?callable $hasard = null): ?Compagnon
    {
        // Même un tirage perdant doit être conservé pour cette visite.
        if ($this->tirageShinyEffectue) {
            return $this->compagnonShiny;
        }

        $hasard ??= random_int(...);
        $candidats = array_values($this->compagnons);
        if (!$candidats) {
            throw new ErreurSite('Aucun compagnon disponible.');
        }

        // Sur 500 nombres possibles, seul le 1 donne un compagnon shiny.
        if ($hasard(1, 500) === 1) {
            $position = $hasard(0, count($candidats) - 1);
            $this->compagnonShiny = $candidats[$position];
        }

        $this->tirageShinyEffectue = true;
        return $this->compagnonShiny;
    }

    // Le tableau des compagnons utilise leurs identifiants comme clés.
    public function choisir(int $id): void
    {
        if (!$this->tirageShinyEffectue || !isset($this->compagnons[$id])) {
            throw new ErreurSite('Choisis un des trois compagnons.');
        }

        // Un deuxième clic sur le même compagnon reste autorisé.
        if ($this->compagnon !== null && $this->compagnon->id !== $id) {
            throw new ErreurSite('Cette visite a déjà un compagnon.', 409);
        }

        $this->compagnon = $this->compagnons[$id];
    }

    // Le compagnon choisi doit être celui qui a gagné le tirage.
    public function estShiny(): bool
    {
        return $this->compagnon !== null && $this->compagnon->id === $this->compagnonShiny?->id;
    }

    // Prépare les données de l'écran sans transmettre l'empreinte privée.
    public function presente(): array
    {
        $resultat = [
            'mode' => $this->mode->value,
            'moment' => $this->moment,
            'compagnon' => $this->compagnon?->presentation($this->estShiny()),
            'total' => count($this->decouvertes),
            'ordinaires' => $this->compterOrdinaires()
        ];

        // La liste des choix est utile uniquement avant la confirmation.
        if ($this->compagnon === null) {
            foreach ($this->compagnons as $candidat) {
                $shiny = $candidat->id === $this->compagnonShiny?->id;
                $resultat['choix'][] = $candidat->presentation($shiny);
            }
        }

        return $resultat;
    }
}
