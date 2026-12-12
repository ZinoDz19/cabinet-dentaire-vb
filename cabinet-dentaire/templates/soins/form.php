<div class="page-header">
    <h2><?= $id === null ? 'Nouveau soin' : 'Modifier le soin' ?></h2>
    <a class="btn btn-light" href="<?= e(url('soins/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
</div>
<form class="card" method="post" action="<?= e(url('soins/index.php?action=' . ($id === null ? 'store' : 'update'))) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <div class="card-body form-grid">
        <?= form_field('libelle', 'Libellé', $old, $errors, ['required' => true, 'phrase' => 'Le libellé', 'attrs' => ['maxlength' => 120, 'data-maxlength' => 120]]) ?>
        <?= form_field('tarif', 'Tarif (' . \App\Core\Config::get('app.currency') . ')', $old, $errors, ['required' => true, 'phrase' => 'Le tarif', 'attrs' => ['inputmode' => 'decimal', 'data-type' => 'decimal']]) ?>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= e(url('soins/index.php')) ?>">Annuler</a>
        <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Enregistrer</button>
    </div>
</form>
