<?php
declare(strict_types=1);

namespace App\Services;

use App\Enums\StatutRendezVous;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Repositories\RendezVousRepository;

/**
 * Facturation : montant total = somme des tarifs appliqués des soins du rendez-vous.
 */
final class FacturationService
{
    public function __construct(private readonly RendezVousRepository $rendezVous)
    {
    }

    public function montantTotal(int $rdvId): float
    {
        return $this->rendezVous->getMontantTotal($rdvId);
    }

    /** Fige les tarifs au moment de la réalisation (à appeler dans une transaction). */
    public function figerTarifs(int $rdvId): void
    {
        $this->rendezVous->refreshTarifs($rdvId);
    }

    /**
     * Données d'une facture imprimable.
     * @return array{rdv: array<string,mixed>, soins: list<array<string,mixed>>, total: float, numero: string}
     */
    public function getFacture(int $rdvId): array
    {
        $rdv = $this->rendezVous->findDetailById($rdvId);
        if ($rdv === null) {
            throw new NotFoundException('Rendez-vous introuvable.');
        }
        if ($rdv['statut'] !== StatutRendezVous::Realise->value) {
            throw new ConflictException('La facture n\'est disponible que pour un rendez-vous réalisé.');
        }
        return [
            'rdv'    => $rdv,
            'soins'  => $this->rendezVous->findSoins($rdvId),
            'total'  => $this->montantTotal($rdvId),
            'numero' => sprintf('F%s-%05d', date('Y', strtotime((string) $rdv['date_rdv'])), $rdvId),
        ];
    }
}
