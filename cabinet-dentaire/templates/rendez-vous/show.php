<?php $isPrevu = $statut === \App\Enums\StatutRendezVous::Prevu; $id = (int) $rdv['id']; ?>
<div class="page-header">
    <div><h2>Rendez-vous n°<?= $id ?> <?= statut_badge($rdv['statut']) ?></h2>
        <p class="muted"><?= e(fmt_date_long(new DateTimeImmutable($rdv['date_rdv']))) ?>, de <?= e(fmt_time($rdv['date_rdv'])) ?> à <?= e(fmt_time($rdv['date_fin'])) ?></p></div>
    <div class="btn-group">
        <a class="btn btn-light" href="<?= e(url('rendez-vous/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
        <?php if ($isPrevu && $isSecretaire): ?>
            <a class="btn btn-light" href="<?= e(url('rendez-vous/index.php?action=edit&id=' . $id)) ?>"><?= icon('edit', 18) ?> Modifier</a>
        <?php endif; ?>
        <?php if ($statut === \App\Enums\StatutRendezVous::Realise): ?>
            <a class="btn btn-primary" href="<?= e(url('rendez-vous/index.php?action=facture&id=' . $id)) ?>"><?= icon('file-text', 18) ?> Facture</a>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <div class="card-header"><h2>Informations</h2></div>
    <dl class="detail-grid">
        <div><dt>Patient</dt><dd><a href="<?= e(url('patients/index.php?action=show&id=' . (int) $rdv['patient_id'])) ?>"><?= e($rdv['patient_nom']) ?></a></dd></div>
        <div><dt>Praticien</dt><dd>Dr <?= e($rdv['praticien_nom']) ?> <span class="muted">(<?= e($rdv['specialite'] ?? '—') ?>)</span></dd></div>
        <div><dt>Motif</dt><dd><?= e($rdv['motif'] ?? '—') ?></dd></div>
        <div><dt>Montant total</dt><dd><strong><?= e(money($total)) ?></strong></dd></div>
    </dl>
    <?php if ($isPrevu): ?>
    <div class="card-footer">
        <form method="post" action="<?= e(url('rendez-vous/index.php?action=realise')) ?>" data-confirm="Marquer ce rendez-vous comme réalisé ? Les tarifs des soins seront figés.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-success"><?= icon('check', 18) ?> Marquer comme réalisé</button>
        </form>
        <?php if ($isSecretaire): ?>
        <form method="post" action="<?= e(url('rendez-vous/index.php?action=cancel')) ?>" data-confirm="Annuler ce rendez-vous ? Cette action est définitive.">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-danger"><?= icon('x', 18) ?> Annuler le rendez-vous</button>
        </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-header"><h2>Soins</h2><span class="muted">Total : <strong><?= e(money($total)) ?></strong></span></div>
    <?php if ($isPrevu): ?>
        <form method="post" action="<?= e(url('rendez-vous/index.php?action=soins')) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <div class="card-body soin-grid">
                <?php foreach ($catalogue as $s): ?>
                    <label class="soin-option">
                        <input type="checkbox" name="soins[]" value="<?= (int) $s->getId() ?>"<?= in_array($s->getId(), $selectedIds, true) ? ' checked' : '' ?>>
                        <span><?= e($s->getLibelle()) ?></span>
                        <strong><?= e(money($s->getTarif())) ?></strong>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="card-footer"><button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Enregistrer les soins</button></div>
        </form>
    <?php elseif (!$soinsRdv): ?>
        <p class="empty">Aucun soin enregistré pour ce rendez-vous.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Soin</th><th class="text-right">Tarif appliqué</th></tr></thead>
            <tbody>
            <?php foreach ($soinsRdv as $s): ?>
                <tr><td><?= e($s['libelle']) ?></td><td class="text-right"><?= e(money($s['tarif_applique'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th>Total</th><th class="text-right"><?= e(money($total)) ?></th></tr></tfoot>
        </table></div>
    <?php endif; ?>
</section>
