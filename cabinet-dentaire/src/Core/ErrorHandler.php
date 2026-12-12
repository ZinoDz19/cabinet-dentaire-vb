<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use Throwable;

/**
 * Filet de sécurité : toute exception non attrapée (et toute erreur fatale) arrive ici.
 *
 * - Le détail technique est TOUJOURS journalisé côté serveur (error_log).
 * - Les messages des AppException sont écrits pour l'utilisateur (ex. « Connexion à la base de données
 *   impossible… ») : ils sont affichés tels quels.
 * - Toute autre erreur (TypeError, bug...) n'affiche qu'un message neutre, sauf si app.debug = true.
 * - Réponse JSON pour les appels AJAX / API, page HTML autonome (templates/errors/standalone.php) sinon.
 */
final class ErrorHandler
{
    private const TITLES = [
        400 => 'Requête invalide',
        401 => 'Authentification requise',
        403 => 'Accès refusé',
        404 => 'Page introuvable',
        409 => 'Action impossible',
        422 => 'Données invalides',
        500 => 'Erreur interne',
    ];

    private const GENERIC_MESSAGE = 'Une erreur interne est survenue. Veuillez réessayer plus tard.';

    public static function register(): void
    {
        $debug = self::isDebug();
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_exception_handler([self::class, 'handle']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /** Erreurs fatales (mémoire, erreur de compilation...) : elles ne passent pas par set_exception_handler. */
    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }
        self::handle(new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
    }

    public static function handle(Throwable $e): void
    {
        self::log($e);

        $debug = self::isDebug();
        $status = $e instanceof AppException ? $e->httpStatus() : 500;
        if ($status < 400 || $status > 599) {
            $status = 500;
        }
        // AppException : message prévu pour l'utilisateur. Autre exception : message neutre (sauf debug).
        $message = ($e instanceof AppException || $debug) ? $e->getMessage() : self::GENERIC_MESSAGE;
        $details = $debug ? self::details($e) : null;

        try {
            // On jette ce qui a été affiché à moitié pour ne pas mélanger avec la page d'erreur.
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $message . PHP_EOL . ($details !== null ? $details . PHP_EOL : ''));
                return;
            }
            if (!headers_sent()) {
                http_response_code($status);
            }
            if (self::wantsJson()) {
                self::renderJson($message, $details);
                return;
            }
            self::renderHtml($status, $message, $details);
        } catch (Throwable $inner) {
            // Dernier recours : le rendu lui-même a échoué. On reste minimal et sûr.
            error_log('[ErrorHandler] échec du rendu : ' . $inner->getMessage());
            echo 'Une erreur est survenue.';
        }
    }

    // ------------------------------------------------------------------ rendu

    private static function renderJson(string $message, ?string $details): void
    {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        // Même format que AbstractController::json() : {"error": "..."}
        $payload = ['error' => $message] + ($details !== null ? ['details' => $details] : []);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private static function renderHtml(int $status, string $message, ?string $details): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        $code = $status;
        $title = self::TITLES[$status] ?? 'Erreur';
        require TEMPLATE_PATH . '/errors/standalone.php';
    }

    // ------------------------------------------------------------------ utilitaires

    private static function isDebug(): bool
    {
        return (bool) Config::get('app.debug', false);
    }

    private static function wantsJson(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        return $ajax || str_contains($accept, 'application/json') || str_contains($path, '/api/');
    }

    private static function log(Throwable $e): void
    {
        $line = sprintf('[%s] %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine());
        $cause = $e->getPrevious();
        if ($cause !== null) {
            $line .= sprintf(' | Cause : [%s] %s in %s:%d', $cause::class, $cause->getMessage(), $cause->getFile(), $cause->getLine());
        }
        error_log($line);
    }

    private static function details(Throwable $e): string
    {
        $text = sprintf("%s\n%s:%d\n\n%s", $e::class, $e->getFile(), $e->getLine(), $e->getTraceAsString());
        if ($e->getPrevious() !== null) {
            $text .= sprintf("\n\nCause : [%s] %s", $e->getPrevious()::class, $e->getPrevious()->getMessage());
        }
        return $text;
    }
}
