<div class="page-header">
    <h2><?= $id === null ? 'Nouveau patient' : 'Modifier le patient' ?></h2>
    <a class="btn btn-light" href="<?= e(url('patients/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
</div>
<form class="card" method="post" action="<?= e(url('patients/index.php?action=' . ($id === null ? 'store' : 'update'))) ?>" data-validate novalidate>
    <?= csrf_field() ?>
    <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <div class="card-body form-grid">
        <?= form_field('nom', 'Nom', $old, $errors, ['required' => true, 'phrase' => 'Le nom', 'attrs' => ['maxlength' => 80, 'data-maxlength' => 80]]) ?>
        <?= form_field('prenom', 'Prénom', $old, $errors, ['required' => true, 'phrase' => 'Le prénom', 'attrs' => ['maxlength' => 80, 'data-maxlength' => 80]]) ?>
        <?= form_field('date_naissance', 'Date de naissance', $old, $errors, ['type' => 'date', 'phrase' => 'La date de naissance', 'attrs' => ['max' => date('Y-m-d'), 'data-type' => 'date', 'data-max' => 'today']]) ?>
        <?= form_field('telephone', 'Téléphone', $old, $errors, ['type' => 'tel', 'phrase' => 'Le téléphone', 'attrs' => ['maxlength' => 20, 'data-type' => 'phone']]) ?>
        <?= form_field('email', 'E-mail', $old, $errors, ['type' => 'email', 'phrase' => 'L\'e-mail', 'class' => 'span-2', 'attrs' => ['maxlength' => 120, 'data-type' => 'email']]) ?>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= e(url('patients/index.php')) ?>">Annuler</a>
        <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Enregistrer</button>
    </div>
</form>
