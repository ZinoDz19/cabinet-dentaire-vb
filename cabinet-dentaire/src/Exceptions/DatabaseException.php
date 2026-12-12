<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Problème de connexion à la base de données. */
class DatabaseException extends AppException
{
    public function httpStatus(): int
    {
        return 500;
    }
}
