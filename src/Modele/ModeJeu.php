<?php

// Active la vérification stricte des types
declare(strict_types=1);

// Définit les deux versions disponibles du jeu
enum ModeJeu: string
{
    // Les deux choix possibles
    case Noir = 'Noir';
    case Blanc = 'Blanc';

    // Retourne le Pokémon légendaire selon la version choisie
    public function legendaire(): string
    {
        // Si la version est Noir, on retourne Zekrom
        if ($this === self::Noir) {
            return 'Zekrom';
        }

        // Sinon, la version est Blanc et on retourne Reshiram
        return 'Reshiram';
    }
}