<?php
declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

// Page d'accueil : dashboard.php redirige lui-même vers login.php si l'utilisateur n'est pas connecté.
header('Location: ' . url('dashboard.php'));
exit;
