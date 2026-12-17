<?php
declare(strict_types=1);

final class DepotContenus extends Depot
{
    // Les fiches inactives restent visibles dans la gestion.
    public function catalogue(): array
    {
        return [
            'lieux' => $this->lignes('SELECT l.*, EXISTS(SELECT 1 FROM rencontres r
                WHERE r.lieu_id = l.id) AS utilise FROM lieux l ORDER BY l.actif DESC, l.categorie, l.id'),
            'compagnons' => $this->lignes('SELECT id, nom FROM compagnons ORDER BY id'),
            'fiches' => $this->lignes('SELECT p.*, EXISTS(SELECT 1 FROM decouvertes d WHERE d.pokemon_id = p.id)
                AS decouvert FROM pokemons p ORDER BY p.actif DESC, p.id'),
            'rencontres' => $this->lignes('SELECT id, lieu_id, pokemon_id, mode, moment, condition_acces
                FROM rencontres WHERE actif = 1 ORDER BY lieu_id, mode, moment'),
            'anecdotes' => $this->lignes('SELECT id, lieu_id, compagnon_id, texte FROM anecdotes ORDER BY id'),
            'images' => ['lieux' => Illustrations::liste('lieux'), 'pokemons' => Illustrations::liste('pokemons')],
        ];
    }

    public function verrouiller(): void
    {
        // Tous les éditeurs prennent d'abord le même verrou, y compris pour un ajout.
        $this->lignes('SELECT id FROM lieux ORDER BY id FOR UPDATE');
    }

    public function lieu(int $id): array
    {
        return $this->ligne('SELECT * FROM lieux WHERE id = ?', [$id])
            ?? throw new ErreurSite('Lieu introuvable.', 404);
    }

    public function fiche(int $id): array
    {
        return $this->ligne('SELECT * FROM pokemons WHERE id = ?', [$id])
            ?? throw new ErreurSite('Fiche introuvable.', 404);
    }

    public function ajouterLieu(array $champs): int
    {
        $this->executer('INSERT INTO lieux
            (nom, description, position_x, position_y, image_jour, image_nuit, categorie, actif)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)', $champs);
        return (int) $this->bdd->lastInsertId();
    }

    public function modifierLieu(int $id, array $champs): void
    {
        $this->executer('UPDATE lieux SET nom = ?, description = ?, position_x = ?,
            position_y = ?, image_jour = ?, image_nuit = ?, categorie = ? WHERE id = ?', [...$champs, $id]);
    }

    public function supprimerBrouillon(int $id): void
    {
        if ($this->ligne('SELECT id FROM rencontres WHERE lieu_id = ? LIMIT 1', [$id])) {
            throw new ErreurSite('Ce lieu est archivé pour conserver son historique.', 409);
        }
        $this->executer('DELETE FROM anecdotes WHERE lieu_id = ?', [$id]);
        $this->executer('DELETE FROM lieux WHERE id = ? AND actif = 0', [$id]);
    }

    public function remplacerLieu(int $ancien, int $nouveau): void
    {
        $this->executer('UPDATE lieux SET actif = 0 WHERE id = ?', [$ancien]);
        $this->executer('UPDATE lieux SET actif = 1 WHERE id = ?', [$nouveau]);
        foreach ($this->creneaux($ancien) as $r) {
            $this->remplacerRencontre($r, $nouveau, $r['pokemon_id']);
        }
        // Les anecdotes préparées pour le nouveau lieu sont prioritaires.
        foreach ($this->lignes('SELECT compagnon_id, texte FROM anecdotes WHERE lieu_id = ?', [$ancien]) as $a) {
            if (!$this->anecdote($nouveau, $a['compagnon_id'])) {
                $this->ecrireAnecdote($nouveau, $a['compagnon_id'], $a['texte']);
            }
        }
    }

    public function ajouterFiche(array $champs): int
    {
        $this->executer('INSERT INTO pokemons
            (numero_pokedex, nom, type_principal, type_secondaire, description, image, categorie)
            VALUES (?, ?, ?, ?, ?, ?, ?)', $champs);
        return (int) $this->bdd->lastInsertId();
    }

    public function modifierFiche(int $id, array $champs): void
    {
        $this->executer('UPDATE pokemons SET numero_pokedex = ?, nom = ?, type_principal = ?,
            type_secondaire = ?, description = ?, image = ?, categorie = ? WHERE id = ?', [...$champs, $id]);
    }

    public function retirerFiche(int $id, ?int $remplacement): bool
    {
        $creneaux = $this->lignes('SELECT * FROM rencontres WHERE actif = 1 AND pokemon_id = ?', [$id]);
        if ($creneaux && !$remplacement) {
            throw new ErreurSite('Prévois une autre fiche pour remplacer les rencontres actives.', 409);
        }
        foreach ($creneaux as $r) {
            $this->remplacerRencontre($r, $r['lieu_id'], $remplacement);
        }
        if ($this->ligne('SELECT id FROM decouvertes WHERE pokemon_id = ? LIMIT 1', [$id])) {
            $this->executer('UPDATE pokemons SET actif = 0 WHERE id = ?', [$id]);
            return false;
        }
        $this->executer('DELETE FROM rencontres WHERE pokemon_id = ? AND actif = 0', [$id]);
        $this->executer('DELETE FROM pokemons WHERE id = ?', [$id]);
        return true;
    }

    public function creneaux(int $lieu, ?string $mode = null): array
    {
        $sql = 'SELECT * FROM rencontres WHERE actif = 1 AND lieu_id = ?';
        return $mode ? $this->lignes($sql . ' AND mode = ?', [$lieu, $mode]) : $this->lignes($sql, [$lieu]);
    }

    public function remplacerRencontre(array $ancienne, int $lieu, int $pokemon): void
    {
        // Une découverte reste liée à la rencontre telle qu'elle existait ce jour-là.
        $this->executer('UPDATE rencontres SET actif = 0 WHERE id = ?', [$ancienne['id']]);
        $this->executer('INSERT INTO rencontres (lieu_id, pokemon_id, mode, moment, condition_acces)
            VALUES (?, ?, ?, ?, ?)', [$lieu, $pokemon, $ancienne['mode'],
            $ancienne['moment'], $ancienne['condition_acces']]);
    }

    public function anecdote(int $lieu, int $compagnon): ?Anecdote
    {
        $a = $this->ligne('SELECT id, texte FROM anecdotes WHERE lieu_id = ? AND compagnon_id = ?
            ORDER BY id LIMIT 1', [$lieu, $compagnon]);
        return $a ? new Anecdote($a['id'], $a['texte'], $lieu, $compagnon) : null;
    }

    public function ecrireAnecdote(int $lieu, int $compagnon, ?string $texte): void
    {
        if (!$this->ligne('SELECT id FROM compagnons WHERE id = ?', [$compagnon])) {
            throw new ErreurSite('Compagnon introuvable.', 404);
        }
        $ancienne = $this->anecdote($lieu, $compagnon);
        if ($texte === null) {
            $this->executer('DELETE FROM anecdotes WHERE lieu_id = ? AND compagnon_id = ?', [$lieu, $compagnon]);
        } elseif ($ancienne) {
            $ancienne->modifier($texte);
            $this->executer('UPDATE anecdotes SET texte = ? WHERE id = ?', [$ancienne->lire(), $ancienne->id]);
        } else {
            $this->executer('INSERT INTO anecdotes (lieu_id, compagnon_id, texte) VALUES (?, ?, ?)',
                [$lieu, $compagnon, $texte]);
        }
    }

    public function repartition(): array
    {
        return $this->lignes('SELECT r.mode, r.moment, r.pokemon_id, r.lieu_id, l.categorie AS lieu,
            p.categorie AS categorie, p.nom, p.numero_pokedex, l.actif AS lieu_actif, p.actif AS fiche_active
            FROM rencontres r JOIN lieux l ON l.id = r.lieu_id JOIN pokemons p ON p.id = r.pokemon_id
            WHERE r.actif = 1');
    }
}
