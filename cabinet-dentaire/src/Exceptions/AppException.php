<?php
declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/**
 * Classe mère de toutes nos exceptions métier.
 * Chaque sous-classe indique son code HTTP : c'est du polymorphisme (même méthode, résultat différent).
 */
class AppException extends Exception
{
    public function httpStatus(): int
    {
        return 400;
    }
}
