<?php

declare(strict_types=1);

// Gère le début de la visite et le choix du compagnon.
final class ApiVisite
{
    public static function demarrer(): void
    {
        Http::repondre(function () {
            Http::methode(['POST']);
            $donnees = Http::donnees();
            $action = Saisie::choix($donnees['action'] ?? null, ['nouvelle', 'confirmer']);
            $depot = new DepotVisites(ConnexionBDD::instance()->connexion());

            if ($action === 'nouvelle') {
                $mode = Saisie::mode($donnees['mode'] ?? null);
                return self::nouvelle($depot, $mode);
            }

            $idCompagnon = Saisie::entier($donnees['compagnon_id'] ?? null);
            return self::confirmer($depot, $idCompagnon);
        });
    }

    private static function nouvelle(DepotVisites $depot, ModeJeu $mode): array
    {
        // Chaque nouvelle partie reçoit un jeton différent, même pour la même version.
        $jeton = bin2hex(random_bytes(32));
        $empreinte = hash('sha256', $jeton);

        // Si le tirage échoue, la transaction annule aussi la création de la visite.
        return $depot->transaction(function () use ($depot, $mode, $empreinte, $jeton) {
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
    }

    private static function confirmer(DepotVisites $depot, int $idCompagnon): array
    {
        return $depot->transaction(function () use ($depot, $idCompagnon) {
            // On verrouille la visite pendant le choix pour gérer un éventuel double clic.
            $visite = Navigateur::visiteActive($depot, true);
            $visite->choisir($idCompagnon);
            $depot->sauvegarder($visite);

            return $visite->presente();
        });
    }
}
