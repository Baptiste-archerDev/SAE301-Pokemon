<?php
declare(strict_types=1);

final class SessionAdmin
{
    public static function ouvrir(): void
    {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('display_errors', '0');
        session_name('safari_admin');
        session_set_cookie_params([
            'path' => '/', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Strict',
        ]);
        if (!session_start()) {
            throw new ErreurSite('Session indisponible.', 503);
        }
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        // Le formulaire doit renvoyer le jeton de cette session.
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function verifierJeton(mixed $jeton): void
    {
        if (!isset($_SESSION['csrf']) || !is_string($jeton) || !hash_equals($_SESSION['csrf'], $jeton)) {
            throw new ErreurSite('Cette page a expiré. Recharge-la avant de continuer.', 403);
        }
    }

    public static function connecter(string $email, string $motDePasse): void
    {
        $depot = new DepotAdministration(ConnexionBDD::instance()->connexion());
        $compte = $depot->compte(trim($email));
        if (!$compte || !$compte->verifier($motDePasse)) {
            throw new ErreurSite('E-mail ou mot de passe incorrect.', 401);
        }
        // Après la connexion, on remplace le numéro de session et le jeton.
        if (!session_regenerate_id(true)) {
            throw new ErreurSite('Session indisponible.', 503);
        }
        $_SESSION = ['administrateur' => $compte->id, 'csrf' => bin2hex(random_bytes(32))];
    }

    public static function exigerCompte(): Administrateur
    {
        if (isset($_SESSION['administrateur'])) {
            $depot = new DepotAdministration(ConnexionBDD::instance()->connexion());
            $compte = $depot->compte($_SESSION['administrateur']);
            if ($compte) {
                return $compte;
            }
        }
        throw new ErreurSite('Connecte-toi pour accéder à l’administration.', 401);
    }

    public static function fermer(): void
    {
        $_SESSION = [];
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => '/', 'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Strict',
        ]);
        session_destroy();
    }

    public static function api(array $methodes, callable $action): void
    {
        Http::repondre(function () use ($methodes, $action) {
            self::ouvrir();
            $methode = Http::methode($methodes);
            $compte = self::exigerCompte();
            if ($methode === 'POST') {
                self::verifierJeton($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            }
            session_write_close();
            return $action($compte, $methode, $methode === 'POST' ? Http::donnees() : []);
        });
    }
}
