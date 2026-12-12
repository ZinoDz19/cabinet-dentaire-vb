<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Enums\StatutRendezVous;
use App\Exceptions\NotFoundException;
use App\Models\RendezVous;
use DateTimeImmutable;
use PDO;

/**
 * Repository des rendez-vous.
 * - Les méthodes CRUD travaillent avec le Model RendezVous.
 * - Les méthodes d'affichage (search, findDetail..., findByDay) renvoient des tableaux enrichis par des JOIN
 *   (nom du patient, du praticien, montant...) : c'est plus simple pour les listes que de charger 3 objets par ligne.
 */
final class RendezVousRepository extends AbstractRepository
{
    private const TABLE = 'rendez_vous';

    private const DETAIL_SELECT = "SELECT r.id, r.patient_id, r.praticien_id, r.date_rdv, r.date_fin, r.motif, r.statut,
            CONCAT(p.prenom, ' ', UPPER(p.nom)) AS patient_nom, pr.nom AS praticien_nom, pr.specialite,
            COALESCE((SELECT SUM(rs.tarif_applique) FROM rendez_vous_soins rs WHERE rs.rdv_id = r.id), 0) AS montant
        FROM rendez_vous r
        JOIN patients p    ON p.id  = r.patient_id
        JOIN praticiens pr ON pr.id = r.praticien_id";

    // ------------------------------------------------------------------ CRUD

    public function findById(int $id): ?RendezVous
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rendez_vous WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? RendezVous::fromArray($row) : null;
    }

    /** Verrouille la ligne du rendez-vous (transaction obligatoire) puis la renvoie. */
    public function findByIdForUpdate(int $id): ?RendezVous
    {
        $stmt = $this->pdo->prepare('SELECT * FROM rendez_vous WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? RendezVous::fromArray($row) : null;
    }

    /** @return list<RendezVous> */
    public function findAll(): array
    {
        $rows = $this->pdo->query('SELECT * FROM rendez_vous ORDER BY date_rdv DESC')->fetchAll();
        return array_map([RendezVous::class, 'fromArray'], $rows);
    }

    public function create(RendezVous $rdv): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO rendez_vous (patient_id, praticien_id, date_rdv, date_fin, motif, statut)
             VALUES (:patient_id, :praticien_id, :date_rdv, :date_fin, :motif, :statut)'
        );
        $stmt->execute([
            ':patient_id' => $rdv->getPatientId(), ':praticien_id' => $rdv->getPraticienId(),
            ':date_rdv' => $rdv->getDateRdv(), ':date_fin' => $rdv->getDateFin(),
            ':motif' => $rdv->getMotif(), ':statut' => $rdv->getStatut()->value,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $rdv->setId($id);
        return $id;
    }

    public function update(RendezVous $rdv): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE rendez_vous SET patient_id = :patient_id, praticien_id = :praticien_id, date_rdv = :date_rdv,
                    date_fin = :date_fin, motif = :motif WHERE id = :id'
        );
        $stmt->execute([
            ':patient_id' => $rdv->getPatientId(), ':praticien_id' => $rdv->getPraticienId(),
            ':date_rdv' => $rdv->getDateRdv(), ':date_fin' => $rdv->getDateFin(),
            ':motif' => $rdv->getMotif(), ':id' => $rdv->getId(),
        ]);
        return true;
    }

    public function updateStatut(int $id, StatutRendezVous $statut): void
    {
        $stmt = $this->pdo->prepare('UPDATE rendez_vous SET statut = :statut WHERE id = :id');
        $stmt->execute([':statut' => $statut->value, ':id' => $id]);
    }

    public function delete(int $id): bool
    {
        // Non utilisée par l'interface : on annule les rendez-vous, on ne les supprime pas (historique).
        return $this->deleteById(self::TABLE, $id, 'Suppression impossible.');
    }

    // ------------------------------------------------------------ Chevauchement

    /**
     * Un rendez-vous existant chevauche la plage [début, fin[ si : début_existant < fin ET fin_existant > début.
     * Les rendez-vous annulés sont ignorés. Deux rendez-vous "bout à bout" (09:30 fin / 09:30 début) ne se chevauchent pas.
     *
     * $lock = true ajoute FOR UPDATE : lecture verrouillante qui voit les dernières données validées
     * (à utiliser À L'INTÉRIEUR d'une transaction).
     */
    public function existsOverlap(int $praticienId, string $debut, string $fin, ?int $excludeId = null, bool $lock = false): bool
    {
        $sql = "SELECT id FROM rendez_vous
                WHERE praticien_id = :praticien_id AND statut <> 'annule'
                  AND date_rdv < :fin AND date_fin > :debut AND id <> :exclude
                LIMIT 1" . ($lock ? ' FOR UPDATE' : '');
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':praticien_id' => $praticienId, ':fin' => $fin, ':debut' => $debut, ':exclude' => $excludeId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    // ---------------------------------------------------------------- Listes

    /**
     * @param array{statut?:string,praticien_id?:int,patient_id?:int,date_from?:string,date_to?:string} $filters
     * @return list<array<string, mixed>>
     */
    public function search(array $filters, int $limit, int $offset, string $order = 'DESC'): array
    {
        $params = [];
        $where = $this->buildWhere($filters, $params);
        $order = $order === 'ASC' ? 'ASC' : 'DESC'; // liste blanche : jamais de valeur utilisateur dans ORDER BY
        $stmt = $this->pdo->prepare(self::DETAIL_SELECT . " {$where} ORDER BY r.date_rdv {$order} LIMIT :limit OFFSET :offset");
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @param array<string, mixed> $filters */
    public function count(array $filters): int
    {
        $params = [];
        $where = $this->buildWhere($filters, $params);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM rendez_vous r {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $params rempli par référence
     */
    private function buildWhere(array $filters, array &$params): string
    {
        $conditions = [];
        if (!empty($filters['statut'])) {
            $conditions[] = 'r.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['praticien_id'])) {
            $conditions[] = 'r.praticien_id = :praticien_id';
            $params[':praticien_id'] = (int) $filters['praticien_id'];
        }
        if (!empty($filters['patient_id'])) {
            $conditions[] = 'r.patient_id = :patient_id';
            $params[':patient_id'] = (int) $filters['patient_id'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'r.date_rdv >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'r.date_rdv < :date_to';
            $params[':date_to'] = (new DateTimeImmutable($filters['date_to']))->modify('+1 day')->format('Y-m-d 00:00:00');
        }
        return $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    }

    /** @return array<string, mixed>|null */
    public function findDetailById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(self::DETAIL_SELECT . ' WHERE r.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Rendez-vous d'une journée (agenda). Les annulés sont inclus (affichés en grisé).
     * @return list<array<string, mixed>>
     */
    public function findByDay(string $date, ?int $praticienId = null): array
    {
        $params = [':debut' => $date . ' 00:00:00', ':fin' => (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d 00:00:00')];
        $sql = self::DETAIL_SELECT . ' WHERE r.date_rdv >= :debut AND r.date_rdv < :fin';
        if ($praticienId !== null) {
            $sql .= ' AND r.praticien_id = :praticien_id';
            $params[':praticien_id'] = $praticienId;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY r.date_rdv ASC, pr.nom ASC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ------------------------------------------------------------------ Soins

    /** Soins d'un rendez-vous avec le tarif appliqué. @return list<array{soin_id:int,libelle:string,tarif_applique:string,tarif_actuel:string}> */
    public function findSoins(int $rdvId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT rs.soin_id, s.libelle, rs.tarif_applique, s.tarif AS tarif_actuel
             FROM rendez_vous_soins rs JOIN soins s ON s.id = rs.soin_id
             WHERE rs.rdv_id = :rdv ORDER BY s.libelle'
        );
        $stmt->execute([':rdv' => $rdvId]);
        return $stmt->fetchAll();
    }

    /**
     * Remplace l'ensemble des soins d'un rendez-vous (à appeler dans une transaction).
     * Le tarif courant du catalogue est copié dans tarif_applique.
     * @param list<int> $soinIds
     * @throws NotFoundException si un soin n'existe pas
     */
    public function replaceSoins(int $rdvId, array $soinIds): void
    {
        $delete = $this->pdo->prepare('DELETE FROM rendez_vous_soins WHERE rdv_id = :rdv');
        $delete->execute([':rdv' => $rdvId]);

        $insert = $this->pdo->prepare(
            'INSERT INTO rendez_vous_soins (rdv_id, soin_id, tarif_applique)
             SELECT :rdv, id, tarif FROM soins WHERE id = :soin'
        );
        foreach ($soinIds as $soinId) {
            $insert->execute([':rdv' => $rdvId, ':soin' => $soinId]);
            if ($insert->rowCount() === 0) {
                throw new NotFoundException("Le soin n°$soinId n'existe pas.");
            }
        }
    }

    /** Recopie les tarifs ACTUELS du catalogue dans tarif_applique (au passage à "réalisé"). */
    public function refreshTarifs(int $rdvId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE rendez_vous_soins rs JOIN soins s ON s.id = rs.soin_id
             SET rs.tarif_applique = s.tarif WHERE rs.rdv_id = :rdv'
        );
        $stmt->execute([':rdv' => $rdvId]);
    }

    public function getMontantTotal(int $rdvId): float
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(tarif_applique), 0) FROM rendez_vous_soins WHERE rdv_id = :rdv');
        $stmt->execute([':rdv' => $rdvId]);
        return (float) $stmt->fetchColumn();
    }
}
