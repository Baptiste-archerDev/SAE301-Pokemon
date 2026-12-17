<?php

declare(strict_types=1);

// Les trois valeurs reprennent l'ENUM statut de la table signalements.
enum StatutSignalement: string
{
    case EnAttente = 'EN_ATTENTE';
    case Valide = 'VALIDE';
    case Refuse = 'REFUSE';
}
