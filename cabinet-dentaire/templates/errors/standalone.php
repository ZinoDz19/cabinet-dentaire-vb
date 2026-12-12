<?php
/** Page d'erreur autonome (sans session ni base de données) utilisée par ErrorHandler. */
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="auth-body">
<main class="auth-card error-card">
    <p class="error-code"><?= (int) $code ?></p>
    <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="muted"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php if (!empty($details)): ?>
        <details><summary>Détails techniques (mode debug)</summary><pre><?= htmlspecialchars($details, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre></details>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= htmlspecialchars(url('dashboard.php'), ENT_QUOTES, 'UTF-8') ?>">Retour à l'accueil</a>
</main>
</body>
</html>
