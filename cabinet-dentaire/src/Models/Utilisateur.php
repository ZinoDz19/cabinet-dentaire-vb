<?php
declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;

final class Utilisateur extends Personne
{
    public function __construct(
        ?int $id,
        string $nom,
        private string $email,
        private string $motDePasseHash,
        private Role $role,
        private ?int $praticienId = null
    ) {
        parent::__construct($id, $nom);
    }

    public static function fromArray(array $row): self
    {
        return new self(
            self::idOrNull($row['id'] ?? null),
            trim((string) ($row['nom'] ?? '')),
            trim((string) $row['email']),
            (string) $row['mot_de_passe_hash'],
            Role::from((string) $row['role']),
            self::idOrNull($row['praticien_id'] ?? null)
        );
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getMotDePasseHash(): string
    {
        return $this->motDePasseHash;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function getPraticienId(): ?int
    {
        return $this->praticienId;
    }

    public function isSecretaire(): bool
    {
        return $this->role === Role::Secretaire;
    }

    public function isPraticien(): bool
    {
        return $this->role === Role::Praticien;
    }

    public function verifyPassword(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->motDePasseHash);
    }

    public function getNomComplet(): string
    {
        return $this->nom;
    }

    /** Le hash du mot de passe n'est volontairement JAMAIS exporté. */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'nom' => $this->nom, 'email' => $this->email,
            'role' => $this->role->value, 'praticien_id' => $this->praticienId,
        ];
    }
}
