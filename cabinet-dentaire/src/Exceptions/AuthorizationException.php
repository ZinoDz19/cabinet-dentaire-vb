<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Rôle insuffisant, ressource interdite ou jeton CSRF invalide. */
class AuthorizationException extends AppException
{
    public function httpStatus(): int
    {
        return 403;
    }
}
