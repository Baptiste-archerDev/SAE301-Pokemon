<?php
declare(strict_types=1);

final class GestionContenus
{
    private int $id;
    private string $message = 'Modifications enregistrées.';

    public function __construct(private DepotContenus $depot) {}

    public function traiter(array $donnees): array
    {
        // Si un changement casse la répartition des rencontres, on annule tout.
        return $this->depot->transaction(function () use ($donnees) {
            $this->depot->verrouiller();
            $this->id = isset($donnees['id']) ? Saisie::entier($donnees['id']) : 0;
            switch ($donnees['ressource'] ?? '') {
                case 'lieu':
                    $this->lieu($donnees);
                    break;
                case 'fiche':
                    $this->fiche($donnees);
                    break;
                case 'rencontres':
                    $this->rencontres($donnees);
                    if (isset($donnees['anecdote'])) {
                        if (!is_array($donnees['anecdote'])) {
                            throw new ErreurSite('Anecdote invalide.');
                        }
                        $this->anecdote(['lieu_id' => $donnees['lieu_id']] + $donnees['anecdote']);
                    }
                    break;
                case 'anecdote':
                    $this->anecdote($donnees);
                    break;
                default:
                    throw new ErreurSite('Ressource inconnue.');
            }
            // Toute incohérence annule la transaction, y compris les mises à jour associées.
            $this->verifierRepartition();
            return ['id' => $this->id, 'message' => $this->message] + $this->depot->catalogue();
        });
    }

    private function position(mixed $valeur): string
    {
        if (!is_scalar($valeur) || is_bool($valeur)
            || !preg_match('/^\d{1,3}(?:[.,]\d{1,2})?$/D', (string) $valeur)) {
            throw new ErreurSite('Indique une position en pourcentage avec au plus deux décimales.');
        }
        $nombre = str_replace(',', '.', (string) $valeur);
        if ((float) $nombre > 100) {
            throw new ErreurSite('La position doit être comprise entre 0 et 100 %.');
        }
        return $nombre;
    }

    private function contenu(mixed $valeur, string $nom): string
    {
        $texte = Saisie::texte($valeur, 65535, $nom);
        if (strlen($texte) > 65535) {
            throw new ErreurSite("Le champ « $nom » dépasse la capacité de stockage.");
        }
        return $texte;
    }

    public function lieu(array $d): void
    {
        $action = Saisie::choix($d['action'] ?? null, ['creer', 'modifier', 'remplacer', 'supprimer']);
        $ancien = $action === 'creer' ? null : $this->depot->lieu($this->id);
        if ($action === 'supprimer') {
            if ($ancien['actif']) {
                throw new ErreurSite('Choisis un lieu de remplacement avant de retirer ce lieu.', 409);
            }
            $this->depot->supprimerBrouillon($this->id);
            $this->message = 'Brouillon supprimé.';
            return;
        }
        if ($action === 'remplacer') {
            $nouveau = $this->depot->lieu(Saisie::entier($d['remplacement_id'] ?? null));
            if (!$ancien['actif'] || $nouveau['actif'] || $nouveau['categorie'] !== $ancien['categorie']) {
                throw new ErreurSite('Sélectionne un lieu hors ligne de la même catégorie.', 409);
            }
            $this->depot->remplacerLieu($this->id, $nouveau['id']);
            $this->id = $nouveau['id'];
            $this->message = 'Lieu remplacé dans les deux versions. Historique conservé.';
            return;
        }
        $champs = [
            Saisie::texte($d['nom'] ?? null, 100, 'nom'),
            $this->contenu($d['description'] ?? null, 'description'),
            $this->position($d['position_x'] ?? null), $this->position($d['position_y'] ?? null),
            Illustrations::verifier($d['image_jour'] ?? null, 'lieux'),
            ($d['image_nuit'] ?? '') !== '' ? Illustrations::verifier($d['image_nuit'], 'lieux') : null,
            $ancien['categorie'] ?? Saisie::choix($d['categorie'] ?? 'Ordinaire', ['Ordinaire', 'Grotte']),
        ];
        if ($ancien) {
            $this->depot->modifierLieu($this->id, $champs);
        } else {
            $this->id = $this->depot->ajouterLieu($champs);
            $this->message = 'Brouillon enregistré. Choisis ensuite quel lieu remplacer.';
        }
    }

    public function fiche(array $d): void
    {
        $action = Saisie::choix($d['action'] ?? null, ['creer', 'modifier', 'supprimer']);
        $ancienne = $action === 'creer' ? null : $this->depot->fiche($this->id);
        if ($ancienne && !$ancienne['actif']) {
            throw new ErreurSite('Cette fiche est déjà archivée.', 409);
        }
        if ($action === 'supprimer') {
            $autre = isset($d['remplacement_id']) ? Saisie::entier($d['remplacement_id']) : null;
            if ($autre) {
                $cible = $this->depot->fiche($autre);
                if ($autre === $this->id || !$cible['actif'] || $cible['categorie'] !== $ancienne['categorie']) {
                    throw new ErreurSite('Choisis une autre fiche active de la même catégorie.', 409);
                }
            }
            $supprimee = $this->depot->retirerFiche($this->id, $autre);
            $this->message = $supprimee ? 'Fiche supprimée.' : 'Fiche désactivée. Les découvertes sont conservées.';
            return;
        }
        $numero = Saisie::entier($d['numero_pokedex'] ?? null, 65535);
        $nom = Saisie::texte($d['nom'] ?? null, 100, 'nom');
        $principal = Saisie::texte($d['type_principal'] ?? null, 24, 'type principal');
        $secondaire = ($d['type_secondaire'] ?? '') !== ''
            ? Saisie::texte($d['type_secondaire'], 24, 'type secondaire') : null;
        $categorie = $ancienne['categorie'] ?? Saisie::choix($d['categorie'] ?? 'Ordinaire',
            ['Ordinaire', 'Légendaire']);
        $champs = [$numero, $nom, $principal, $secondaire,
            $this->contenu($d['description'] ?? null, 'description'),
            Illustrations::verifier($d['image'] ?? null, 'pokemons'), $categorie];
        if ($ancienne) {
            $this->depot->modifierFiche($this->id, $champs);
        } else {
            $this->id = $this->depot->ajouterFiche($champs);
            $this->message = 'Fiche ajoutée.';
        }
    }

    public function rencontres(array $d): void
    {
        Saisie::choix($d['action'] ?? null, ['remplacer']);
        $lieu = $this->depot->lieu(Saisie::entier($d['lieu_id'] ?? null));
        if (!$lieu['actif']) {
            throw new ErreurSite('Les rencontres seront disponibles à la mise en ligne du lieu.', 409);
        }
        $mode = Saisie::mode($d['mode'] ?? null);
        foreach ($this->depot->creneaux($lieu['id'], $mode->value) as $r) {
            $champ = match ($r['moment']) {
                'Jour' => 'jour', 'Nuit' => 'nuit', 'Indifférent' => 'legendaire',
            };
            $pokemon = Saisie::entier($d[$champ] ?? null);
            if ($pokemon !== $r['pokemon_id']) {
                $this->depot->fiche($pokemon);
                $this->depot->remplacerRencontre($r, $lieu['id'], $pokemon);
            }
        }
        $this->id = $lieu['id'];
    }

    public function anecdote(array $d): void
    {
        $action = Saisie::choix($d['action'] ?? null, ['enregistrer', 'supprimer']);
        $lieu = $this->depot->lieu(Saisie::entier($d['lieu_id'] ?? null));
        $compagnon = Saisie::entier($d['compagnon_id'] ?? null);
        $texte = $action === 'supprimer' ? null : $this->contenu($d['texte'] ?? null, 'anecdote');
        $this->depot->ecrireAnecdote($lieu['id'], $compagnon, $texte);
        $this->id = $lieu['id'];
        if ($texte === null) {
            $this->message = 'Anecdote supprimée.';
        }
    }

    private function verifierRepartition(): void
    {
        $rencontres = $this->depot->repartition();
        foreach (['Noir' => ['Zekrom', 644], 'Blanc' => ['Reshiram', 643]] as $mode => $attendu) {
            $ordinaires = [];
            $lieux = [];
            $grottes = 0;
            foreach ($rencontres as $r) {
                if ($r['mode'] !== $mode) {
                    continue;
                }
                if (!$r['lieu_actif'] || !$r['fiche_active']) {
                    throw new ErreurSite('Une rencontre doit utiliser un lieu et une fiche actifs.', 409);
                }
                if ($r['lieu'] === 'Grotte') {
                    if ($r['moment'] !== 'Indifférent' || $r['categorie'] !== 'Légendaire'
                        || [$r['nom'], $r['numero_pokedex']] !== $attendu) {
                        throw new ErreurSite("La grotte doit proposer {$attendu[0]} en version $mode.", 409);
                    }
                    $grottes++;
                } else {
                    if ($r['moment'] === 'Indifférent' || $r['categorie'] !== 'Ordinaire') {
                        throw new ErreurSite('Seule la grotte accepte une rencontre légendaire.', 409);
                    }
                    $lieux[$r['lieu_id']] = true;
                    $ordinaires[] = $r['pokemon_id'];
                }
            }
            // La contrainte SQL limite déjà chaque lieu à un créneau de jour et un de nuit.
            if ($grottes !== 1 || count($lieux) !== 4 || count($ordinaires) !== 8
                || count(array_unique($ordinaires)) !== 8) {
                throw new ErreurSite("La version $mode doit conserver huit Pokémon ordinaires différents.", 409);
            }
        }
    }
}
