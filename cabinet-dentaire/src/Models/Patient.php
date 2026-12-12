<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

final class Patient extends Personne
{
    public function __construct(
        ?int $id,
        string $nom,
        private string $prenom,
        private ?string $dateNaissance = null,
        private ?string $telephone = null,
        private ?string $email = null
    ) {
        parent::__construct($id, $nom);
    }

    /** Fabrique statique : construit un Patient depuis une ligne SQL ou un tableau de formulaire. */
    public static function fromArray(array $row): self
    {
        return new self(
            self::idOrNull($row['id'] ?? null),
            trim((string) ($row['nom'] ?? '')),
            trim((string) ($row['prenom'] ?? '')),
            self::nullIfEmpty($row['date_naissance'] ?? null),
            self::nullIfEmpty($row['telephone'] ?? null),
            self::nullIfEmpty($row['email'] ?? null)
        );
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function getDateNaissance(): ?string
    {
        return $this->dateNaissance;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getNomComplet(): string
    {
        return $this->prenom . ' ' . mb_strtoupper($this->nom);
    }

    public function getAge(): ?int
    {
        if ($this->dateNaissance === null) {
            return null;
        }
        return (new DateTimeImmutable($this->dateNaissance))->diff(new DateTimeImmutable('today'))->y;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'nom' => $this->nom, 'prenom' => $this->prenom,
            'date_naissance' => $this->dateNaissance, 'telephone' => $this->telephone, 'email' => $this->email,
        ];
    }
}
