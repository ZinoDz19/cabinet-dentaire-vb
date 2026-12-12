<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Paginator;
use App\Core\Session;
use App\Enums\Role;
use App\Enums\StatutRendezVous;
use App\Exceptions\AppException;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Repositories\PatientRepository;
use App\Repositories\PraticienRepository;
use App\Repositories\RendezVousRepository;
use App\Repositories\SoinRepository;
use App\Services\FacturationService;
use App\Services\RendezVousService;

final class RendezVousController extends AbstractController
{
    private RendezVousRepository $rendezVous;
    private PatientRepository $patients;
    private PraticienRepository $praticiens;
    private SoinRepository $soins;
    private FacturationService $facturation;
    private RendezVousService $service;

    public function __construct()
    {
        parent::__construct();
        $this->rendezVous = new RendezVousRepository($this->pdo);
        $this->patients = new PatientRepository($this->pdo);
        $this->praticiens = new PraticienRepository($this->pdo);
        $this->soins = new SoinRepository($this->pdo);
        $this->facturation = new FacturationService($this->rendezVous);
        $this->service = new RendezVousService($this->pdo, $this->rendezVous, $this->praticiens, $this->patients, $this->facturation);
    }

    protected function routes(): array
    {
        $secretaire = [Role::Secretaire];
        return [
            'index'          => ['handler' => 'actionIndex'],
            'show'           => ['handler' => 'actionShow'],
            'facture'        => ['handler' => 'actionFacture'],
            'create'         => ['handler' => 'actionCreate', 'roles' => $secretaire],
            'store'          => ['handler' => 'actionStore', 'roles' => $secretaire, 'post' => true],
            'edit'           => ['handler' => 'actionEdit', 'roles' => $secretaire],
            'update'         => ['handler' => 'actionUpdate', 'roles' => $secretaire, 'post' => true],
            'cancel'         => ['handler' => 'actionCancel', 'roles' => $secretaire, 'post' => true],
            // Le praticien peut marquer "réalisé" et saisir les soins de SES rendez-vous (contrôlé dans assertCanAccess).
            'realise'        => ['handler' => 'actionRealise', 'post' => true],
            'soins'          => ['handler' => 'actionSoins', 'post' => true],
            'disponibilite'  => ['handler' => 'actionDisponibilite', 'roles' => $secretaire, 'json' => true],
        ];
    }

    // --------------------------------------------------------------- consultation

    protected function actionIndex(): void
    {
        $scope = $this->praticienScope();
        $statut = (string) ($_GET['statut'] ?? '');
        $filters = [
            'statut'       => StatutRendezVous::tryFrom($statut)?->value,
            'praticien_id' => $scope ?? (filter_var($_GET['praticien_id'] ?? null, FILTER_VALIDATE_INT) ?: null),
            'date_from'    => $this->dateParam('date_from'),
            'date_to'      => $this->dateParam('date_to'),
        ];
        $pager = new Paginator($this->rendezVous->count($filters), (int) Config::get('pagination.per_page', 10), (int) ($_GET['page'] ?? 1));
        $this->render('rendez-vous/list', [
            'pageTitle'  => 'Rendez-vous',
            'activeMenu' => 'rendez-vous',
            'rendezVous' => $this->rendezVous->search($filters, $pager->perPage, $pager->offset()),
            'pager'      => $pager,
            'filters'    => $filters,
            'praticiens' => $scope === null ? $this->praticiens->findAll() : [],
            'canCreate'  => $this->user->isSecretaire(),
        ]);
    }

    protected function actionShow(): void
    {
        $id = $this->requireId($_GET);
        $rdv = $this->loadDetail($id);
        $this->assertCanAccess($rdv);

        $soinsRdv = $this->rendezVous->findSoins($id);
        $isPrevu = $rdv['statut'] === StatutRendezVous::Prevu->value;
        $this->render('rendez-vous/show', [
            'pageTitle'   => 'Rendez-vous n°' . $id,
            'activeMenu'  => 'rendez-vous',
            'scripts'     => [],
            'rdv'         => $rdv,
            'statut'      => StatutRendezVous::from($rdv['statut']),
            'soinsRdv'    => $soinsRdv,
            'selectedIds' => array_map(static fn(array $s) => (int) $s['soin_id'], $soinsRdv),
            'catalogue'   => $isPrevu ? $this->soins->findAll() : [],
            'total'       => $this->facturation->montantTotal($id),
            'isSecretaire' => $this->user->isSecretaire(),
        ]);
    }

    protected function actionFacture(): void
    {
        $id = $this->requireId($_GET);
        $this->assertCanAccess($this->loadDetail($id));
        $facture = $this->facturation->getFacture($id);
        $patient = $this->patients->findById((int) $facture['rdv']['patient_id']);
        $this->render('rendez-vous/facture', [
            'pageTitle'  => 'Facture ' . $facture['numero'],
            'activeMenu' => 'rendez-vous',
            'facture'    => $facture,
            'patient'    => $patient,
        ]);
    }

    // ------------------------------------------------------- création / modification

    protected function actionCreate(): void
    {
        $default = (string) Config::get('agenda.default_duration', 30);
        $this->renderForm([
            'patient_id'   => (string) (filter_var($_GET['patient_id'] ?? null, FILTER_VALIDATE_INT) ?: ''),
            'praticien_id' => (string) (filter_var($_GET['praticien_id'] ?? null, FILTER_VALIDATE_INT) ?: ''),
            'date'         => $this->dateParam('date') ?? date('Y-m-d'),
            'heure'        => '09:00',
            'duree'        => $default,
            'motif'        => '',
        ], [], null);
    }

    protected function actionStore(): void
    {
        try {
            $id = $this->service->create($_POST);
            Session::flash('success', 'Rendez-vous créé avec succès.');
            $this->redirect('rendez-vous/index.php?action=show&id=' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), null, 422);
        } catch (ConflictException $e) {
            $this->renderForm($_POST, [], null, 409, $e->getMessage());
        }
    }

    protected function actionEdit(): void
    {
        $id = $this->requireId($_GET);
        $rdv = $this->loadDetail($id);
        if ($rdv['statut'] !== StatutRendezVous::Prevu->value) {
            throw new ConflictException('Seul un rendez-vous prévu peut être modifié.');
        }
        $this->renderForm([
            'patient_id'   => (string) $rdv['patient_id'],
            'praticien_id' => (string) $rdv['praticien_id'],
            'date'         => substr((string) $rdv['date_rdv'], 0, 10),
            'heure'        => substr((string) $rdv['date_rdv'], 11, 5),
            'duree'        => (string) ((strtotime((string) $rdv['date_fin']) - strtotime((string) $rdv['date_rdv'])) / 60),
            'motif'        => (string) ($rdv['motif'] ?? ''),
        ], [], $id);
    }

    protected function actionUpdate(): void
    {
        $id = $this->requireId($_POST);
        $this->loadDetail($id);
        try {
            $this->service->update($id, $_POST);
            Session::flash('success', 'Rendez-vous modifié avec succès.');
            $this->redirect('rendez-vous/index.php?action=show&id=' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), $id, 422);
        } catch (ConflictException $e) {
            $this->renderForm($_POST, [], $id, 409, $e->getMessage());
        }
    }

    // ------------------------------------------------------------ changements d'état

    protected function actionCancel(): void
    {
        $id = $this->requireId($_POST);
        $this->loadDetail($id);
        $this->runAndRedirect($id, fn() => $this->service->cancel($id), 'Rendez-vous annulé.');
    }

    protected function actionRealise(): void
    {
        $id = $this->requireId($_POST);
        $this->assertCanAccess($this->loadDetail($id));
        $this->runAndRedirect($id, fn() => $this->service->markRealise($id), 'Rendez-vous marqué comme réalisé. Les tarifs sont figés.');
    }

    protected function actionSoins(): void
    {
        $id = $this->requireId($_POST);
        $this->assertCanAccess($this->loadDetail($id));
        $selected = $_POST['soins'] ?? [];
        $this->runAndRedirect($id, fn() => $this->service->assignSoins($id, is_array($selected) ? $selected : []), 'Soins enregistrés.');
    }

    /** Exécute une action métier, affiche le résultat en message flash puis revient à la fiche du rendez-vous. */
    private function runAndRedirect(int $id, callable $action, string $successMessage): never
    {
        try {
            $action();
            Session::flash('success', $successMessage);
        } catch (AppException $e) { // conflit (déjà réalisé...), validation, soin inexistant...
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('rendez-vous/index.php?action=show&id=' . $id);
    }

    // ------------------------------------------------------------------ API (JSON)

    /** Vérifie la disponibilité d'un créneau sans rien modifier (appelé par rdv-form.js). */
    protected function actionDisponibilite(): void
    {
        $exclude = filter_var($_GET['exclude_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $this->json($this->service->availability($_GET, $exclude));
    }

    // ------------------------------------------------------------------ utilitaires

    /** @return array<string, mixed> */
    private function loadDetail(int $id): array
    {
        return $this->rendezVous->findDetailById($id) ?? throw new NotFoundException('Rendez-vous introuvable.');
    }

    /** @param array<string, mixed> $rdv */
    private function assertCanAccess(array $rdv): void
    {
        $this->assertOwnsPraticien((int) $rdv['praticien_id']);
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function renderForm(array $old, array $errors, ?int $id, int $status = 200, ?string $formError = null): void
    {
        $durations = array_map('intval', (array) Config::get('agenda.durations', [30]));
        $current = (int) ($old['duree'] ?? 0);
        if ($current > 0 && !in_array($current, $durations, true)) {
            $durations[] = $current;
            sort($durations);
        }
        $this->render('rendez-vous/form', [
            'pageTitle'  => $id === null ? 'Nouveau rendez-vous' : 'Modifier le rendez-vous',
            'activeMenu' => 'rendez-vous',
            'scripts'    => ['validation.js', 'rdv-form.js'],
            'old'        => $old,
            'errors'     => $errors,
            'formError'  => $formError,
            'id'         => $id,
            'patients'   => $this->patients->findAll(),
            'praticiens' => $this->praticiens->findAll(),
            'durations'  => $durations,
            'openTime'   => Config::get('agenda.open_time'),
            'closeTime'  => Config::get('agenda.close_time'),
            'apiUrl'     => url('api/disponibilite.php'),
        ], $status);
    }
}
