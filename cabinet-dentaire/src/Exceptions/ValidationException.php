<?php
declare(strict_types=1);

namespace App\Exceptions;

/** Données invalides. Transporte la liste des erreurs, champ par champ. */
class ValidationException extends AppException
{
    /** @param array<string, string> $errors champ => message */
    public function __construct(private readonly array $errors, string $message = 'Les données saisies sont invalides.')
    {
        parent::__construct($message);
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function httpStatus(): int
    {
        return 422;
    }
}
