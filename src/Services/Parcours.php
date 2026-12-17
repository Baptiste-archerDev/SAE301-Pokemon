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

        $reprise = $visite->estShiny() && count($visite->decouvertes) === 9 ? 'finaleReprise' : 'reprise';

        return [
            'visite' => $visite->presente(),
            'lieux' => $points,
            'conseil' => $compagnon->conseil($visite),
            'reprise' => $compagnon->dire($reprise),
            'secret' => $this->secret()
        ];
    }

    // On vérifie l'accès même si le joueur écrit directement le numéro du lieu dans l'URL.
    public function lieu(int $id): Lieu
    {
        if ($this->visite->compagnon === null) {
            throw new ErreurSite('Choisis un compagnon avant de visiter un lieu.', 403);
        }

        $lieu = $this->lieux[$id] ?? null;
        if ($lieu === null || !$lieu->actif) {
            throw new ErreurSite('Ce lieu est indisponible.', 404);
        }
        if (!$this->visite->peutAcceder($lieu)) {
            throw new ErreurSite('La grotte s’ouvre après huit découvertes ordinaires.', 403);
        }
        return $lieu;
    }

    // Le décor et le Pokémon dépendent du moment enregistré dans la visite.
    public function scene(int $id): array
    {
        $lieu = $this->lieu($id);
        $visite = $this->visite;
        $compagnon = $visite->compagnon;

        foreach ($this->rencontres as $rencontre) {
            if ($rencontre->lieu !== $lieu || !$rencontre->estDisponible($visite)) {
                continue;
            }

            $pokemon = $rencontre->pokemon;
            $anecdote = $this->depot->anecdote($lieu, $compagnon);
            return [
                'visite' => $visite->presente(),
                'lieu' => [
                    'id' => $lieu->id,
                    'nom' => $lieu->nom,
                    'description' => $lieu->description,
                    'image' => $lieu->image($visite->moment),
                    'nuitIllustree' => (bool) $lieu->imageNuit,
                    'grotte' => $lieu->estGrotte()
                ],
                'rencontre' => [
                    'id' => $rencontre->id,
                    'pokemon' => $pokemon->fiche(),
                    'decouvert' => isset($visite->decouvertes[$pokemon->id])
                ],
                'anecdote' => $anecdote?->lire(),
                'conseil' => $this->conseilDuLieu($rencontre),
                'secret' => $this->secret($lieu),
                // Le journal ne contient que les notes de cette visite pour ce lieu.
                'notes' => $this->depot->notes($visite, $lieu)
            ];
        }

        throw new ErreurSite('Aucune rencontre disponible dans ce lieu.', 404);
    }

    public function ajouter(int $idLieu, int $idRencontre): array
    {
        $lieu = $this->lieu($idLieu);
        $visite = $this->visite;
        $rencontre = $this->rencontres[$idRencontre] ?? null;

        // Le joueur a pu passer à la nuit depuis l'ouverture du lieu.
        if ($rencontre === null || $rencontre->lieu !== $lieu || !$rencontre->estDisponible($visite)) {
            throw new ErreurSite('Cette rencontre a changé. Rouvre le lieu.', 409);
        }

        // Un Pokémon ne compte qu'une fois dans le Pokédex de cette visite.
        $idPokemon = $rencontre->pokemon->id;
        $deja = isset($visite->decouvertes[$idPokemon]);
        if (!$deja) {
            // On réserve la neuvième place au légendaire de la grotte.
            if (count($visite->decouvertes) >= 9 || (!$rencontre->estLegendaire() && $visite->compterOrdinaires() >= 8)) {
                throw new ErreurSite('Toutes les fiches de cette catégorie sont déjà enregistrées.', 409);
            }
            $visite->decouvertes[$idPokemon] = $this->depot->decouvrir($visite, $rencontre);
        }

        return [
            'deja' => $deja,
            'visite' => $visite->presente(),
            'conseil' => $this->conseilDuLieu($rencontre)
        ];
    }

    // Contenu du Pokédex : compteur, types proposés dans le menu et fiches filtrées.
    public function pokedex(string $recherche, string $type): array
    {
        if ($this->visite->compagnon === null) {
            throw new ErreurSite('Choisis un compagnon avant d’ouvrir le Pokédex.', 403);
        }

        // Le menu propose les types des Pokémon de cette version et ceux déjà découverts.
        $types = [];
        foreach ($this->rencontres as $rencontre) {
            $types[] = $rencontre->pokemon->typePrincipal;
            $types[] = $rencontre->pokemon->typeSecondaire;
        }
        foreach ($this->visite->decouvertes as $decouverte) {
            $types[] = $decouverte->pokemon()->typePrincipal;
            $types[] = $decouverte->pokemon()->typeSecondaire;
        }
        // array_filter retire les types secondaires vides (null).
        $types = array_values(array_unique(array_filter($types)));
        sort($types);

        return [
            'total' => count($this->visite->decouvertes),
            'types' => $types,
            'fiches' => $this->depot->rechercher($this->visite, $recherche, $type)
        ];
    }

    private function conseilDuLieu(Rencontre $rencontre): string
    {
        $visite = $this->visite;
        $compagnon = $visite->compagnon;
        if ($rencontre->lieu->estGrotte()) {
            return $compagnon->dire(count($visite->decouvertes) === 9 ? 'fin' : $rencontre->pokemon->nom);
        }
        if ($visite->compterOrdinaires() === 8) {
            return $compagnon->conseil($visite);
        }

        // Si le Pokémon présent est déjà connu, on cherche ce qui reste à découvrir.
        if (!isset($visite->decouvertes[$rencontre->pokemon->id])) {
            return $compagnon->dire('repere');
        }

        $destination = null;
        foreach ($this->rencontres as $autre) {
            if ($autre->estLegendaire() || isset($visite->decouvertes[$autre->pokemon->id])) {
                continue;
            }
            // On conseille d'abord de revenir au même endroit à l'autre moment.
            if ($autre->lieu === $rencontre->lieu) {
                return $compagnon->dire($autre->moment === 'Jour' ? 'jour' : 'nuit');
            }
            $destination ??= $autre->lieu->nom;
        }

        // Un lieu ajouté plus tard peut ne pas avoir de réplique personnalisée.
        return match ($destination) {
            'Forêt d’Empoigne', 'Désert Délassant', 'Mont Foré', 'Volucité' => $compagnon->dire($destination),
            null => $compagnon->dire('complet'),
            default => $compagnon->dire('suite')
        };
    }

    // Sur la carte et dans les lieux, seul un compagnon shiny propose ces dialogues.
    private function secret(?Lieu $lieu = null): ?array
    {
        if (!$this->visite->estShiny()) {
            return null;
        }
        $compagnon = $this->visite->compagnon;
        $tour = match ($lieu?->nom) {
            'Forêt d’Empoigne' => 'foret',
            'Désert Délassant' => 'desert',
            'Mont Foré' => 'mont',
            'Volucité' => 'ville',
            'Grotte légendaire' => 'grotte',
            default => 'tour'
        };

        return [
            'tour' => $tour,
            'texte' => $compagnon->dire($tour === 'grotte' ? 'grotteShiny' : $tour),
            'encore' => $compagnon->dire('encore'),
            'finale' => $compagnon->dire('finale')
        ];
    }
}
