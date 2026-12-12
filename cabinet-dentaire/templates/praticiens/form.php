<div class="page-header">
    <h2><?= $id === null ? 'Nouveau praticien' : 'Modifier le praticien' ?></h2>
    <a class="btn btn-light" href="<?= e(url('praticiens/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
</div>
<form class="card" method="post" action="<?= e(url('praticiens/index.php?action=' . ($id === null ? 'store' : 'update'))) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <div class="card-body form-grid">
        <?= form_field('nom', 'Nom complet', $old, $errors, ['required' => true, 'phrase' => 'Le nom', 'attrs' => ['maxlength' => 80, 'data-maxlength' => 80]]) ?>
        <?= form_field('specialite', 'Spécialité', $old, $errors, ['phrase' => 'La spécialité', 'attrs' => ['maxlength' => 80, 'data-maxlength' => 80]]) ?>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= e(url('praticiens/index.php')) ?>">Annuler</a>
        <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Enregistrer</button>
    </div>
</form>
