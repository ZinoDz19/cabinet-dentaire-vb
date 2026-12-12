<?php
declare(strict_types=1);

namespace App\Models;

final class Soin extends AbstractModel
{
    public function __construct(?int $id, private string $libelle, private float $tarif)
    {
        parent::__construct($id);
    }

    public static function fromArray(array $row): self
    {
        return new self(
            self::idOrNull($row['id'] ?? null),
            trim((string) ($row['libelle'] ?? '')),
            (float) str_replace(',', '.', (string) ($row['tarif'] ?? 0))
        );
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getTarif(): float
    {
        return $this->tarif;
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'libelle' => $this->libelle, 'tarif' => $this->tarif];
    }
}
