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

    // On garde les lieux fermés pour pouvoir relire les anciennes découvertes.
    public function lieux(): array
    {
        $lieux = [];
        foreach ($this->lignes('SELECT * FROM lieux ORDER BY categorie, id') as $ligne) {
            $lieux[$ligne['id']] = Lieu::depuisLigne($ligne);
        }
        return $lieux;
    }

    public function parcours(Visite $visite, array $lieux): array
    {
        // Le numéro de visite limite les découvertes à cette partie.
        // Le LEFT JOIN garde aussi les rencontres que le joueur n'a pas encore faites.
        $lignes = $this->lignes(
            'SELECT p.*, r.id AS rencontre_id, r.lieu_id, r.moment, r.condition_acces,
                    r.actif AS proposee, d.id AS decouverte_id, d.decouverte_le
             FROM rencontres r
             JOIN pokemons p ON p.id = r.pokemon_id
             LEFT JOIN decouvertes d ON d.rencontre_id = r.id AND d.visite_id = ?
             WHERE r.mode = ? AND (r.actif = 1 OR d.id IS NOT NULL)
             ORDER BY r.lieu_id, r.moment',
            [$visite->id, $visite->mode->value]
        );

        $rencontres = [];
        $decouvertes = [];
        foreach ($lignes as $ligne) {
            $pokemon = Pokemon::depuisLigne($ligne);
            $lieu = $lieux[$ligne['lieu_id']];
            $rencontre = new Rencontre(
                (int) $ligne['rencontre_id'],
                $visite->mode,
                $ligne['moment'],
                (int) $ligne['condition_acces'],
                (bool) $ligne['proposee'],
                $lieu,
                $pokemon
            );

            // Une rencontre retirée reste dans la collection si elle a déjà été faite.
            if ($rencontre->actif && $lieu->actif && $pokemon->actif) {
                $rencontres[$rencontre->id] = $rencontre;
            }
            if ($ligne['decouverte_id'] !== null) {
                $date = new DateTime($ligne['decouverte_le'], new DateTimeZone('UTC'));
                $decouvertes[$pokemon->id] = new Decouverte((int) $ligne['decouverte_id'], $date, $rencontre);
            }
        }

        $visite->decouvertes = $decouvertes;
        return $rencontres;
    }

    // On lit seulement l'anecdote du compagnon choisi pour ce lieu.
    public function anecdote(Lieu $lieu, Compagnon $compagnon): ?Anecdote
    {
        $ligne = $this->ligne(
            'SELECT id, texte FROM anecdotes WHERE lieu_id = ? AND compagnon_id = ? ORDER BY id LIMIT 1',
            [$lieu->id, $compagnon->id]
        );

        if ($ligne === null) {
            return null;
        }
        return new Anecdote((int) $ligne['id'], $ligne['texte'], $lieu->id, $compagnon->id);
    }

    public function decouvrir(Visite $visite, Rencontre $rencontre): Decouverte
    {
        // On retrouve le Pokémon à partir de la rencontre vérifiée sur le serveur.
        $this->executer(
            'INSERT INTO decouvertes (visite_id, rencontre_id, pokemon_id) VALUES (?, ?, ?)',
            [$visite->id, $rencontre->id, $rencontre->pokemon->id]
        );

        $id = (int) $this->bdd->lastInsertId();
        return new Decouverte($id, new DateTime('now', new DateTimeZone('UTC')), $rencontre);
    }

    // Pokédex : filtre les découvertes de la visite (neuf fiches au plus).
    // Que des chiffres : numéro exact (60 ne trouve pas 609). Sinon : morceau du nom, sans tenir compte des accents.
    public function rechercher(Visite $visite, string $recherche, string $type): array
    {
        $numero = ctype_digit($recherche) ? (int) $recherche : null;
        // On échappe les jokers pour que « % » et « _ » soient cherchés comme du texte.
        $nom = $numero === null ? '%' . strtr($recherche, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%' : null;

        // MySQL et MariaDB peuvent ainsi trouver « Émolga » en écrivant « emol ».
        $lignes = $this->lignes(
            "SELECT p.id FROM decouvertes d
             JOIN pokemons p ON p.id = d.pokemon_id
             WHERE d.visite_id = ?
               AND (p.nom COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!' OR p.numero_pokedex = ?)
             ORDER BY d.decouverte_le, d.id",
            [$visite->id, $nom, $numero]
        );

        $fiches = [];
        foreach ($lignes as $ligne) {
            // Les découvertes sont rangées par identifiant de Pokémon (voir parcours()).
            $decouverte = $visite->decouvertes[$ligne['id']] ?? null;
            if ($decouverte === null) {
                continue;
            }
            $pokemon = $decouverte->pokemon();
            // Le type peut être le principal ou le secondaire.
            if ($type === '' || $pokemon->aPourType($type)) {
                $fiches[] = $pokemon->fiche();
            }
        }
        return $fiches;
    }

    // Les notes privées du lieu, uniquement pour la visite qui les a écrites.
    public function notes(Visite $visite, Lieu $lieu): array
    {
        $lignes = $this->lignes(
            'SELECT id, visite_id, lieu_id, texte, creee_le FROM observations
             WHERE visite_id = ? AND lieu_id = ?
             ORDER BY creee_le DESC, id DESC',
            [$visite->id, $lieu->id]
        );

        // lire() refuse la note si elle n'appartient pas à cette visite.
        return array_map(
            fn (array $ligne): array => Observation::depuisLigne($ligne)->lire($visite),
            $lignes
        );
    }

    public function noter(Visite $visite, Lieu $lieu, string $texte): array
    {
        // Le modèle nettoie et vérifie le texte avant l'écriture.
        $note = new Observation(null, $texte, new DateTime('now', new DateTimeZone('UTC')), $lieu->id);
        $note->enregistrer($visite);
        $this->executer(
            'INSERT INTO observations (visite_id, lieu_id, texte) VALUES (?, ?, ?)',
            [$visite->id, $lieu->id, $note->lire($visite)['texte']]
        );

        // On relit la ligne pour renvoyer l'identifiant et la date choisis par MySQL.
        $ligne = $this->ligne(
            'SELECT id, visite_id, lieu_id, texte, creee_le FROM observations WHERE id = ?',
            [(int) $this->bdd->lastInsertId()]
        );
        return Observation::depuisLigne($ligne)->lire($visite);
    }

    // Le statut EN_ATTENTE et l'administrateur vide viennent des valeurs par défaut de MySQL.
    public function signaler(Visite $visite, Lieu $lieu, string $texte): Signalement
    {
        $texte = Saisie::texte($texte, 300, 'signalement');
        $this->executer(
            'INSERT INTO signalements (visite_id, lieu_id, texte) VALUES (?, ?, ?)',
            [$visite->id, $lieu->id, $texte]
        );

        $ligne = $this->ligne(
            'SELECT id, visite_id, lieu_id, texte, creee_le, administrateur_id, statut
             FROM signalements WHERE id = ?',
            [(int) $this->bdd->lastInsertId()]
        );
        return Signalement::depuisLigne($ligne);
    }
}
