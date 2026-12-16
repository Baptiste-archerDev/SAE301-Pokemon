<?php

declare(strict_types=1);

// Tous les dépôts d'une même requête partagent la même connexion MySQL.
final class ConnexionBDD
{
    private static ?self $instance = null;
    private PDO $pdo;

    // Le constructeur privé oblige les autres classes à passer par instance().
    private function __construct()
    {
        $config = self::configuration();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['hote'], $config['port'], $config['base']
        );

        try {
            $this->pdo = new PDO($dsn, $config['utilisateur'], $config['mot_de_passe'], [
                // Une erreur SQL interrompt la requête.
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                // On récupère les lignes avec les noms des colonnes comme clés.
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // MySQL prépare la requête avant de recevoir les valeurs.
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // On enregistre les dates en UTC pour éviter les écarts entre serveurs.
            $this->pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException) {
            // Le message envoyé au visiteur ne contient aucun identifiant.
            throw new ErreurSite('Connexion à la base de données impossible.', 503);
        }
    }

    // Empêche de créer une deuxième instance avec clone.
    private function __clone() {}

    public static function instance(): self
    {
        // Au premier appel, on ouvre la connexion. Ensuite, on garde la même.
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function connexion(): PDO
    {
        return $this->pdo;
    }

    private static function configuration(): array
    {
        $racine = dirname(__DIR__, 2);
        // Les tests peuvent indiquer un fichier séparé pour isoler leur base.
        $fichier = getenv('SAFARI_CONFIG') ?: $racine . '/config/local.php';
        if (is_file($fichier)) {
            $config = require $fichier;
        } elseif (!getenv('SAFARI_CONFIG') && is_file($racine . '/.env')) {
            // On reprend les noms définis dans .env.example.
            $env = [];
            foreach (file($racine . '/.env', FILE_IGNORE_NEW_LINES) as $ligne) {
                // Les commentaires du fichier commencent par #.
                if (str_starts_with(ltrim($ligne), '#') || !str_contains($ligne, '=')) {
                    continue;
                }

                // On coupe au premier signe = car le mot de passe peut en contenir.
                [$cle, $valeur] = explode('=', $ligne, 2);
                $valeur = trim($valeur);
                if (strlen($valeur) >= 2 && ($valeur[0] === '"' || $valeur[0] === "'") && $valeur[0] === $valeur[-1]) {
                    $valeur = substr($valeur, 1, -1);
                }
                $env[trim($cle)] = $valeur;
            }
            $config = [
                'hote' => $env['POKESAFARI_DB_HOST'] ?? null,
                'port' => $env['POKESAFARI_DB_PORT'] ?? null,
                'base' => $env['POKESAFARI_DB_NAME'] ?? null,
                'utilisateur' => $env['POKESAFARI_DB_USER'] ?? null,
                'mot_de_passe' => $env['POKESAFARI_DB_PASS'] ?? null
            ];
        } else {
            throw new ErreurSite('Configuration locale introuvable.', 500);
        }

        // On vérifie les paramètres avant de former l'adresse de connexion.
        foreach (['hote', 'base', 'utilisateur'] as $cle) {
            $valeur = $config[$cle] ?? null;
            if (!is_string($valeur) || trim($valeur) === '' || str_contains($valeur, ';')) {
                throw new ErreurSite('Configuration MySQL invalide.', 500);
            }
        }

        $port = filter_var($config['port'] ?? null, FILTER_VALIDATE_INT);
        if (!$port || $port < 1 || $port > 65535 || !is_string($config['mot_de_passe'] ?? null)) {
            throw new ErreurSite('Configuration MySQL invalide.', 500);
        }

        return $config;
    }
}
