<?php

declare(strict_types=1);

// Regroupe les vérifications et les réponses communes aux API du site.
final class Http
{
    // Chaque page indique les méthodes HTTP qu'elle accepte.
    public static function methode(array $permises): string
    {
        $methode = $_SERVER['REQUEST_METHOD'];
        if (!in_array($methode, $permises, true)) {
            header('Allow: ' . implode(', ', $permises));
            throw new ErreurSite('Méthode non autorisée.', 405);
        }

        return $methode;
    }

    // Lit les informations envoyées par le JavaScript du site.
    public static function donnees(): array
    {
        // Le navigateur indique si la demande provient d'un autre site.
        if (($_SERVER['HTTP_X_POKESAFARI'] ?? '') !== '1'
            || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
            throw new ErreurSite('Origine de la demande non reconnue.', 403);
        }

        // Le type peut être suivi de l'encodage, par exemple application/json; charset=utf-8.
        $type = explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0];
        if (strtolower(trim($type)) !== 'application/json') {
            throw new ErreurSite('Une requête JSON est attendue.', 415);
        }

        // On transforme le texte JSON en tableau pour lire les champs par leur nom.
        try {
            $donnees = json_decode(file_get_contents('php://input'), true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ErreurSite('Le message reçu est illisible.', 400);
        }

        if (!is_array($donnees)) {
            throw new ErreurSite('Le message reçu est incomplet.', 400);
        }

        return $donnees;
    }

    // L'interface reçoit toujours une réponse JSON, même en cas d'erreur.
    public static function repondre(callable $action): void
    {
        ini_set('display_errors', '0');
        header('Content-Type: application/json; charset=utf-8');
        // La réponse peut contenir un jeton de visite. On évite sa mise en cache.
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');

        try {
            $resultat = $action();
            echo json_encode($resultat, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (ErreurSite $erreur) {
            http_response_code($erreur->getCode());
            echo json_encode(['erreur' => $erreur->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $erreur) {
            // Les détails techniques restent sur le serveur, sans enregistrer le contenu de la demande.
            error_log(get_class($erreur) . ' dans ' . basename($erreur->getFile()) . ' ligne ' . $erreur->getLine());
            http_response_code(500);
            echo json_encode(['erreur' => 'Impossible de terminer cette action. Réessaie.']);
        }
    }
}
