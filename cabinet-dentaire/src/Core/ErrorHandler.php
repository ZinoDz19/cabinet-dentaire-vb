<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use Throwable;

/**
 * Filet de sécurité : toute exception non attrapée arrive ici.
 * Le détail est journalisé côté serveur ; aucune information sensible
 * n'est exposée au navigateur lorsque le mode debug est désactivé.
 */
final class ErrorHandler
{
    public static function register(): void
    {
        $debug = (bool) Config::get('app.debug', false);

        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_exception_handler([self::class, 'handle']);
    }

    public static function handle(Throwable $e): void
    {
        $cause = $e->getPrevious();
        $logMessage = sprintf(
            '[%s] %s in %s:%d',
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );

        if ($cause !== null) {
            $logMessage .= sprintf(
                ' | Cause : [%s] %s in %s:%d',
                $cause::class,
                $cause->getMessage(),
                $cause->getFile(),
                $cause->getLine()
            );
        }

        error_log($logMessage);

        $debug = (bool) Config::get('app.debug', false);
        $status = $e instanceof AppException ? $e->httpStatus() : 500;

        // Évite d'envoyer un code HTTP invalide depuis une exception métier.
        if ($status < 400 || $status > 599) {
            $status = 500;
        }

        $message = $debug
            ? $e->getMessage()
            : 'Une erreur interne est survenue. Veuillez réessayer plus tard.';

        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code($status);

            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            $isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
            $isJson = $isAjax || str_contains(strtolower($accept), 'application/json');

            if ($isJson) {
                header('Content-Type: application/json; charset=UTF-8');
                $payload = [
                    'success' => false,
                    'error' => $message,
                ];

                if ($debug) {
                    $payload['exception'] = $e::class;
                    $payload['file'] = $e->getFile();
                    $payload['line'] = $e->getLine();
                    $payload['trace'] = $e->getTraceAsString();
                }

                echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                return;
            }

            header('Content-Type: text/html; charset=UTF-8');
        }

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $message . PHP_EOL);
            if ($debug) {
                fwrite(STDERR, $e->getTraceAsString() . PHP_EOL);
            }
            return;
        }

        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Erreur</title>
</head>
<body>
    <main>
        <h1>Une erreur est survenue</h1>
        <p>' . $safeMessage . '</p>';

        if ($debug) {
            $safeDetails = htmlspecialchars(
                $e::class . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString(),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );
            echo '<details><summary>Détails techniques (mode debug)</summary><pre>' . $safeDetails . '</pre></details>';
        }

        echo '
    </main>
</body>
</html>';
    }
}
