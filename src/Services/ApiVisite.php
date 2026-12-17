<?php

declare(strict_types=1);

// Gère le début de la visite et les demandes pendant l’exploration.
final class ApiVisite
{
    // Chaque page indique la méthode autorisée et ce qu'elle veut faire avec le parcours.
    public static function traiter(string $methode, callable $action): void
    {
        Http::repondre(function () use ($methode, $action): array {
            Http::methode([$methode]);
            $modification = $methode === 'POST';
            $donnees = $modification ? Http::donnees() : $_GET;
            $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

            return $depot->transaction(function () use ($depot, $modification, $donnees, $action): array {
                // En cas de double clic, la deuxième modification attend la fin de la première.
                $visite = Navigateur::visiteActive($depot, $modification);
                if ($visite->compagnon === null) {
                    throw new ErreurSite('Choisis un compagnon avant de commencer l’exploration.', 403);
                }

                // Le numéro et le jeton viennent de l'onglet, même si un cookie existe.
                $parcours = new Parcours($depot, $visite);
                return $action($parcours, $donnees, $depot);
            });
        });
    }

    public static function demarrer(): void
    {
        Http::repondre(function () {
            // À l'accueil, on indique seulement si le bouton de reprise doit apparaître.
            if (Http::methode(['GET', 'POST']) === 'GET') {
                return ['reprise' => Navigateur::sauvegarde() !== null];
            }

            $donnees = Http::donnees();
            $action = Saisie::choix($donnees['action'] ?? null, ['nouvelle', 'reprendre', 'confirmer']);
            $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

            if ($action === 'nouvelle') {
                $mode = Saisie::mode($donnees['mode'] ?? null);
                // Seule la valeur booléenne true autorise la sauvegarde.
                $memoriser = ($donnees['memoriser'] ?? false) === true;
                return self::nouvelle($depot, $mode, $memoriser);
            }

            if ($action === 'reprendre') {
                return self::reprendre($depot);
            }

            $idCompagnon = Saisie::entier($donnees['compagnon_id'] ?? null);
            return self::confirmer($depot, $idCompagnon);
        });
    }

    private static function nouvelle(DepotVisites $depot, ModeJeu $mode, bool $memoriser): array
    {
        // Le secret reste dans le cookie. L'onglet reçoit seulement le jeton dérivé.
        $secret = bin2hex(random_bytes(32));
        $jeton = hash('sha256', $secret);
        $empreinte = hash('sha256', $jeton);

        // Si le tirage échoue, la transaction annule aussi la création de la visite.
        $resultat = $depot->transaction(function () use ($depot, $mode, $empreinte, $jeton) {
            $id = $depot->creer($empreinte, $mode);
            $visite = $depot->trouver($id, $empreinte, true);
            if ($visite === null) {
                throw new ErreurSite('Impossible de créer la visite.', 500);
            }

            // Le tirage se fait une seule fois, avant de présenter les trois compagnons.
            $visite->tirerShiny();
            $depot->sauvegarder($visite);

            // L'onglet garde ces deux valeurs pour confirmer le choix.
            return ['id_visite' => $id, 'jeton' => $jeton] + $visite->presente();
        });

        // On remplace la sauvegarde seulement après la réussite de la transaction.
        if ($memoriser) {
            Navigateur::retenir($resultat['id_visite'], $secret);
        } else {
            Navigateur::retenir(null, null);
        }

        return $resultat;
    }

    // Cette méthode est appelée après le clic sur « Reprendre la progression ».
    private static function reprendre(DepotVisites $depot): array
    {
        $sauvegarde = Navigateur::sauvegarde();
        if ($sauvegarde === null) {
            throw new ErreurSite('Aucune visite enregistrée. Choisis une version.', 401);
        }

        // On recalcule le jeton pour vérifier son empreinte avec le numéro de visite.
        $jeton = hash('sha256', $sauvegarde['secret']);
        $visite = $depot->trouver($sauvegarde['id_visite'], hash('sha256', $jeton));
        if ($visite === null) {
            Navigateur::retenir(null, null);
            throw new ErreurSite('Cette visite est introuvable. Choisis une version.', 401);
        }

        // On recharge la collection avant de compter les Pokémon de cette visite.
        new Parcours($depot, $visite);

        // On conserve le compagnon et son tirage sans relancer le hasard.
        Navigateur::retenir($visite->id, $sauvegarde['secret']);
        return ['id_visite' => $visite->id, 'jeton' => $jeton] + $visite->presente();
    }

    private static function confirmer(DepotVisites $depot, int $idCompagnon): array
    {
        return $depot->transaction(function () use ($depot, $idCompagnon) {
            // On verrouille la visite pendant le choix pour gérer un éventuel double clic.
            $visite = Navigateur::visiteActive($depot, true);
            $premierChoix = $visite->compagnon === null;
            $visite->choisir($idCompagnon);

            if ($premierChoix) {
                $depot->sauvegarder($visite);
            } else {
                // Si le joueur confirme à nouveau, on retrouve ses découvertes pour afficher les bons compteurs.
                new Parcours($depot, $visite);
            }

            return $visite->presente();
        });
    }
}
