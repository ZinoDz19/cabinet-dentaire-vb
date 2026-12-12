<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Models\Utilisateur;
use App\Repositories\UtilisateurRepository;

/**
 * Logique d'authentification : vérification du mot de passe, session, limitation des tentatives.
 */
final class AuthService
{
    private const SESSION_USER_KEY = 'user_id';
    private const MAX_FAILURES = 5;
    private const LOCK_SECONDS = 300;

    /**
     * Hash factice : si l'e-mail n'existe pas, on vérifie quand même un mot de passe contre ce hash,
     * pour que le temps de réponse ne révèle pas si le compte existe.
     */
    private const DUMMY_HASH = '$2y$10$aFFqfmPK4kJpr.NlXAD2Xe0nVxyOyCJFoAqhNO45edmeIZFM2UzFC';

    private ?Utilisateur $currentUser = null;
    private bool $currentUserLoaded = false;

    public function __construct(private readonly UtilisateurRepository $utilisateurs)
    {
    }

    /** @throws AuthenticationException */
    public function attempt(string $email, string $password): Utilisateur
    {
        $this->assertNotLocked();

        $user = $this->utilisateurs->findByEmail($email);
        if ($user !== null) {
            $valid = $user->verifyPassword($password);
        } else {
            password_verify($password, self::DUMMY_HASH);
            $valid = false;
        }

        if (!$valid || $user === null) {
            $this->registerFailure();
            // Message volontairement identique dans les deux cas (e-mail inconnu / mot de passe faux).
            throw new AuthenticationException('E-mail ou mot de passe incorrect.');
        }

        Session::remove('login_failures');
        Session::remove('login_locked_until');
        Session::regenerate(); // nouvel identifiant de session après connexion : anti "session fixation"
        Session::set(self::SESSION_USER_KEY, $user->getId());

        // Si l'algorithme de hachage par défaut de PHP a évolué, on met le hash à jour de façon transparente.
        if (password_needs_rehash($user->getMotDePasseHash(), PASSWORD_DEFAULT)) {
            $this->utilisateurs->updatePasswordHash((int) $user->getId(), password_hash($password, PASSWORD_DEFAULT));
        }

        $this->currentUser = $user;
        $this->currentUserLoaded = true;
        return $user;
    }

    public function logout(): void
    {
        $this->currentUser = null;
        $this->currentUserLoaded = true;
        Session::destroy();
    }

    /** Recharge l'utilisateur depuis la base à chaque requête : un compte supprimé est déconnecté immédiatement. */
    public function currentUser(): ?Utilisateur
    {
        if ($this->currentUserLoaded) {
            return $this->currentUser;
        }
        $this->currentUserLoaded = true;
        $id = Session::get(self::SESSION_USER_KEY);
        if ($id === null) {
            return null;
        }
        $this->currentUser = $this->utilisateurs->findById((int) $id);
        if ($this->currentUser === null) {
            Session::remove(self::SESSION_USER_KEY);
        }
        return $this->currentUser;
    }

    private function assertNotLocked(): void
    {
        $until = (int) Session::get('login_locked_until', 0);
        if ($until > time()) {
            $minutes = (int) ceil(($until - time()) / 60);
            throw new AuthenticationException("Trop de tentatives échouées. Réessayez dans $minutes minute(s).");
        }
    }

    private function registerFailure(): void
    {
        $failures = (int) Session::get('login_failures', 0) + 1;
        if ($failures >= self::MAX_FAILURES) {
            Session::set('login_locked_until', time() + self::LOCK_SECONDS);
            $failures = 0;
        }
        Session::set('login_failures', $failures);
    }
}
