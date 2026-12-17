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

    // Prépare les informations utilisées pour placer les repères sur la carte.
    public function carte(): array
    {
        $visite = $this->visite;
        $compagnon = $visite->compagnon;
        if ($compagnon === null) {
            throw new ErreurSite('Choisis un compagnon avant de consulter la carte.', 403);
        }

        // On compte les Pokémon déjà découverts dans chaque lieu de cette visite.
        $trouves = [];
        foreach ($visite->decouvertes as $decouverte) {
            $idLieu = $decouverte->rencontre->lieu->id;
            $trouves[$idLieu] = ($trouves[$idLieu] ?? 0) + 1;
        }

        $points = [];
        foreach ($this->lieux as $lieu) {
            // Les lieux désactivés ne doivent plus apparaître sur la carte.
            if (!$lieu->actif) {
                continue;
            }

            // La grotte reste visible avec un cadenas jusqu'à la huitième découverte ordinaire.
            $points[] = [
                'id' => $lieu->id,
                'nom' => $lieu->nom,
                'x' => $lieu->positionX,
                'y' => $lieu->positionY,
                'grotte' => $lieu->estGrotte(),
                'verrouille' => !$visite->peutAcceder($lieu),
                'trouves' => $trouves[$lieu->id] ?? 0
            ];
        }

        // Le compagnon shiny a des répliques en plus sur la carte.
        $secret = null;
        $reprise = 'reprise';
        if ($visite->estShiny()) {
            $secret = [
                'tour' => 'tour',
                'texte' => $compagnon->dire('tour'),
                'encore' => $compagnon->dire('encore'),
                'finale' => $compagnon->dire('finale')
            ];
            if (count($visite->decouvertes) === 9) {
                $reprise = 'finaleReprise';
            }
        }

        return [
            'visite' => $visite->presente(),
            'lieux' => $points,
            'conseil' => $compagnon->conseil($visite),
            'reprise' => $compagnon->dire($reprise),
            'secret' => $secret
        ];
    }
}
