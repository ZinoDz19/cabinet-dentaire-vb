<?php
declare(strict_types=1);

namespace App\Enums;

/** Cycle de vie : prevu -> realise | annule (les deux derniers sont des états finaux). */
enum StatutRendezVous: string
{
    case Prevu   = 'prevu';
    case Realise = 'realise';
    case Annule  = 'annule';

    public function label(): string
    {
        return match ($this) {
            self::Prevu   => 'Prévu',
            self::Realise => 'Réalisé',
            self::Annule  => 'Annulé',
        };
    }

    /** Classe CSS du badge de couleur. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Prevu   => 'badge-info',
            self::Realise => 'badge-success',
            self::Annule  => 'badge-danger',
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Prevu;
    }
}
