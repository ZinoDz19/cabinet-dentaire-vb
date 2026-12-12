<?php
$patientChoices = [];
foreach ($patients as $p) { $patientChoices[$p->getId()] = $p->getNom() . ' ' . $p->getPrenom(); }
$praticienChoices = [];
foreach ($praticiens as $p) { $praticienChoices[$p->getId()] = $p->getNomComplet() . ($p->getSpecialite() ? ' — ' . $p->getSpecialite() : ''); }
$durationChoices = [];
foreach ($durations as $d) { $durationChoices[$d] = $d . ' minutes'; }
?>
<div class="page-header">
    <h2><?= $id === null ? 'Nouveau rendez-vous' : 'Modifier le rendez-vous n°' . (int) $id ?></h2>
    <a class="btn btn-light" href="<?= e(url('rendez-vous/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
</div>
<?php if ($formError): ?>
    <div class="alert alert-error" role="alert"><span><?= e($formError) ?></span></div>
<?php endif; ?>
<form class="card" method="post" action="<?= e(url('rendez-vous/index.php?action=' . ($id === null ? 'store' : 'update'))) ?>"
      data-validate novalidate id="rdv-form" data-api="<?= e($apiUrl) ?>" data-exclude="<?= $id === null ? '' : (int) $id ?>">
    <?= csrf_field() ?>
    <?php if ($id !== null): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <div class="card-body form-grid">
        <?= form_select('patient_id', 'Patient', $patientChoices, $old, $errors, ['required' => true, 'phrase' => 'Le patient', 'placeholder' => '— Choisir un patient —']) ?>
        <?= form_select('praticien_id', 'Praticien', $praticienChoices, $old, $errors, ['required' => true, 'phrase' => 'Le praticien', 'placeholder' => '— Choisir un praticien —']) ?>
        <?= form_field('date', 'Date', $old, $errors, ['type' => 'date', 'required' => true, 'phrase' => 'La date', 'attrs' => ['data-type' => 'date']]) ?>
        <?= form_field('heure', 'Heure de début', $old, $errors, ['type' => 'time', 'required' => true, 'phrase' => 'L\'heure', 'attrs' => ['step' => 900, 'min' => $openTime, 'max' => $closeTime, 'data-type' => 'time']]) ?>
        <?= form_select('duree', 'Durée', $durationChoices, $old, $errors, ['required' => true, 'phrase' => 'La durée']) ?>
        <?= form_field('motif', 'Motif', $old, $errors, ['phrase' => 'Le motif', 'attrs' => ['maxlength' => 200, 'data-maxlength' => 200]]) ?>
        <div class="span-2"><p class="availability" id="availability" aria-live="polite">Choisissez un praticien, une date et une heure pour vérifier la disponibilité.</p>
            <p class="muted small">Le cabinet accepte les rendez-vous de <?= e($openTime) ?> à <?= e($closeTime) ?>.</p></div>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= e(url('rendez-vous/index.php')) ?>">Annuler</a>
        <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Enregistrer</button>
    </div>
</form>
