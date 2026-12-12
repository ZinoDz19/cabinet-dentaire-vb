<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;
use App\Enums\Role;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Patient;
use App\Repositories\PatientRepository;
use App\Repositories\RendezVousRepository;

final class PatientController extends AbstractController
{
    private PatientRepository $patients;
    private RendezVousRepository $rendezVous;

    public function __construct()
    {
        parent::__construct();
        $this->patients = new PatientRepository($this->pdo);
        $this->rendezVous = new RendezVousRepository($this->pdo);
    }

    protected function routes(): array
    {
        $secretaire = [Role::Secretaire];
        return [
            'index'  => ['handler' => 'actionIndex'],
            'show'   => ['handler' => 'actionShow'],
            'create' => ['handler' => 'actionCreate', 'roles' => $secretaire],
            'store'  => ['handler' => 'actionStore', 'roles' => $secretaire, 'post' => true],
            'edit'   => ['handler' => 'actionEdit', 'roles' => $secretaire],
            'update' => ['handler' => 'actionUpdate', 'roles' => $secretaire, 'post' => true],
            'delete' => ['handler' => 'actionDelete', 'roles' => $secretaire, 'post' => true],
        ];
    }

    /** Liste + recherche LIKE + pagination. Avec ?partial=1 (AJAX), renvoie seulement le tableau. */
    protected function actionIndex(): void
    {
        $term = trim((string) ($_GET['q'] ?? ''));
        $pager = new Paginator($this->patients->count($term), (int) Config::get('pagination.per_page', 10), (int) ($_GET['page'] ?? 1));
        $data = [
            'patients' => $this->patients->search($term, $pager->perPage, $pager->offset()),
            'pager'    => $pager,
            'term'     => $term,
            'canEdit'  => $this->user->isSecretaire(),
        ];
        if (($_GET['partial'] ?? '') === '1') {
            $this->renderPartial('patients/_results', $data);
            return;
        }
        $this->render('patients/list', $data + ['pageTitle' => 'Patients', 'activeMenu' => 'patients', 'scripts' => ['live-search.js']]);
    }

    protected function actionShow(): void
    {
        $id = $this->requireId($_GET);
        $patient = $this->patients->findById($id) ?? throw new NotFoundException('Patient introuvable.');
        // Un praticien ne voit que ses propres rendez-vous avec ce patient.
        $filters = ['patient_id' => $id, 'praticien_id' => $this->praticienScope()];
        $this->render('patients/show', [
            'pageTitle'  => $patient->getNomComplet(),
            'activeMenu' => 'patients',
            'patient'    => $patient,
            'rendezVous' => $this->rendezVous->search($filters, 50, 0),
            'canEdit'    => $this->user->isSecretaire(),
        ]);
    }

    protected function actionCreate(): void
    {
        $this->renderForm(['nom' => '', 'prenom' => '', 'date_naissance' => '', 'telephone' => '', 'email' => ''], [], null);
    }

    protected function actionStore(): void
    {
        try {
            $this->validate($_POST);
            $id = $this->patients->create(Patient::fromArray($_POST + ['id' => null]));
            Session::flash('success', 'Patient ajouté avec succès.');
            $this->redirect('patients/index.php?action=show&id=' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), null, 422);
        }
    }

    protected function actionEdit(): void
    {
        $id = $this->requireId($_GET);
        $patient = $this->patients->findById($id) ?? throw new NotFoundException('Patient introuvable.');
        $this->renderForm($patient->toArray(), [], $id);
    }

    protected function actionUpdate(): void
    {
        $id = $this->requireId($_POST);
        $this->patients->findById($id) ?? throw new NotFoundException('Patient introuvable.');
        try {
            $this->validate($_POST);
            $this->patients->update(Patient::fromArray(['id' => $id] + $_POST));
            Session::flash('success', 'Patient modifié avec succès.');
            $this->redirect('patients/index.php?action=show&id=' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), $id, 422);
        }
    }

    protected function actionDelete(): void
    {
        $id = $this->requireId($_POST);
        $this->patients->findById($id) ?? throw new NotFoundException('Patient introuvable.');
        try {
            $this->patients->delete($id);
            Session::flash('success', 'Patient supprimé.');
        } catch (ConflictException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('patients/index.php');
    }

    /** @param array<string, mixed> $input */
    private function validate(array $input): void
    {
        (new Validator($input))
            ->required('nom', 'Le nom')->maxLength('nom', 80, 'Le nom')
            ->required('prenom', 'Le prénom')->maxLength('prenom', 80, 'Le prénom')
            ->date('date_naissance', 'La date de naissance', '1900-01-01', date('Y-m-d'))
            ->phone('telephone', 'Le téléphone')
            ->email('email', 'L\'e-mail')->maxLength('email', 120, 'L\'e-mail')
            ->throwIfFails();
    }

    /**
     * @param array<string, mixed> $old valeurs à afficher dans le formulaire
     * @param array<string, string> $errors
     */
    private function renderForm(array $old, array $errors, ?int $id, int $status = 200): void
    {
        $this->render('patients/form', [
            'pageTitle'  => $id === null ? 'Nouveau patient' : 'Modifier le patient',
            'activeMenu' => 'patients',
            'scripts'    => ['validation.js'],
            'old'        => $old,
            'errors'     => $errors,
            'id'         => $id,
        ], $status);
    }
}
