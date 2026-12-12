<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\PraticienRepository;
use App\Repositories\RendezVousRepository;
use DateTimeImmutable;

final class AgendaController extends AbstractController
{
    protected function routes(): array
    {
        return ['index' => ['handler' => 'actionIndex']];
    }

    /** Agenda d'une journée, filtrable par praticien (un praticien ne voit que le sien). */
    protected function actionIndex(): void
    {
        $scope = $this->praticienScope();
        $dateString = $this->dateParam('date') ?? date('Y-m-d');
        $date = new DateTimeImmutable($dateString);
        $praticienId = $scope ?? (filter_var($_GET['praticien_id'] ?? null, FILTER_VALIDATE_INT) ?: null);

        $this->render('agenda/index', [
            'pageTitle'   => 'Agenda',
            'activeMenu'  => 'agenda',
            'date'        => $date,
            'dateString'  => $dateString,
            'prev'        => $date->modify('-1 day')->format('Y-m-d'),
            'next'        => $date->modify('+1 day')->format('Y-m-d'),
            'isToday'     => $dateString === date('Y-m-d'),
            'praticienId' => $praticienId,
            'praticiens'  => $scope === null ? (new PraticienRepository($this->pdo))->findAll() : [],
            'rendezVous'  => (new RendezVousRepository($this->pdo))->findByDay($dateString, $praticienId),
            'canCreate'   => $this->user->isSecretaire(),
        ]);
    }
}
