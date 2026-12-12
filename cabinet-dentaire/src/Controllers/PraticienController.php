<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Enums\Role;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Praticien;
use App\Repositories\PraticienRepository;
use App\Repositories\RendezVousRepository;

final class PraticienController extends AbstractController
{
    private PraticienRepository $praticiens;
    private RendezVousRepository $rendezVous;

    public function __construct()
    {
        parent::__construct();
        $this->praticiens = new PraticienRepository($this->pdo);
        $this->rendezVous = new RendezVousRepository($this->pdo);
    }

    protected function routes(): array
    {
        $secretaire = [Role::Secretaire];
        return [
            'index'  => ['handler' => 'actionIndex', 'roles' => $secretaire],
            'show'   => ['handler' => 'actionShow'], // le praticien consulte SA fiche (contrôlé dans actionShow)
            'create' => ['handler' => 'actionCreate', 'roles' => $secretaire],
            'store'  => ['handler' => 'actionStore', 'roles' => $secretaire, 'post' => true],
            'edit'   => ['handler' => 'actionEdit', 'roles' => $secretaire],
            'update' => ['handler' => 'actionUpdate', 'roles' => $secretaire, 'post' => true],
            'delete' => ['handler' => 'actionDelete', 'roles' => $secretaire, 'post' => true],
        ];
    }

    protected function actionIndex(): void
    {
        $this->render('praticiens/list', [
            'pageTitle'  => 'Praticiens',
            'activeMenu' => 'praticiens',
            'praticiens' => $this->praticiens->findAll(),
        ]);
    }

    protected function actionShow(): void
    {
        $id = $this->requireId($_GET);
        $this->assertOwnsPraticien($id);
        $praticien = $this->praticiens->findById($id) ?? throw new NotFoundException('Praticien introuvable.');
        $this->render('praticiens/show', [
            'pageTitle'  => $praticien->getNomComplet(),
            'activeMenu' => 'praticiens',
            'praticien'  => $praticien,
            'rendezVous' => $this->rendezVous->search(['praticien_id' => $id], 50, 0),
            'canEdit'    => $this->user->isSecretaire(),
        ]);
    }

    protected function actionCreate(): void
    {
        $this->renderForm(['nom' => '', 'specialite' => ''], [], null);
    }

    protected function actionStore(): void
    {
        try {
            $this->validate($_POST);
            $id = $this->praticiens->create(Praticien::fromArray($_POST + ['id' => null]));
            Session::flash('success', 'Praticien ajouté avec succès.');
            $this->redirect('praticiens/index.php?action=show&id=' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), null, 422);
        }
    }

    protected function actionEdit(): void
    {
        $id = $this->requireId($_GET);
        $praticien = $this->praticiens->findById($id) ?? throw new NotFoundException('Praticien introuvable.');
        $this->renderForm($praticien->toArray(), [], $id);
    }

    protected function actionUpdate(): void
    {
        $id = $this->requireId($_POST);
        $this->praticiens->findById($id) ?? throw new NotFoundException('Praticien introuvable.');
        try {
            $this->validate($_POST);
            $this->praticiens->update(Praticien::fromArray(['id' => $id] + $_POST));
            Session::flash('success', 'Praticien modifié avec succès.');
            $this->redirect('praticiens/index.php?action=show&id=' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), $id, 422);
        }
    }

    protected function actionDelete(): void
    {
        $id = $this->requireId($_POST);
        $this->praticiens->findById($id) ?? throw new NotFoundException('Praticien introuvable.');
        try {
            $this->praticiens->delete($id);
            Session::flash('success', 'Praticien supprimé.');
        } catch (ConflictException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('praticiens/index.php');
    }

    /** @param array<string, mixed> $input */
    private function validate(array $input): void
    {
        (new Validator($input))
            ->required('nom', 'Le nom')->maxLength('nom', 80, 'Le nom')
            ->maxLength('specialite', 80, 'La spécialité')
            ->throwIfFails();
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function renderForm(array $old, array $errors, ?int $id, int $status = 200): void
    {
        $this->render('praticiens/form', [
            'pageTitle'  => $id === null ? 'Nouveau praticien' : 'Modifier le praticien',
            'activeMenu' => 'praticiens',
            'scripts'    => ['validation.js'],
            'old'        => $old,
            'errors'     => $errors,
            'id'         => $id,
        ], $status);
    }
}
