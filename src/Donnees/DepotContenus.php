<?php
declare(strict_types=1);

// Depot fournit la connexion PDO et la méthode lignes().
final class DepotContenus extends Depot
{
    public function catalogue(): array
    {
        // On garde aussi les éléments inactifs pour les retrouver dans la gestion.
        return [
            'lieux' => $this->lignes('SELECT id, nom, description, position_x, position_y,
                image_jour, image_nuit, categorie, actif FROM lieux ORDER BY actif DESC, nom'),
            'fiches' => $this->lignes('SELECT id, numero_pokedex, nom, type_principal,
                type_secondaire, description, image, categorie, actif
                FROM pokemons ORDER BY actif DESC, numero_pokedex'),
        ];
    }
}