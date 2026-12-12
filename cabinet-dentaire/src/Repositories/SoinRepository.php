<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Soin;

final class SoinRepository extends AbstractRepository
{
    private const TABLE = 'soins';

    public function findById(int $id): ?Soin
    {
        $stmt = $this->pdo->prepare('SELECT * FROM soins WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Soin::fromArray($row) : null;
    }

    /** @return list<Soin> */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM soins ORDER BY libelle')->fetchAll();
        return array_map([Soin::class, 'fromArray'], $rows);
    }

    public function create(Soin $soin): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO soins (libelle, tarif) VALUES (:libelle, :tarif)');
        $stmt->execute([':libelle' => $soin->getLibelle(), ':tarif' => $soin->getTarif()]);
        $id = (int) $this->pdo->lastInsertId();
        $soin->setId($id);
        return $id;
    }

    public function update(Soin $soin): bool
    {
        $stmt = $this->pdo->prepare('UPDATE soins SET libelle = :libelle, tarif = :tarif WHERE id = :id');
        $stmt->execute([':libelle' => $soin->getLibelle(), ':tarif' => $soin->getTarif(), ':id' => $soin->getId()]);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->deleteById(self::TABLE, $id, 'Ce soin est utilisé dans des rendez-vous : suppression impossible.');
    }
}
