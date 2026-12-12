<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Enums\Role;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Soin;
use App\Repositories\SoinRepository;

final class SoinController extends AbstractController
{
    private SoinRepository $soins;

    public function __construct()
    {
        parent::__construct();
        $this->soins = new SoinRepository($this->pdo);
    }

    protected function routes(): array
    {
        $secretaire = [Role::Secretaire];
        return [
            'index'  => ['handler' => 'actionIndex'], // le praticien peut consulter le catalogue
            'create' => ['handler' => 'actionCreate', 'roles' => $secretaire],
            'store'  => ['handler' => 'actionStore', 'roles' => $secretaire, 'post' => true],
            'edit'   => ['handler' => 'actionEdit', 'roles' => $secretaire],
            'update' => ['handler' => 'actionUpdate', 'roles' => $secretaire, 'post' => true],
            'delete' => ['handler' => 'actionDelete', 'roles' => $secretaire, 'post' => true],
        ];
    }

    protected function actionIndex(): void
    {
        $this->render('soins/list', [
            'pageTitle'  => 'Soins et tarifs',
            'activeMenu' => 'soins',
            'soins'      => $this->soins->findAll(),
            'canEdit'    => $this->user->isSecretaire(),
        ]);
    }

    protected function actionCreate(): void
    {
        $this->renderForm(['libelle' => '', 'tarif' => ''], [], null);
    }

    protected function actionStore(): void
    {
        try {
            $this->validate($_POST);
            $this->soins->create(Soin::fromArray($_POST + ['id' => null]));
            Session::flash('success', 'Soin ajouté avec succès.');
            $this->redirect('soins/index.php');
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), null, 422);
        }
    }

    protected function actionEdit(): void
    {
        $id = $this->requireId($_GET);
        $soin = $this->soins->findById($id) ?? throw new NotFoundException('Soin introuvable.');
        $this->renderForm($soin->toArray(), [], $id);
    }

    protected function actionUpdate(): void
    {
        $id = $this->requireId($_POST);
        $this->soins->findById($id) ?? throw new NotFoundException('Soin introuvable.');
        try {
            $this->validate($_POST);
            $this->soins->update(Soin::fromArray(['id' => $id] + $_POST));
            Session::flash('success', 'Soin modifié. Les rendez-vous déjà réalisés conservent leur ancien tarif.');
            $this->redirect('soins/index.php');
        } catch (ValidationException $e) {
            $this->renderForm($_POST, $e->getErrors(), $id, 422);
        }
    }

    protected function actionDelete(): void
    {
        $id = $this->requireId($_POST);
        $this->soins->findById($id) ?? throw new NotFoundException('Soin introuvable.');
        try {
            $this->soins->delete($id);
            Session::flash('success', 'Soin supprimé.');
        } catch (ConflictException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('soins/index.php');
    }

    /** @param array<string, mixed> $input */
    private function validate(array $input): void
    {
        (new Validator($input))
            ->required('libelle', 'Le libellé')->maxLength('libelle', 120, 'Le libellé')
            ->required('tarif', 'Le tarif')->decimal('tarif', 'Le tarif')
            ->throwIfFails();
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, string> $errors
     */
    private function renderForm(array $old, array $errors, ?int $id, int $status = 200): void
    {
        $this->render('soins/form', [
            'pageTitle'  => $id === null ? 'Nouveau soin' : 'Modifier le soin',
            'activeMenu' => 'soins',
            'scripts'    => ['validation.js'],
            'old'        => $old,
            'errors'     => $errors,
            'id'         => $id,
        ], $status);
    }
}
