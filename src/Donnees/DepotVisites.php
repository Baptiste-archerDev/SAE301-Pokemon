<?php

declare(strict_types=1);

// Ce dépôt fait le lien entre les objets PHP et les tables compagnons et visites.
class DepotVisites extends Depot
{
    // On utilise l'identifiant comme clé pour retrouver le compagnon choisi.
    public function compagnons(): array
    {
        $compagnons = [];
        $lignes = $this->lignes('SELECT id, nom, image, image_shiny FROM compagnons ORDER BY id');

        foreach ($lignes as $ligne) {
            $id = (int) $ligne['id'];
            $compagnons[$id] = new Compagnon(
                $id,
                $ligne['nom'],
                $ligne['image'],
                $ligne['image_shiny']
            );
        }

        return $compagnons;
    }

    // MySQL choisit l'identifiant, la date de départ et le moment par défaut (Jour).
    public function creer(string $empreinte, ModeJeu $mode): int
    {
        // On garde uniquement l'empreinte du secret de la visite.
        $this->executer(
            'INSERT INTO visites (empreinte_visite, mode) VALUES (?, ?)',
            [$empreinte, $mode->value]
        );

        return (int) $this->bdd->lastInsertId();
    }

    // Pour retrouver une partie, il faut son identifiant et la bonne empreinte.
    public function trouver(int $idVisite, string $empreinte, bool $verrou = false): ?Visite
    {
        $sql = 'SELECT * FROM visites WHERE id = ? AND empreinte_visite = ?';

        // Pendant une modification, la deuxième requête doit attendre la fin de la transaction.
        if ($verrou) {
            $sql .= ' FOR UPDATE';
        }

        $ligne = $this->ligne($sql, [$idVisite, $empreinte]);
        if ($ligne === null) {
            return null;
        }

        $compagnons = $this->compagnons();
        if (count($compagnons) !== 3) {
            throw new ErreurSite('Les trois compagnons ne sont pas disponibles.', 503);
        }

        // Au début de la visite, le choix et le tirage peuvent encore être vides.
        $choisi = $compagnons[$ligne['compagnon_id']] ?? null;
        $shiny = $compagnons[$ligne['compagnon_shiny_id']] ?? null;

        // La connexion MySQL enregistre les dates en UTC.
        return new Visite(
            (int) $ligne['id'],
            $empreinte,
            ModeJeu::from($ligne['mode']),
            $ligne['moment'],
            new DateTime($ligne['commencee_le'], new DateTimeZone('UTC')),
            (bool) $ligne['tirage_shiny_effectue'],
            $choisi,
            $shiny,
            $compagnons
        );
    }

    // On garde le résultat du tirage même si aucun compagnon shiny n'est sorti.
    public function sauvegarder(Visite $visite): void
    {
        $this->executer(
            'UPDATE visites
             SET moment = ?, compagnon_id = ?, tirage_shiny_effectue = ?, compagnon_shiny_id = ?
             WHERE id = ?',
            [
                $visite->moment,
                $visite->compagnon?->id,
                (int) $visite->tirageShinyEffectue,
                $visite->compagnonShiny?->id,
                $visite->id
            ]
        );
    }
}
