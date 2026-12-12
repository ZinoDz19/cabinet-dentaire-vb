<?php
declare(strict_types=1);

namespace App\Repositories;

use DateTimeImmutable;
use PDO;

/**
 * Requêtes d'agrégation (COUNT, SUM, GROUP BY) pour le dashboard et les statistiques.
 * Lecture seule : cette classe n'implémente donc pas l'interface CRUD.
 *
 * Convention des paramètres : $from (inclus) et $to (exclu) sont des dates/heures "AAAA-MM-JJ HH:MM:SS" ou null (= sans limite).
 * $praticienId = null signifie "tout le cabinet".
 */
final class StatistiqueRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Bornes [début, fin[ du mois contenant $date : utile pour tous les calculs "du mois".
     * Méthode statique : elle n'a besoin d'aucun état de l'objet.
     * @return array{0:string,1:string}
     */
    public static function monthRange(DateTimeImmutable $date): array
    {
        $first = $date->modify('first day of this month');
        return [$first->format('Y-m-d 00:00:00'), $first->modify('+1 month')->format('Y-m-d 00:00:00')];
    }

    public function countPatients(?int $praticienId = null): int
    {
        if ($praticienId === null) {
            return (int) $this->pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn();
        }
        $stmt = $this->pdo->prepare('SELECT COUNT(DISTINCT patient_id) FROM rendez_vous WHERE praticien_id = :p');
        $stmt->execute([':p' => $praticienId]);
        return (int) $stmt->fetchColumn();
    }

    public function countPraticiens(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM praticiens')->fetchColumn();
    }

    /** Rendez-vous non annulés d'une journée. */
    public function countRdvDuJour(string $date, ?int $praticienId = null): int
    {
        $params = [':debut' => $date . ' 00:00:00', ':fin' => (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d 00:00:00')];
        $sql = "SELECT COUNT(*) FROM rendez_vous r WHERE r.statut <> 'annule' AND r.date_rdv >= :debut AND r.date_rdv < :fin";
        if ($praticienId !== null) {
            $sql .= ' AND r.praticien_id = :p';
            $params[':p'] = $praticienId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Nombre de rendez-vous par statut. @return array{prevu:int,realise:int,annule:int} */
    public function countByStatut(?string $from = null, ?string $to = null, ?int $praticienId = null): array
    {
        $params = [];
        $filter = $this->filter($from, $to, $praticienId, $params);
        $stmt = $this->pdo->prepare("SELECT r.statut, COUNT(*) AS n FROM rendez_vous r WHERE 1 = 1 {$filter} GROUP BY r.statut");
        $stmt->execute($params);
        $result = ['prevu' => 0, 'realise' => 0, 'annule' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['statut']] = (int) $row['n'];
        }
        return $result;
    }

    /** Chiffre d'affaires = somme des tarifs appliqués des soins des rendez-vous RÉALISÉS. */
    public function chiffreAffaires(?string $from = null, ?string $to = null, ?int $praticienId = null): float
    {
        $params = [];
        $filter = $this->filter($from, $to, $praticienId, $params);
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(rs.tarif_applique), 0)
             FROM rendez_vous_soins rs JOIN rendez_vous r ON r.id = rs.rdv_id
             WHERE r.statut = 'realise' {$filter}"
        );
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }

    /**
     * Chiffre d'affaires des N derniers mois (mois courant inclus).
     * @return array<string, float> 'AAAA-MM' => montant (les mois sans activité valent 0)
     */
    public function chiffreAffairesParMois(int $nbMois, ?int $praticienId = null): array
    {
        $firstMonth = (new DateTimeImmutable('first day of this month'))->modify('-' . ($nbMois - 1) . ' months');
        $params = [':from' => $firstMonth->format('Y-m-d 00:00:00')];
        $sql = "SELECT DATE_FORMAT(r.date_rdv, '%Y-%m') AS mois, SUM(rs.tarif_applique) AS montant
                FROM rendez_vous_soins rs JOIN rendez_vous r ON r.id = rs.rdv_id
                WHERE r.statut = 'realise' AND r.date_rdv >= :from";
        if ($praticienId !== null) {
            $sql .= ' AND r.praticien_id = :p';
            $params[':p'] = $praticienId;
        }
        $stmt = $this->pdo->prepare($sql . ' GROUP BY mois');
        $stmt->execute($params);
        $found = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $result = [];
        for ($i = 0; $i < $nbMois; $i++) {
            $key = $firstMonth->modify("+$i months")->format('Y-m');
            $result[$key] = (float) ($found[$key] ?? 0);
        }
        return $result;
    }

    /** Patients les plus fréquents (rendez-vous non annulés). @return list<array{patient_nom:string,nb_rdv:int}> */
    public function topPatients(?string $from = null, ?string $to = null, ?int $praticienId = null, int $limit = 5): array
    {
        $params = [];
        $filter = $this->filter($from, $to, $praticienId, $params);
        $stmt = $this->pdo->prepare(
            "SELECT CONCAT(p.prenom, ' ', UPPER(p.nom)) AS patient_nom, COUNT(*) AS nb_rdv
             FROM rendez_vous r JOIN patients p ON p.id = r.patient_id
             WHERE r.statut <> 'annule' {$filter}
             GROUP BY p.id, p.prenom, p.nom
             ORDER BY nb_rdv DESC, p.nom ASC
             LIMIT :limit"
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map(static fn(array $r) => ['patient_nom' => $r['patient_nom'], 'nb_rdv' => (int) $r['nb_rdv']], $stmt->fetchAll());
    }

    /** Nombre de rendez-vous (non annulés) par praticien. @return list<array{praticien_nom:string,nb_rdv:int}> */
    public function rdvParPraticien(?string $from = null, ?string $to = null, ?int $praticienId = null): array
    {
        $params = [];
        $join = "r.praticien_id = pr.id AND r.statut <> 'annule'";
        if ($from !== null) {
            $join .= ' AND r.date_rdv >= :from';
            $params[':from'] = $from;
        }
        if ($to !== null) {
            $join .= ' AND r.date_rdv < :to';
            $params[':to'] = $to;
        }
        $where = '';
        if ($praticienId !== null) {
            $where = 'WHERE pr.id = :p';
            $params[':p'] = $praticienId;
        }
        $stmt = $this->pdo->prepare(
            "SELECT pr.nom AS praticien_nom, COUNT(r.id) AS nb_rdv
             FROM praticiens pr LEFT JOIN rendez_vous r ON {$join}
             {$where} GROUP BY pr.id, pr.nom ORDER BY nb_rdv DESC, pr.nom ASC"
        );
        $stmt->execute($params);
        return array_map(static fn(array $r) => ['praticien_nom' => $r['praticien_nom'], 'nb_rdv' => (int) $r['nb_rdv']], $stmt->fetchAll());
    }

    /**
     * Fragment SQL " AND ..." commun (alias de table "r" imposé).
     * Seuls des paramètres nommés sont ajoutés : aucune valeur n'est concaténée dans le SQL.
     * @param array<string, mixed> $params rempli par référence
     */
    private function filter(?string $from, ?string $to, ?int $praticienId, array &$params): string
    {
        $sql = '';
        if ($from !== null) {
            $sql .= ' AND r.date_rdv >= :from';
            $params[':from'] = $from;
        }
        if ($to !== null) {
            $sql .= ' AND r.date_rdv < :to';
            $params[':to'] = $to;
        }
        if ($praticienId !== null) {
            $sql .= ' AND r.praticien_id = :p';
            $params[':p'] = $praticienId;
        }
        return $sql;
    }
}
