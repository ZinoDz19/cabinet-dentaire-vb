<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\ConflictException;
use App\Models\Utilisateur;
use PDOException;

final class UtilisateurRepository extends AbstractRepository
{
    private const TABLE = 'utilisateurs';

    public function findById(int $id): ?Utilisateur
    {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    public function findByEmail(string $email): ?Utilisateur
    {
        $stmt = $this->pdo->prepare('SELECT * FROM utilisateurs WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ? Utilisateur::fromArray($row) : null;
    }

    /** @return list<Utilisateur> */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM utilisateurs ORDER BY nom')->fetchAll();
        return array_map([Utilisateur::class, 'fromArray'], $rows);
    }

    public function create(Utilisateur $utilisateur): int
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role, praticien_id)
                 VALUES (:nom, :email, :hash, :role, :praticien_id)'
            );
            $stmt->execute([
                ':nom' => $utilisateur->getNom(), ':email' => $utilisateur->getEmail(),
                ':hash' => $utilisateur->getMotDePasseHash(), ':role' => $utilisateur->getRole()->value,
                ':praticien_id' => $utilisateur->getPraticienId(),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ConflictException('Cette adresse e-mail est déjà utilisée ou la liaison au praticien est invalide.', 0, $e);
            }
            throw $e;
        }
        $id = (int) $this->pdo->lastInsertId();
        $utilisateur->setId($id);
        return $id;
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = $this->pdo->prepare('UPDATE utilisateurs SET mot_de_passe_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $hash, ':id' => $id]);
    }

    public function delete(int $id): bool
    {
        return $this->deleteById(self::TABLE, $id, 'Suppression impossible.');
    }
}
