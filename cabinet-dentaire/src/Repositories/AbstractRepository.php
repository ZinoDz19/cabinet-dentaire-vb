<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Exceptions\ConflictException;
use App\Interfaces\RepositoryInterface;
use PDO;
use PDOException;

/**
 * Base commune des repositories : détient l'objet PDO (visibilité protected = accessible aux classes filles)
 * et factorise la suppression sécurisée.
 */
abstract class AbstractRepository implements RepositoryInterface
{
    public function __construct(protected PDO $pdo)
    {
    }

    /**
     * Supprime une ligne par identifiant.
     * $table vient d'une constante de la classe fille (jamais de l'utilisateur) : pas de risque d'injection.
     * Une clé étrangère qui bloque (SQLSTATE 23000) est traduite en ConflictException lisible.
     */
    protected function deleteById(string $table, int $id, string $conflictMessage): bool
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM {$table} WHERE id = :id");
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new ConflictException($conflictMessage, 0, $e);
            }
            throw $e;
        }
    }
}
