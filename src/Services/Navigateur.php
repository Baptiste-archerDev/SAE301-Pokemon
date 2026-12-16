<?php

declare(strict_types=1);

// Retrouve la visite utilisée dans l'onglet qui envoie la demande.
final class Navigateur
{
    private const COOKIE = 'safari_visite';

    // Le cookie contient le numéro de la visite et un secret séparés par un point.
    public static function sauvegarde(): ?array
    {
        $valeur = $_COOKIE[self::COOKIE] ?? null;
        if (!is_string($valeur)) {
            return null;
        }

        $parties = explode('.', $valeur, 2);
        if (count($parties) !== 2) {
            return null;
        }

        [$id, $secret] = $parties;
        if (!preg_match('/^[1-9][0-9]{0,9}$/D', $id) || (int) $id > 4294967295
            || !preg_match('/^[a-f0-9]{64}$/D', $secret)) {
            return null;
        }

        return ['id_visite' => (int) $id, 'secret' => $secret];
    }

    // Sans accord, on efface l'ancien cookie s'il existe.
    public static function retenir(?int $id, ?string $secret): void
    {
        $effacer = $id === null || $secret === null;
        if ($effacer && !isset($_COOKIE[self::COOKIE])) {
            return;
        }

        // Une date passée demande au navigateur de supprimer le cookie.
        $expiration = $effacer ? 1 : time() + 90 * 24 * 60 * 60;
        $valeur = $effacer ? '' : $id . '.' . $secret;
        setcookie(self::COOKIE, $valeur, [
            'expires' => $expiration,
            'path' => '/api/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true, // Le JavaScript de la page ne peut pas lire le secret.
            'samesite' => 'Lax'
        ]);
    }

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
