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
}
