<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Praticien;

final class PraticienRepository extends AbstractRepository
{
    private const TABLE = 'praticiens';

    public function findById(int $id): ?Praticien
    {
        $stmt = $this->pdo->prepare('SELECT * FROM praticiens WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Praticien::fromArray($row) : null;
    }

    /** @return list<Praticien> */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM praticiens ORDER BY nom')->fetchAll();
        return array_map([Praticien::class, 'fromArray'], $rows);
    }

    /**
     * Verrouille la ligne du praticien jusqu'à la fin de la transaction en cours (SELECT ... FOR UPDATE).
     * Sert à sérialiser les réservations concurrentes d'un même praticien.
     */
    public function lockById(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM praticiens WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(Praticien $praticien): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO praticiens (nom, specialite) VALUES (:nom, :specialite)');
        $stmt->execute([':nom' => $praticien->getNom(), ':specialite' => $praticien->getSpecialite()]);
        $id = (int) $this->pdo->lastInsertId();
        $praticien->setId($id);
        return $id;
    }

    public function update(Praticien $praticien): bool
    {
        $stmt = $this->pdo->prepare('UPDATE praticiens SET nom = :nom, specialite = :specialite WHERE id = :id');
        $stmt->execute([':nom' => $praticien->getNom(), ':specialite' => $praticien->getSpecialite(), ':id' => $praticien->getId()]);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById(self::TABLE, $id, 'Ce praticien a des rendez-vous ou un compte utilisateur : suppression impossible.');
    }
}
