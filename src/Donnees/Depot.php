<?php

declare(strict_types=1);

// Les dépôts des visites et de l'administration utiliseront ces méthodes communes.
abstract class Depot
{
    public function __construct(protected PDO $bdd) {}

    // On envoie séparément la commande SQL et les valeurs saisies.
    protected function executer(string $sql, array $valeurs = []): PDOStatement
    {
        $requete = $this->bdd->prepare($sql);
        $requete->execute($valeurs);
        return $requete;
    }

    // Si la recherche ne donne rien, on renvoie null.
    protected function ligne(string $sql, array $valeurs = []): ?array
    {
        $ligne = $this->executer($sql, $valeurs)->fetch();
        return $ligne === false ? null : $ligne;
    }

    // Récupère toutes les lignes, par exemple la liste des lieux.
    protected function lignes(string $sql, array $valeurs = []): array
    {
        return $this->executer($sql, $valeurs)->fetchAll();
    }

    // Une transaction permet de valider plusieurs modifications ensemble.
    public function transaction(callable $action): mixed
    {
        $this->bdd->beginTransaction();
        try {
            $resultat = $action();
            $this->bdd->commit();
            return $resultat;
        } catch (Throwable $erreur) {
            // Si une étape échoue, on annule les modifications en cours.
            if ($this->bdd->inTransaction()) {
                $this->bdd->rollBack();
            }
            throw $erreur;
        }
    }
}
