<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;
use DateTimeImmutable;

/**
 * Validation côté serveur (jamais se fier au JavaScript seul : il est contournable).
 * Style "fluent" : $v->required('nom', 'Le nom')->maxLength('nom', 80, 'Le nom');
 * Pour chaque champ, seule la PREMIÈRE erreur est conservée : appelez required() en premier.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @param array<string, mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, "$label est obligatoire.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->addError($field, "$label ne doit pas dépasser $max caractères.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && filter_var($v, FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "$label n'est pas une adresse e-mail valide.");
        }
        return $this;
    }

    public function phone(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && preg_match('/^\+?[0-9 .\-]{8,20}$/', $v) !== 1) {
            $this->addError($field, "$label n'est pas un numéro valide (8 à 20 chiffres).");
        }
        return $this;
    }

    /** Date au format AAAA-MM-JJ, avec bornes facultatives (même format). */
    public function date(string $field, string $label, ?string $min = null, ?string $max = null): self
    {
        $v = $this->value($field);
        if ($v === '') {
            return $this;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        if ($d === false || $d->format('Y-m-d') !== $v) {
            $this->addError($field, "$label n'est pas une date valide.");
        } elseif ($min !== null && $v < $min) {
            $this->addError($field, "$label est trop ancienne.");
        } elseif ($max !== null && $v > $max) {
            $this->addError($field, "$label ne peut pas être dans le futur.");
        }
        return $this;
    }

    public function time(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) !== 1) {
            $this->addError($field, "$label n'est pas une heure valide (HH:MM).");
        }
        return $this;
    }

    public function positiveInt(string $field, string $label): self
    {
        if (filter_var($this->value($field), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $this->addError($field, "$label est invalide.");
        }
        return $this;
    }

    /** Nombre décimal positif à 2 décimales maximum (la virgule est acceptée). */
    public function decimal(string $field, string $label, float $min = 0.0, float $max = 999999.99): self
    {
        $v = str_replace(',', '.', $this->value($field));
        if ($v === '') {
            return $this;
        }
        if (preg_match('/^\d+(\.\d{1,2})?$/', $v) !== 1) {
            $this->addError($field, "$label doit être un nombre (2 décimales maximum).");
        } elseif ((float) $v < $min || (float) $v > $max) {
            $this->addError($field, "$label doit être compris entre $min et $max.");
        }
        return $this;
    }

    /** @param list<string> $allowed */
    public function inArray(string $field, string $label, array $allowed): self
    {
        if (!in_array($this->value($field), $allowed, true)) {
            $this->addError($field, "$label est invalide.");
        }
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @throws ValidationException */
    public function throwIfFails(): void
    {
        if ($this->fails()) {
            throw new ValidationException($this->errors);
        }
    }
}
