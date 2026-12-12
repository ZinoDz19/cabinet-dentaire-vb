<div class="page-header">
    <div><h2>Liste des patients</h2><p class="muted">Recherchez par nom ou prénom.</p></div>
    <?php if ($canEdit): ?>
        <a class="btn btn-primary" href="<?= e(url('patients/index.php?action=create')) ?>"><?= icon('plus', 18) ?> Nouveau patient</a>
    <?php endif; ?>
</div>
<section class="card">
    <div class="card-body">
        <form class="search-form" method="get" action="<?= e(url('patients/index.php')) ?>" role="search">
            <div class="search-box">
                <?= icon('search', 18) ?>
                <input type="search" name="q" id="patient-search" value="<?= e($term) ?>" placeholder="Rechercher un patient…" autocomplete="off"
                       maxlength="100" data-endpoint="<?= e(url('patients/index.php')) ?>" aria-label="Rechercher un patient">
            </div>
            <button type="submit" class="btn btn-light">Rechercher</button>
        </form>
    </div>
    <div id="results" aria-live="polite"><?php require __DIR__ . '/_results.php'; ?></div>
</section>
