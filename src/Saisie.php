<?php

declare(strict_types=1);

// Regroupe les vérifications utilisées par Visite et Anecdote.
class Saisie
{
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
