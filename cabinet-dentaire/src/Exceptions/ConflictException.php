<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Conflit avec l'état actuel des données (chevauchement, suppression bloquée par une clé étrangère, statut final...). */
class ConflictException extends AppException
{
    public function httpStatus(): int
    {
        return 409;
    }
}
