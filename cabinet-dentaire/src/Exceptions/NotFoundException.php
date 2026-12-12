<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Ressource inexistante. */
class NotFoundException extends AppException
{
    public function httpStatus(): int
    {
        return 404;
    }
}
