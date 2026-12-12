<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Enveloppe autour de $_SESSION : démarrage sécurisé, messages flash, destruction propre.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
            return;
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

        ini_set('session.use_strict_mode', '1');   // refuse les identifiants de session inventés par l'attaquant
        ini_set('session.use_only_cookies', '1');  // jamais d'ID de session dans l'URL
        session_name((string) Config::get('session.name', 'CABINETSESSID'));
        session_set_cookie_params([
            'lifetime' => 0,          // cookie supprimé à la fermeture du navigateur
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,       // inaccessible depuis JavaScript (limite le vol par XSS)
            'samesite' => 'Lax',      // protection supplémentaire contre le CSRF
        ]);
        session_start();

        $timeout = (int) Config::get('session.idle_timeout', 7200);
        if (isset($_SESSION['_last_activity']) && time() - (int) $_SESSION['_last_activity'] > $timeout) {
            self::destroy();
            session_start();
        }
        $_SESSION['_last_activity'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Change l'identifiant de session (anti "session fixation"), à appeler après la connexion. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies') && PHP_SAPI !== 'cli') {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'domain'   => $p['domain'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /** Message affiché une seule fois à la prochaine page (type : success, error, info). */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type:string,message:string}> */
    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flashes;
    }
}
