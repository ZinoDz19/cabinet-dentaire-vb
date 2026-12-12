<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Validator;
use App\Exceptions\AuthenticationException;

final class AuthController extends AbstractController
{
    protected function routes(): array
    {
        return [
            'login'  => ['handler' => 'actionLogin', 'public' => true],
            'logout' => ['handler' => 'actionLogout', 'post' => true],
        ];
    }

    /** GET : affiche le formulaire. POST : vérifie les identifiants. */
    protected function actionLogin(): void
    {
        if ($this->user !== null) {
            $this->redirect('dashboard.php');
        }

        $email = '';
        $error = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Csrf::verifyRequest();
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            $validator = new Validator($_POST);
            $validator->required('email', 'L\'e-mail')->email('email', 'L\'e-mail')->maxLength('email', 120, 'L\'e-mail');
            if ($validator->fails() || $password === '') {
                $error = 'Veuillez saisir un e-mail valide et votre mot de passe.';
            } else {
                try {
                    $this->auth->attempt($email, $password);
                    $this->redirect('dashboard.php');
                } catch (AuthenticationException $e) {
                    $error = $e->getMessage();
                }
            }
        }
        $this->render('auth/login', ['pageTitle' => 'Connexion', 'email' => $email, 'error' => $error], $error ? 401 : 200, 'auth');
    }

    protected function actionLogout(): void
    {
        $this->auth->logout();
        header('Location: ' . url('login.php?logout=1'));
        exit;
    }
}
