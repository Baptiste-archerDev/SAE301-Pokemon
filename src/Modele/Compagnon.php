<?php

declare(strict_types=1);

// Le compagnon donne des indices selon le lieu et la progression du visiteur.
class Compagnon
{
    // Les anecdotes sont ajoutées quand on charge les lieux.
    public array $anecdotes = [];

    // Les colonnes correspondent à l'ordre des répliques dans dialogues.php.
    private const PROFILS = [
        'Vipélierre' => ['type' => 'Plante', 'colonne' => 0],
        'Gruikui' => ['type' => 'Feu', 'colonne' => 1],
        'Moustillon' => ['type' => 'Eau', 'colonne' => 2]
    ];

    public function __construct(
        public int $id,
        public string $nom,
        public string $image,
        public ?string $imageShiny
    ) {}

    // Prépare les informations que l'interface doit afficher.
    public function presentation(bool $shiny): array
    {
        $image = $this->image;
        if ($shiny && $this->imageShiny !== null) {
            $image = $this->imageShiny;
        }

        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'type' => self::PROFILS[$this->nom]['type'],
            'shiny' => $shiny,
            'image' => $image
        ];
    }

    // Cherche la première anecdote qui correspond au lieu et à ce compagnon.
    public function anecdote(Lieu $lieu): ?Anecdote
    {
        foreach ($this->anecdotes as $anecdote) {
            if ($anecdote->concerne($lieu, $this)) {
                return $anecdote;
            }
        }

        return null;
    }

    // Charge les dialogues une seule fois pendant la requête.
    public function dire(string $situation): string
    {
        static $dialogues = null;
        if ($dialogues === null) {
            $dialogues = require __DIR__ . '/../dialogues.php';
        }

        $colonne = self::PROFILS[$this->nom]['colonne'];
        return $dialogues[$situation][$colonne];
    }

    // Le conseil change à certaines étapes de la visite.
    public function conseil(Visite $visite): string
    {
        $total = count($visite->decouvertes);
        if ($total === 0) {
            return $this->dire($visite->estShiny() ? 'shiny' : 'accueil');
        }

        // Les étapes intermédiaires utilisent le même conseil « suite ».
        $etapes = [1 => 'premiere', 4 => 'moitie', 7 => 'sept', 8 => 'grotte', 9 => 'retour'];
        return $this->dire($etapes[$total] ?? 'suite');
    }
}
