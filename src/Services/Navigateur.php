<?php

declare(strict_types=1);

// Retrouve la visite utilisée dans l'onglet qui envoie la demande.
final class Navigateur
{
    public static function visiteActive(DepotVisites $depot, bool $verrou = false): Visite
    {
        // Le navigateur renvoie ces deux valeurs après la création de la visite.
        $id = $_SERVER['HTTP_X_ID_VISITE'] ?? '';
        $jeton = $_SERVER['HTTP_X_JETON_VISITE'] ?? '';

        // Un numéro de visite seul ne suffit pas pour accéder à la partie.
        if (!preg_match('/^[1-9][0-9]{0,9}$/D', $id) || (int) $id > 4294967295
            || !preg_match('/^[a-f0-9]{64}$/D', $jeton)) {
            throw new ErreurSite('Choisis une version pour commencer la visite.', 401);
        }

        // MySQL contient uniquement l'empreinte du jeton.
        $empreinte = hash('sha256', $jeton);
        $visite = $depot->trouver((int) $id, $empreinte, $verrou);
        if ($visite === null) {
            throw new ErreurSite('Cette visite est introuvable. Reviens à l’accueil.', 401);
        }

        return $visite;
    }
}
