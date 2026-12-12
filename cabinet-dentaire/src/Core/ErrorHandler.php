<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\DatabaseException;
use Throwable;

/**
 * Filet de sécurité : toute exception non attrapée arrive ici.
 * On journalise le détail (error_log) et on n'affiche à l'utilisateur qu'un message neutre.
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
    $cause = $e->getPrevious() !== null ? ' | Cause : ' . $e->getPrevious()->getMessage() : '';
    error_log(sprintf('[%s] %s in %s:%d%s', $e::class, $e->getMessage(), $e->getFile(), $e->getLine(), $cause));

    $debug = (bool) Config::get('app.debug', false);
    $message = $e instanceof DatabaseException
        ? $e->getMessage()
        : ($debug ? $e->getMessage() : 'Une erreur interne est survenue. Veuillez réessayer plus tard.');
    if ($debug && $cause !== '') {
        $message .= $cause;
    }
    // ... le reste de la méthode ne change pas
}
}
