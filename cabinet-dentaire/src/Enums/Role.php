<?php
declare(strict_types=1);

namespace App\Enums;

/** Rôles du personnel. Une enum (PHP 8.1) garantit qu'aucune autre valeur n'est possible. */
enum Role: string
{
    case Secretaire = 'secretaire';
    case Praticien  = 'praticien';

    public function label(): string
    {
        return match ($this) {
            self::Secretaire => 'Secrétaire',
            self::Praticien  => 'Praticien',
        };
    }
}
