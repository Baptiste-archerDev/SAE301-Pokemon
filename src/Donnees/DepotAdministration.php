<?php
declare(strict_types=1);

final class DepotAdministration extends Depot
{
    // À la connexion on utilise le mail, puis la session garde le numéro du compte.
    public function compte(string|int $identifiant): ?Administrateur
    {
        $champ = is_int($identifiant) ? 'id' : 'email';
        $a = $this->ligne("SELECT id, email, mot_de_passe_hash FROM administrateurs WHERE $champ = ?", [$identifiant]);
        return $a ? new Administrateur((int) $a['id'], $a['email'], $a['mot_de_passe_hash']) : null;
    }

    public function creerCompte(string $email, string $mdp): void
    {
        $this->executer('INSERT INTO administrateurs (email, mot_de_passe_hash) VALUES (?, ?)',
            [$email, password_hash($mdp, PASSWORD_DEFAULT)]);
    }

    public function signalements(string $statut): array
    {
        return $this->lignes("SELECT s.id, s.texte, s.statut, s.administrateur_id, l.nom AS lieu,
                DATE_FORMAT(s.creee_le, '%Y-%m-%dT%H:%i:%sZ') AS date
            FROM signalements s JOIN lieux l ON s.lieu_id = l.id
            WHERE s.statut = ? ORDER BY s.creee_le DESC, s.id DESC", [$statut]);
    }

    public function traiter(int $id, string $decision, Administrateur $admin): void
    {
        Saisie::choix($decision, ['VALIDE', 'REFUSE']);
        // Seule la première décision est enregistrée, même avec deux onglets ouverts.
        $resultat = $this->executer("UPDATE signalements SET statut = ?, administrateur_id = ?
            WHERE id = ? AND statut = 'EN_ATTENTE'", [$decision, $admin->id, $id]);
        if ($resultat->rowCount() === 0) {
            if (!$this->ligne('SELECT id FROM signalements WHERE id = ?', [$id])) {
                throw new ErreurSite('Signalement introuvable.', 404);
            }
            throw new ErreurSite('Ce signalement a déjà été traité.', 409);
        }
    }

    public function statistiques(): array
    {
        $modes = ['Noir' => 0, 'Blanc' => 0];
        // On n'affiche ni les notes privées ni les données du cookie.
        $visites = $this->lignes("SELECT id, mode, DATE_FORMAT(commencee_le, '%Y-%m-%dT%H:%i:%sZ') AS date
            FROM visites ORDER BY commencee_le DESC, id DESC");
        $lieux = [];
        foreach ($this->lignes('SELECT d.visite_id, l.id, l.nom, COUNT(*) AS nombre FROM decouvertes d
                JOIN rencontres r ON d.rencontre_id = r.id JOIN lieux l ON l.id = r.lieu_id
                GROUP BY d.visite_id, l.id, l.nom ORDER BY l.id') as $ligne) {
            $lieux[$ligne['visite_id']][] = ['nom' => $ligne['nom'], 'nombre' => $ligne['nombre']];
        }
        foreach ($visites as &$visite) {
            $modes[$visite['mode']]++;
            $visite['lieux'] = $lieux[$visite['id']] ?? [];
            unset($visite['id']);
            $visite['total'] = array_sum(array_column($visite['lieux'], 'nombre'));
        }
        unset($visite);
        $frequentes = $this->lignes('SELECT p.nom, p.numero_pokedex, COUNT(*) AS nombre
            FROM decouvertes d JOIN pokemons p ON p.id = d.pokemon_id
            GROUP BY p.id, p.nom, p.numero_pokedex ORDER BY nombre DESC, p.nom');
        return compact('modes', 'visites', 'frequentes');
    }
}
