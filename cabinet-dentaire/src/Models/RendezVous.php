<?php
declare(strict_types=1);

namespace App\Models;

use App\Enums\StatutRendezVous;

final class RendezVous extends AbstractModel
{
    /** Les dates sont des chaînes au format MySQL "AAAA-MM-JJ HH:MM:SS". */
    public function __construct(
        ?int $id,
        private int $patientId,
        private int $praticienId,
        private string $dateRdv,
        private string $dateFin,
        private ?string $motif = null,
        private StatutRendezVous $statut = StatutRendezVous::Prevu
    ) {
        parent::__construct($id);
    }

    public static function fromArray(array $row): self
    {
        return new self(
            self::idOrNull($row['id'] ?? null),
            (int) $row['patient_id'],
            (int) $row['praticien_id'],
            (string) $row['date_rdv'],
            (string) $row['date_fin'],
            self::nullIfEmpty($row['motif'] ?? null),
            StatutRendezVous::from((string) ($row['statut'] ?? 'prevu'))
        );
    }

    public function getPatientId(): int
    {
        return $this->patientId;
    }

    public function getPraticienId(): int
    {
        return $this->praticienId;
    }

    public function getDateRdv(): string
    {
        return $this->dateRdv;
    }

    public function getDateFin(): string
    {
        return $this->dateFin;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function getStatut(): StatutRendezVous
    {
        return $this->statut;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'patient_id' => $this->patientId, 'praticien_id' => $this->praticienId,
            'date_rdv' => $this->dateRdv, 'date_fin' => $this->dateFin, 'motif' => $this->motif,
            'statut' => $this->statut->value,
        ];
    }
}
