<?php
declare(strict_types=1);

final class Administrateur
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        private readonly string $motDePasseHash
    ) {}

    public function verifier(string $mdp): bool
    {
        return password_verify($mdp, $this->motDePasseHash);
    }
}
