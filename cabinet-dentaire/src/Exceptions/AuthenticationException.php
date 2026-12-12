<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Identifiants incorrects ou session absente. */
class AuthenticationException extends AppException
{
    public function httpStatus(): int
    {
        return 401;
    }
}
