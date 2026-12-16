<?php

declare(strict_types=1);

// Une erreur prévue par le site avec un message destiné au visiteur.
class ErreurSite extends RuntimeException
{
    // 422 indique que les informations envoyées ne sont pas valides.
    public function __construct(string $message, int $statut = 422)
    {
        parent::__construct($message, $statut);
    }
}
