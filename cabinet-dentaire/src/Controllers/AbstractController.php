<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Enums\Role;
use App\Exceptions\AppException;
use App\Exceptions\AuthorizationException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Utilisateur;
use App\Repositories\UtilisateurRepository;
use App\Services\AuthService;
use PDO;

/**
 * Classe mère de tous les contrôleurs. Chaque contrôleur déclare sa table de routes (routes())
 * et handle() fait le travail commun : authentification, autorisation par rôle, CSRF, gestion des erreurs.
 */
abstract class AbstractController
{
    protected PDO $pdo;
    protected AuthService $auth;
    protected ?Utilisateur $user = null;
    private bool $jsonRoute = false;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->auth = new AuthService(new UtilisateurRepository($this->pdo));
    }

    /**
     * Table des routes : action => [handler, roles?, post?, public?, json?].
     * - roles  : liste de Role autorisés (absent = tout utilisateur connecté)
     * - post   : exige la méthode POST + un jeton CSRF valide
     * - public : accessible sans être connecté
     * - json   : répond en JSON (erreurs comprises)
     *
     * @return array<string, array{handler: string, roles?: list<Role>, post?: bool, public?: bool, json?: bool}>
     */
    abstract protected function routes(): array;

    /** Point d'entrée appelé par les pages de public/. */
    public function handle(?string $forcedAction = null): void
    {
        $action = $forcedAction ?? (string) ($_GET['action'] ?? 'index');
        $route = $this->routes()[$action] ?? null;
        $this->jsonRoute = (bool) ($route['json'] ?? false);

        try {
            if ($route === null) {
                throw new NotFoundException('Page introuvable.');
            }
            $this->user = $this->auth->currentUser();

            if (!($route['public'] ?? false)) {
                if ($this->user === null) {
                    $this->denyAnonymous();
                    return;
                }
                if (isset($route['roles']) && !in_array($this->user->getRole(), $route['roles'], true)) {
                    throw new AuthorizationException('Votre rôle ne vous permet pas d\'accéder à cette page.');
                }
            }
            if ($route['post'] ?? false) {
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                    throw new NotFoundException('Page introuvable.');
                }
                Csrf::verifyRequest();
            }
            $this->{$route['handler']}(); // le nom vient de NOTRE table de routes, jamais de l'utilisateur
        } catch (AppException $e) {
            $this->handleAppException($e);
        }
    }

    // ------------------------------------------------------------------ erreurs

    private function denyAnonymous(): void
    {
        if ($this->jsonRoute) {
            $this->json(['error' => 'Authentification requise.'], 401);
            return;
        }
        $this->redirect('login.php');
    }

    private function handleAppException(AppException $e): void
    {
        $status = $e->httpStatus();
        if ($this->jsonRoute) {
            $this->json(['error' => $e->getMessage()] + ($e instanceof ValidationException ? ['errors' => $e->getErrors()] : []), $status);
            return;
        }
        $titles = [401 => 'Authentification requise', 403 => 'Accès refusé', 404 => 'Page introuvable', 409 => 'Action impossible', 422 => 'Données invalides'];
        $this->render('errors/error', [
            'pageTitle' => $titles[$status] ?? 'Erreur',
            'code'      => $status,
            'message'   => $e->getMessage(),
        ], $status, $this->user !== null ? 'app' : 'auth');
    }

    // ------------------------------------------------------------------ réponses

    /**
     * Les noms de paramètres/variables locales ci-dessous ($view, $viewData, $status, $layout, $user, $flashes,
     * $layoutName) sont RÉSERVÉS : une clé de $viewData portant le même nom serait ignorée par extract(EXTR_SKIP).
     *
     * @param array<string, mixed> $viewData
     */
    protected function render(string $view, array $viewData = [], int $status = 200, string $layout = 'app'): void
    {
        http_response_code($status);
        $user = $this->user;
        $flashes = Session::pullFlashes();
        $layoutName = $layout;
        extract($viewData, EXTR_SKIP); // chaque clé du tableau devient une variable utilisable dans le template
        require TEMPLATE_PATH . '/header.php';
        require TEMPLATE_PATH . '/' . $view . '.php';
        require TEMPLATE_PATH . '/footer.php';
    }

    /** Affiche uniquement un fragment HTML (réponses AJAX). @param array<string, mixed> $viewData */
    protected function renderPartial(string $view, array $viewData = []): void
    {
        $user = $this->user;
        extract($viewData, EXTR_SKIP);
        require TEMPLATE_PATH . '/' . $view . '.php';
    }

    /** @param array<string, mixed> $payload */
    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    // ------------------------------------------------------------------ utilitaires

    /** Lit un identifiant entier strictement positif, sinon 404. @param array<string, mixed> $source */
    protected function requireId(array $source, string $key = 'id'): int
    {
        $id = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new NotFoundException('Ressource introuvable.');
        }
        return $id;
    }

    /**
     * Périmètre de données : pour un praticien, l'identifiant de SA fiche (on filtre tout dessus) ;
     * pour la secrétaire, null (= tout le cabinet).
     */
    protected function praticienScope(): ?int
    {
        if ($this->user === null || !$this->user->isPraticien()) {
            return null;
        }
        return $this->user->getPraticienId() ?? throw new AuthorizationException('Compte praticien non lié à une fiche praticien.');
    }

    /** Un praticien ne peut agir que sur ses propres rendez-vous. */
    protected function assertOwnsPraticien(int $praticienId): void
    {
        $scope = $this->praticienScope();
        if ($scope !== null && $scope !== $praticienId) {
            throw new AuthorizationException('Cette ressource ne vous appartient pas.');
        }
    }

    /** Dates GET "AAAA-MM-JJ" valides, sinon null. */
    protected function dateParam(string $key): ?string
    {
        $value = $_GET[$key] ?? '';
        if (!is_string($value)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($d !== false && $d->format('Y-m-d') === $value) ? $value : null;
    }
}
