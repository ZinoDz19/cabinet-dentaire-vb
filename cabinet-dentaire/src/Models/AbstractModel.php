<?php
declare(strict_types=1);

namespace App\Models;

use JsonSerializable;

/**
 * Classe abstraite : on ne peut pas faire "new AbstractModel()". Elle factorise ce qui est commun
 * à toutes les entités (identifiant, conversion en tableau/JSON).
 */
abstract class AbstractModel implements JsonSerializable
{
    public function __construct(protected ?int $id = null)
    {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** Appelé par le repository après un INSERT pour renseigner l'identifiant généré. */
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /** @return array<string, mixed> */
    abstract public function toArray(): array;

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** Transforme une chaîne vide (champ de formulaire non rempli) en NULL pour la base. */
    protected static function nullIfEmpty(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    protected static function idOrNull(mixed $value): ?int
    {
        return ($value === null || $value === '' || (int) $value === 0) ? null : (int) $value;
    }
}
