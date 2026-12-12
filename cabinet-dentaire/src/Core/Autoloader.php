<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Chargement automatique des classes SANS Composer.
 *
 * Principe (norme PSR-4 simplifiée) : le namespace App\Models\Patient correspond au fichier
 * src/Models/Patient.php. PHP appelle notre fonction dès qu'il rencontre une classe inconnue.
 */
final class Autoloader
{
    public static function register(string $namespacePrefix, string $baseDirectory): void
    {
        spl_autoload_register(static function (string $class) use ($namespacePrefix, $baseDirectory): void {
            if (!str_starts_with($class, $namespacePrefix)) {
                return; // cette classe n'est pas à nous
            }
            $relativeClass = substr($class, strlen($namespacePrefix));
            $file = $baseDirectory . '/' . str_replace('\\', '/', $relativeClass) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
