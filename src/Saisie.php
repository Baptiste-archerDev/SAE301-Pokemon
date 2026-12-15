<?php

declare(strict_types=1);

// Vérifie les valeurs reçues avant de les utiliser dans le site.
class Saisie
{
    // Un identifiant reçu dans l'URL est souvent du texte, par exemple "12".
    public static function entier(mixed $valeur, int $maximum = 4294967295): int
    {
        // On refuse les décimaux, les booléens et les tableaux avant la conversion.
        if (!is_int($valeur) && !is_string($valeur)) {
            throw new ErreurSite('Le nombre indiqué est invalide.');
        }

        // Les identifiants MySQL commencent à 1 et ne contiennent que des chiffres.
        if (!preg_match('/^[1-9][0-9]*$/D', (string) $valeur) || $valeur > $maximum) {
            throw new ErreurSite('Le nombre indiqué est invalide.');
        }

        return (int) $valeur;
    }

    // Transforme le choix du visiteur en version du jeu.
    public static function mode(mixed $valeur): ModeJeu
    {
        $version = self::choix($valeur, ['Noir', 'Blanc']);
        return ModeJeu::from($version);
    }

    // Accepte uniquement une valeur présente dans la liste autorisée.
    public static function choix(mixed $valeur, array $possibilites): string
    {
        if (!is_string($valeur) || !in_array($valeur, $possibilites, true)) {
            throw new ErreurSite('Choix inconnu. Vérifie ta sélection.');
        }

        return $valeur;
    }

    // Retire les espaces autour du texte et vérifie sa longueur.
    public static function texte(mixed $valeur, int $limite, string $nom = 'texte'): string
    {
        if (!is_string($valeur) || !mb_check_encoding($valeur, 'UTF-8')) {
            throw new ErreurSite("Le champ « $nom » est invalide.");
        }

        $texte = preg_replace('/^\s+|\s+$/u', '', $valeur);
        if ($texte === null || $texte === '' || mb_strlen($texte) > $limite) {
            throw new ErreurSite("Le champ « $nom » doit contenir de 1 à $limite caractères.");
        }

        return $texte;
    }
}
