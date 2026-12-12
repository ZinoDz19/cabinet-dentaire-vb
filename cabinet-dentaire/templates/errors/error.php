<section class="error-card card">
    <div class="card-body center">
        <p class="error-code"><?= (int) $code ?></p>
        <h2><?= e($pageTitle) ?></h2>
        <p class="muted"><?= e($message) ?></p>
        <a class="btn btn-primary" href="<?= e(url('dashboard.php')) ?>">Retour au tableau de bord</a>
    </div>
</section>
