<?php
declare(strict_types=1);

namespace App\Models;

final class Praticien extends Personne
{
    public function __construct(?int $id, string $nom, private ?string $specialite = null)
    {
        parent::__construct($id, $nom);
    }

    public static function fromArray(array $row): self
    {
        return new self(
            self::idOrNull($row['id'] ?? null),
            trim((string) ($row['nom'] ?? '')),
            self::nullIfEmpty($row['specialite'] ?? null)
        );
    }

    public function getSpecialite(): ?string
    {
        return $this->specialite;
    }

    public function getNomComplet(): string
    {
        return 'Dr ' . $this->nom;
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'nom' => $this->nom, 'specialite' => $this->specialite];
    }
}
