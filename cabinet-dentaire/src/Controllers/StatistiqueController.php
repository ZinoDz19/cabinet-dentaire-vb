<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\PraticienRepository;
use App\Repositories\StatistiqueRepository;
use DateTimeImmutable;

final class StatistiqueController extends AbstractController
{
    protected function routes(): array
    {
        return [
            'index' => ['handler' => 'actionIndex'],
            'api'   => ['handler' => 'actionApi', 'json' => true],
        ];
    }

    protected function actionIndex(): void
    {
        $scope = $this->praticienScope();
        [$mois, $praticienId] = $this->readFilters($scope);

        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $key = (new DateTimeImmutable('first day of this month'))->modify("-$i months")->format('Y-m');
            $months[$key] = month_label($key);
        }

        $this->render('statistiques/index', [
            'pageTitle'   => 'Statistiques',
            'activeMenu'  => 'statistiques',
            'scripts'     => ['charts.js', 'stats.js'],
            'data'        => $this->collect($mois, $praticienId),
            'mois'        => $mois,
            'months'      => $months,
            'praticienId' => $praticienId,
            'praticiens'  => $scope === null ? (new PraticienRepository($this->pdo))->findAll() : [],
            'apiUrl'      => url('api/stats.php?' . http_build_query(['mois' => $mois, 'praticien_id' => $praticienId])),
        ]);
    }

    /** Mêmes données que la page, en JSON, pour dessiner les graphiques (fetch). */
    protected function actionApi(): void
    {
        [$mois, $praticienId] = $this->readFilters($this->praticienScope());
        $this->json($this->collect($mois, $praticienId));
    }

    /**
     * Lit et valide les filtres GET. Un praticien est TOUJOURS limité à lui-même, quel que soit le paramètre reçu.
     * @return array{0: string, 1: ?int} [mois ('all' ou 'AAAA-MM'), praticien_id]
     */
    private function readFilters(?int $scope): array
    {
        $mois = (string) ($_GET['mois'] ?? '');
        if ($mois !== 'all' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois) !== 1) {
            $mois = date('Y-m'); // valeur par défaut : mois courant
        }
        $praticienId = $scope ?? (filter_var($_GET['praticien_id'] ?? null, FILTER_VALIDATE_INT) ?: null);
        return [$mois, $praticienId];
    }

    /** @return array<string, mixed> */
    private function collect(string $mois, ?int $praticienId): array
    {
        $stats = new StatistiqueRepository($this->pdo);
        [$from, $to] = $mois === 'all' ? [null, null] : StatistiqueRepository::monthRange(new DateTimeImmutable($mois . '-01'));

        $monthly = [];
        foreach ($stats->chiffreAffairesParMois(6, $praticienId) as $key => $amount) {
            $monthly[] = ['mois' => $key, 'label' => month_label($key, true), 'montant' => $amount];
        }
        return [
            'periode'       => $mois === 'all' ? 'Toutes périodes' : month_label($mois),
            'statuts'       => $stats->countByStatut($from, $to, $praticienId),
            'ca_periode'    => $stats->chiffreAffaires($from, $to, $praticienId),
            'ca_mensuel'    => $monthly,
            'par_praticien' => $stats->rdvParPraticien($from, $to, $praticienId),
            'top_patients'  => $stats->topPatients($from, $to, $praticienId, 5),
        ];
    }
}
