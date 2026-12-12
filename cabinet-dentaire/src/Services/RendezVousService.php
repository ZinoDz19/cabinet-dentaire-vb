<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Validator;
use App\Enums\StatutRendezVous;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\RendezVous;
use App\Repositories\PatientRepository;
use App\Repositories\PraticienRepository;
use App\Repositories\RendezVousRepository;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Règles métier des rendez-vous.
 *
 * ANTI-CHEVAUCHEMENT (cohérent même avec des requêtes simultanées) :
 *   1. on ouvre une transaction ;
 *   2. on VERROUILLE la ligne du praticien (SELECT ... FOR UPDATE) : une 2e réservation pour le même praticien
 *      attend ici la fin de la 1re ;
 *   3. on vérifie le chevauchement (lecture verrouillante : on voit les données validées les plus récentes) ;
 *   4. on écrit, puis COMMIT (le verrou est libéré).
 * Ordre de verrouillage constant (praticien, puis rendez-vous) pour éviter les interblocages (deadlocks).
 */
final class RendezVousService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly RendezVousRepository $rendezVous,
        private readonly PraticienRepository $praticiens,
        private readonly PatientRepository $patients,
        private readonly FacturationService $facturation
    ) {
    }

    /**
     * @param array<string, mixed> $input données du formulaire
     * @throws ValidationException|ConflictException
     */
    public function create(array $input): int
    {
        $data = $this->normalize($input);
        return $this->transactional(function () use ($data): int {
            $this->praticiens->lockById($data['praticien_id']);
            $this->assertNoOverlap($data['praticien_id'], $data['start'], $data['end'], null);
            $rdv = new RendezVous(null, $data['patient_id'], $data['praticien_id'], $data['start'], $data['end'], $data['motif']);
            return $this->rendezVous->create($rdv);
        });
    }

    /** @param array<string, mixed> $input */
    public function update(int $id, array $input): void
    {
        $existing = $this->rendezVous->findById($id) ?? throw new NotFoundException('Rendez-vous introuvable.');
        $data = $this->normalize($input, $existing);

        $this->transactional(function () use ($id, $data): void {
            $this->praticiens->lockById($data['praticien_id']);
            $current = $this->rendezVous->findByIdForUpdate($id) ?? throw new NotFoundException('Rendez-vous introuvable.');
            $this->assertIsPrevu($current, 'modifié');
            $this->assertNoOverlap($data['praticien_id'], $data['start'], $data['end'], $id);
            $this->rendezVous->update(new RendezVous($id, $data['patient_id'], $data['praticien_id'], $data['start'], $data['end'], $data['motif'], $current->getStatut()));
        });
    }

    public function cancel(int $id): void
    {
        $this->transactional(function () use ($id): void {
            $rdv = $this->rendezVous->findByIdForUpdate($id) ?? throw new NotFoundException('Rendez-vous introuvable.');
            $this->assertIsPrevu($rdv, 'annulé');
            $this->rendezVous->updateStatut($id, StatutRendezVous::Annule);
        });
    }

    /** Passe à "réalisé" et fige les tarifs des soins (facture). Les deux écritures sont atomiques. */
    public function markRealise(int $id): void
    {
        $this->transactional(function () use ($id): void {
            $rdv = $this->rendezVous->findByIdForUpdate($id) ?? throw new NotFoundException('Rendez-vous introuvable.');
            $this->assertIsPrevu($rdv, 'marqué comme réalisé');
            if (Config::get('rdv.realise_only_after_start', true) && new DateTimeImmutable($rdv->getDateRdv()) > new DateTimeImmutable('now')) {
                throw new ConflictException('Ce rendez-vous n\'a pas encore commencé : il ne peut pas être marqué comme réalisé.');
            }
            $this->facturation->figerTarifs($id);
            $this->rendezVous->updateStatut($id, StatutRendezVous::Realise);
        });
    }

    /**
     * Remplace les soins associés au rendez-vous.
     * @param list<mixed> $soinIds
     */
    public function assignSoins(int $id, array $soinIds): void
    {
        $clean = [];
        foreach ($soinIds as $soinId) {
            $int = filter_var($soinId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($int === false) {
                throw new ValidationException(['soins' => 'Sélection de soins invalide.']);
            }
            $clean[$int] = $int; // la clé évite les doublons
        }
        $this->transactional(function () use ($id, $clean): void {
            $rdv = $this->rendezVous->findByIdForUpdate($id) ?? throw new NotFoundException('Rendez-vous introuvable.');
            $this->assertIsPrevu($rdv, 'modifié (soins)');
            $this->rendezVous->replaceSoins($id, array_values($clean));
        });
    }

    /**
     * Disponibilité d'un créneau (utilisée par l'API AJAX du formulaire). Ne modifie rien.
     * @param array<string, mixed> $input
     * @return array{available: bool, message: string, busy: list<array{debut: string, fin: string}>}
     */
    public function availability(array $input, ?int $excludeId = null): array
    {
        $existing = $excludeId !== null ? $this->rendezVous->findById($excludeId) : null;
        try {
            $data = $this->normalize($input, $existing);
        } catch (ValidationException $e) {
            $errors = $e->getErrors();
            return ['available' => false, 'message' => (string) reset($errors), 'busy' => []];
        }

        $busy = [];
        foreach ($this->rendezVous->findByDay(substr($data['start'], 0, 10), $data['praticien_id']) as $row) {
            if ($row['statut'] !== StatutRendezVous::Annule->value && (int) $row['id'] !== $excludeId) {
                $busy[] = ['debut' => substr((string) $row['date_rdv'], 11, 5), 'fin' => substr((string) $row['date_fin'], 11, 5)];
            }
        }
        $conflict = $this->rendezVous->existsOverlap($data['praticien_id'], $data['start'], $data['end'], $excludeId);
        return [
            'available' => !$conflict,
            'message'   => $conflict
                ? 'Créneau indisponible : ce praticien a déjà un rendez-vous qui chevauche cet horaire.'
                : 'Créneau disponible (' . substr($data['start'], 11, 5) . ' – ' . substr($data['end'], 11, 5) . ').',
            'busy'      => $busy,
        ];
    }

    // ----------------------------------------------------------------- interne

    /**
     * Valide et normalise les données du formulaire.
     * @param array<string, mixed> $input
     * @return array{patient_id:int, praticien_id:int, start:string, end:string, motif:?string}
     * @throws ValidationException
     */
    private function normalize(array $input, ?RendezVous $existing = null): array
    {
        $allowedDurations = array_map('strval', (array) Config::get('agenda.durations', [30]));
        if ($existing !== null) { // on tolère la durée actuelle même si la configuration a changé depuis
            $allowedDurations[] = (string) ((strtotime($existing->getDateFin()) - strtotime($existing->getDateRdv())) / 60);
        }

        $v = new Validator($input);
        $v->positiveInt('patient_id', 'Le patient')
          ->positiveInt('praticien_id', 'Le praticien')
          ->required('date', 'La date')->date('date', 'La date')
          ->required('heure', 'L\'heure')->time('heure', 'L\'heure')
          ->inArray('duree', 'La durée', $allowedDurations)
          ->maxLength('motif', 200, 'Le motif');
        $v->throwIfFails();

        $errors = [];
        $patientId = (int) $v->value('patient_id');
        $praticienId = (int) $v->value('praticien_id');
        if ($this->patients->findById($patientId) === null) {
            $errors['patient_id'] = 'Patient introuvable.';
        }
        if ($this->praticiens->findById($praticienId) === null) {
            $errors['praticien_id'] = 'Praticien introuvable.';
        }

        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $v->value('date') . ' ' . $v->value('heure'));
        if ($start === false) {
            throw new ValidationException(['date' => 'Date ou heure invalide.']);
        }
        $end = $start->modify('+' . (int) $v->value('duree') . ' minutes');

        $openDays = (array) Config::get('agenda.open_days', [0, 1, 2, 3, 4, 5, 6]);
        if (!in_array((int) $start->format('w'), $openDays, true)) {
            $errors['date'] = 'Le cabinet est fermé ce jour-là.';
        }
        $open = (string) Config::get('agenda.open_time', '08:00');
        $close = (string) Config::get('agenda.close_time', '18:00');
        if ($start->format('H:i') < $open || $end->format('H:i') > $close || $end->format('Y-m-d') !== $start->format('Y-m-d')) {
            $errors['heure'] = "Le rendez-vous doit se dérouler entre $open et $close.";
        }
        $startChanged = $existing === null || $existing->getDateRdv() !== $start->format('Y-m-d H:i:s');
        if ($startChanged && !Config::get('rdv.allow_past_creation', false) && $start < new DateTimeImmutable('now')) {
            $errors['heure'] ??= 'Impossible de planifier un rendez-vous dans le passé.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $motif = trim((string) ($input['motif'] ?? ''));
        return [
            'patient_id'   => $patientId,
            'praticien_id' => $praticienId,
            'start'        => $start->format('Y-m-d H:i:s'),
            'end'          => $end->format('Y-m-d H:i:s'),
            'motif'        => $motif === '' ? null : $motif,
        ];
    }

    private function assertNoOverlap(int $praticienId, string $start, string $end, ?int $excludeId): void
    {
        if ($this->rendezVous->existsOverlap($praticienId, $start, $end, $excludeId, true)) {
            throw new ConflictException('Ce praticien a déjà un rendez-vous qui chevauche ce créneau. Choisissez un autre horaire.');
        }
    }

    private function assertIsPrevu(RendezVous $rdv, string $action): void
    {
        if ($rdv->getStatut() !== StatutRendezVous::Prevu) {
            throw new ConflictException("Ce rendez-vous est déjà {$rdv->getStatut()->label()} : il ne peut plus être $action.");
        }
    }

    /** Exécute $callback dans une transaction : tout est validé (commit) ou tout est annulé (rollback). */
    private function transactional(callable $callback): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $callback();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
