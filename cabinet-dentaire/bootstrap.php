<?php
declare(strict_types=1);

/**
 * Initialisation commune à toutes les pages (principe DRY).
 * Ordre : constantes -> autoload -> helpers -> configuration -> erreurs -> session.
 */

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\ErrorHandler;
use App\Core\Session;

define('ROOT_PATH', __DIR__);
define('TEMPLATE_PATH', ROOT_PATH . '/templates');

require_once ROOT_PATH . '/src/Core/Autoloader.php';
Autoloader::register('App\\', ROOT_PATH . '/src');

require_once ROOT_PATH . '/src/Core/helpers.php';

Config::load(require ROOT_PATH . '/config/config.php');
Config::set('database', require ROOT_PATH . '/config/database.php');

date_default_timezone_set((string) Config::get('app.timezone', 'UTC'));
mb_internal_encoding('UTF-8');

ErrorHandler::register();

// En-têtes de sécurité : pas de script/style inline, pas d'iframe, pas de devinette de type MIME.
if (PHP_SAPI !== 'cli') {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

Session::start();
