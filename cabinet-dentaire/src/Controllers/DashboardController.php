<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\RendezVousRepository;
use App\Repositories\StatistiqueRepository;
use DateTimeImmutable;

final class DashboardController extends AbstractController
{
    protected function routes(): array
    {
        return ['index' => ['handler' => 'actionIndex']];
    }

    protected function actionIndex(): void
    {
        $stats = new StatistiqueRepository($this->pdo);
        $scope = $this->praticienScope();
        $today = new DateTimeImmutable('today');
        [$from, $to] = StatistiqueRepository::monthRange($today);
        $statuts = $stats->countByStatut(null, null, $scope);

        $this->render('dashboard/index', [
            'pageTitle'   => 'Tableau de bord',
            'activeMenu'  => 'dashboard',
            'scripts'     => ['charts.js', 'stats.js'],
            'cards'       => [
                'patients'    => $stats->countPatients($scope),
                'praticiens'  => $this->user->isSecretaire() ? $stats->countPraticiens() : null,
                'rdv_jour'    => $stats->countRdvDuJour($today->format('Y-m-d'), $scope),
                'en_attente'  => $statuts['prevu'],
                'realises'    => $statuts['realise'],
                'ca_mois'     => $stats->chiffreAffaires($from, $to, $scope),
            ],
            'moisLabel'   => month_label($today->format('Y-m')),
            'rdvDuJour'   => (new RendezVousRepository($this->pdo))->findByDay($today->format('Y-m-d'), $scope),
            'apiUrl'      => url('api/stats.php?mois=all'),
        ]);
    }
}
