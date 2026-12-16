<?php

// Active la vérification stricte des types
declare(strict_types=1);

// Classe représentant un Pokémon
class Pokemon
{
    // Identifiant unique dans la base de données
    public int $id;

    // Numéro officiel du Pokémon dans le Pokédex
    public int $numeroPokedex;

    // Nom du Pokémon
    public string $nom;

    // Type principal du Pokémon
    public string $typePrincipal;

    // Type secondaire facultatif
    public ?string $typeSecondaire;

    // Description du Pokémon
    public string $description;

    // Chemin de l'image du Pokémon
    public string $image;

    // Catégorie du Pokémon
    public string $categorie;

    // Indique si le Pokémon est disponible
    public bool $actif;

    // Constructeur permettant de créer un Pokémon
    public function __construct(
        int $id,
        int $numeroPokedex,
        string $nom,
        string $typePrincipal,
        ?string $typeSecondaire,
        string $description,
        string $image,
        string $categorie,
        bool $actif
    ) {
        // Attribue les valeurs reçues aux attributs du Pokémon
        $this->id = $id;
        $this->numeroPokedex = $numeroPokedex;
        $this->nom = $nom;
        $this->typePrincipal = $typePrincipal;
        $this->typeSecondaire = $typeSecondaire;
        $this->description = $description;
        $this->image = $image;
        $this->categorie = $categorie;
        $this->actif = $actif;
    }

    // Transforme une ligne de la base de données en objet Pokemon
    public static function depuisLigne(array $ligne): self
    {
        return new self(
            (int) $ligne['id'],
            (int) $ligne['numero_pokedex'],
            $ligne['nom'],
            $ligne['type_principal'],
            $ligne['type_secondaire'],
            $ligne['description'],
            $ligne['image'],
            $ligne['categorie'],
            (bool) $ligne['actif']
        );
    }

    // Vérifie si le Pokémon possède le type recherché
    public function aPourType(string $type): bool
    {
        // On compare en minuscules pour accepter aussi bien "Feu" que "feu"
        $type = mb_strtolower($type);
        if (mb_strtolower($this->typePrincipal) === $type) {
            return true;
        }

        // Si le premier type ne correspond pas, on regarde le second s'il existe
        if ($this->typeSecondaire !== null) {
            return mb_strtolower($this->typeSecondaire) === $type;
        }

        return false;
    }

    // Prépare les informations à afficher dans le Pokédex
    public function fiche(): array
    {
        // On ajoute le second type uniquement si le Pokémon en possède un
        $types = [$this->typePrincipal];
        if ($this->typeSecondaire !== null && $this->typeSecondaire !== '') {
            $types[] = $this->typeSecondaire;
        }

        return [
            'id' => $this->id,
            'numero' => $this->numeroPokedex,
            'nom' => $this->nom,
            'types' => $types,
            'description' => $this->description,
            'image' => $this->image
        ];
    }
}
