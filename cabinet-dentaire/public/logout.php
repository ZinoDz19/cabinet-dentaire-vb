<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

// La déconnexion modifie l'état de la session : elle n'est acceptée qu'en POST avec jeton CSRF.
// Un simple lien (GET) renvoie donc vers l'accueil au lieu de déconnecter.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . url('dashboard.php'));
    exit;
}

(new App\Controllers\AuthController())->handle('logout');
