<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AuthorizationException;

/**
 * Protection CSRF (Cross-Site Request Forgery) par jeton de session.
 * Chaque formulaire POST contient le jeton ; un site pirate ne peut pas le deviner.
 */
final class Csrf
{
    public const FIELD = '_csrf';

    public static function token(): string
    {
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return (string) Session::get('_csrf_token');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(?string $token): bool
    {
        return $token !== null && $token !== '' && hash_equals(self::token(), $token); // comparaison à temps constant
    }

    /** @throws AuthorizationException */
    public static function verifyRequest(): void
    {
        $token = $_POST[self::FIELD] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::verify(is_string($token) ? $token : null)) {
            throw new AuthorizationException('Jeton de sécurité invalide ou expiré. Rechargez la page et réessayez.');
        }
    }
}
