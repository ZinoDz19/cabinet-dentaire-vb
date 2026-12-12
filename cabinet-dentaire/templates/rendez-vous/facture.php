<?php $rdv = $facture['rdv']; ?>
<div class="page-header no-print">
    <h2>Facture <?= e($facture['numero']) ?></h2>
    <div class="btn-group">
        <a class="btn btn-light" href="<?= e(url('rendez-vous/index.php?action=show&id=' . (int) $rdv['id'])) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
        <button type="button" class="btn btn-primary" data-print><?= icon('printer', 18) ?> Imprimer</button>
    </div>
</div>
<article class="card invoice">
    <header class="invoice-head">
        <div><h2><?= e(\App\Core\Config::get('app.name')) ?></h2><p class="muted">Cabinet dentaire</p></div>
        <div class="text-right"><p><strong>Facture <?= e($facture['numero']) ?></strong></p><p class="muted">Soins du <?= e(fmt_date($rdv['date_rdv'])) ?></p></div>
    </header>
    <div class="invoice-parties">
        <div><p class="muted">Patient</p><p><strong><?= e($patient?->getNomComplet() ?? $rdv['patient_nom']) ?></strong></p>
            <?php if ($patient?->getTelephone()): ?><p><?= e($patient->getTelephone()) ?></p><?php endif; ?></div>
        <div><p class="muted">Praticien</p><p><strong>Dr <?= e($rdv['praticien_nom']) ?></strong></p><p><?= e($rdv['specialite'] ?? '') ?></p></div>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Soin</th><th class="text-right">Montant</th></tr></thead>
        <tbody>
        <?php foreach ($facture['soins'] as $s): ?>
            <tr><td><?= e($s['libelle']) ?></td><td class="text-right"><?= e(money($s['tarif_applique'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$facture['soins']): ?><tr><td colspan="2" class="muted">Aucun soin facturé.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><th>Total à payer</th><th class="text-right"><?= e(money($facture['total'])) ?></th></tr></tfoot>
    </table></div>
</article>
<script src="<?= e(asset('js/print.js')) ?>"></script>
