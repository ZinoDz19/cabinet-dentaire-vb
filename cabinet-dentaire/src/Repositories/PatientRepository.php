<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Patient;

final class PatientRepository extends AbstractRepository
{
    private const TABLE = 'patients';

    // Le type de retour peut être plus précis que celui de l'interface (?Patient au lieu de ?AbstractModel) : covariance.
    public function findById(int $id): ?Patient
    {
        $stmt = $this->pdo->prepare('SELECT * FROM patients WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? Patient::fromArray($row) : null;
    }

    /** @return list<Patient> */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM patients ORDER BY nom, prenom')->fetchAll();
        return array_map([Patient::class, 'fromArray'], $rows);
    }

    /** Recherche par nom/prénom avec LIKE. @return list<Patient> */
    public function search(string $term, int $limit, int $offset): array
    {
        $params = [];
        $where = $this->buildSearchClause($term, $params);
        $sql = "SELECT * FROM patients {$where} ORDER BY nom, prenom LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Patient::class, 'fromArray'], $stmt->fetchAll());
    }

    public function count(string $term = ''): int
    {
        $params = [];
        $where = $this->buildSearchClause($term, $params);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM patients {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Construit la clause WHERE de recherche.
     * - Les caractères spéciaux de LIKE (% _ \) saisis par l'utilisateur sont échappés.
     * - Avec les vraies requêtes préparées, un même paramètre nommé ne peut pas être réutilisé :
     *   on utilise donc :t1, :t2, :t3.
     *
     * @param array<string, string> $params rempli par référence
     */
    private function buildSearchClause(string $term, array &$params): string
    {
        $term = trim($term);
        if ($term === '') {
            return '';
        }
        $like = '%' . addcslashes($term, '%_\\') . '%';
        $params = [':t1' => $like, ':t2' => $like, ':t3' => $like];
        return "WHERE nom LIKE :t1 OR prenom LIKE :t2 OR CONCAT(prenom, ' ', nom) LIKE :t3";
    }

    public function create(Patient $patient): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO patients (nom, prenom, date_naissance, telephone, email)
             VALUES (:nom, :prenom, :date_naissance, :telephone, :email)'
        );
        $stmt->execute([
            ':nom' => $patient->getNom(), ':prenom' => $patient->getPrenom(),
            ':date_naissance' => $patient->getDateNaissance(), ':telephone' => $patient->getTelephone(),
            ':email' => $patient->getEmail(),
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $patient->setId($id);
        return $id;
    }

    public function update(Patient $patient): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE patients SET nom = :nom, prenom = :prenom, date_naissance = :date_naissance,
                    telephone = :telephone, email = :email WHERE id = :id'
        );
        $stmt->execute([
            ':nom' => $patient->getNom(), ':prenom' => $patient->getPrenom(),
            ':date_naissance' => $patient->getDateNaissance(), ':telephone' => $patient->getTelephone(),
            ':email' => $patient->getEmail(), ':id' => $patient->getId(),
        ]);
        return true; // rowCount() vaut 0 si rien n'a changé : ce n'est pas une erreur
    }

    public function delete(int $id): bool
    {
        return $this->deleteById(self::TABLE, $id, 'Ce patient possède des rendez-vous : suppression impossible (l\'historique médical est conservé).');
    }
}
