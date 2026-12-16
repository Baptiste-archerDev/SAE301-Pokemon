<?php

// Active la vérification stricte des types
declare(strict_types=1);

// Classe représentant un lieu de PokéSafari
class Lieu
{
    // Identifiant unique du lieu
    public int $id;

    // Nom du lieu
    public string $nom;

    // Description du lieu
    public string $description;

    // Position horizontale sur la carte
    public float $positionX;

    // Position verticale sur la carte
    public float $positionY;

    // Chemin de l'image de jour
    public string $imageJour;

    // Chemin de l'image de nuit (peut être vide)
    public ?string $imageNuit;

    // Catégorie du lieu (Ordinaire ou Grotte)
    public string $categorie;

    // Indique si le lieu est disponible
    public bool $actif;

    // Constructeur permettant de créer un lieu
public function __construct(
    int $id,
    string $nom,
    string $description,
    float $positionX,
    float $positionY,
    string $imageJour,
    ?string $imageNuit,
    string $categorie,
    bool $actif
) {
    // Attribue les valeurs reçues aux attributs du lieu
    $this->id = $id;
    $this->nom = $nom;
    $this->description = $description;
    $this->positionX = $positionX;
    $this->positionY = $positionY;
    $this->imageJour = $imageJour;
    $this->imageNuit = $imageNuit;
    $this->categorie = $categorie;
    $this->actif = $actif;
}

// Vérifie si le lieu est la grotte légendaire
public function estGrotte(): bool
{
    // Retourne true si la catégorie est Grotte, sinon false
    return $this->categorie === 'Grotte';
}

// Retourne l'image du lieu selon le moment de la visite
public function image(string $moment): string
{
    // Si c'est la nuit et qu'une image de nuit existe on l'utilise sinon on utilise l'image de jour
    if ($moment === 'Nuit' && $this->imageNuit) {
        return $this->imageNuit;
    }

    // Sinon, on retourne l'image de jour ( chemin de l'image de jour )
    return $this->imageJour;
}


// Transforme une ligne de la base de données en objet Lieu
public static function depuisLigne(array $ligne): self
{
    // Crée un nouveau lieu avec les données reçues
    return new self(
        (int) $ligne['id'],
        $ligne['nom'],
        $ligne['description'],
        (float) $ligne['position_x'],
        (float) $ligne['position_y'],
        $ligne['image_jour'],
        $ligne['image_nuit'],
        $ligne['categorie'],
        (bool) $ligne['actif']
    );
}

}
