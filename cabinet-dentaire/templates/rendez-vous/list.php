<div class="page-header">
    <div><h2>Rendez-vous</h2><p class="muted">Filtrez par statut, praticien ou période.</p></div>
    <?php if ($canCreate): ?>
        <a class="btn btn-primary" href="<?= e(url('rendez-vous/index.php?action=create')) ?>"><?= icon('plus', 18) ?> Nouveau rendez-vous</a>
    <?php endif; ?>
</div>
<section class="card">
    <form class="card-body filters" method="get" action="<?= e(url('rendez-vous/index.php')) ?>">
        <div class="form-group"><label class="form-label" for="statut">Statut</label>
            <select class="form-control" id="statut" name="statut">
                <option value="">Tous</option>
                <?php foreach (\App\Enums\StatutRendezVous::cases() as $s): ?>
                    <option value="<?= e($s->value) ?>"<?= $filters['statut'] === $s->value ? ' selected' : '' ?>><?= e($s->label()) ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php if ($praticiens): ?>
        <div class="form-group"><label class="form-label" for="praticien_id">Praticien</label>
            <select class="form-control" id="praticien_id" name="praticien_id">
                <option value="">Tous</option>
                <?php foreach ($praticiens as $p): ?>
                    <option value="<?= (int) $p->getId() ?>"<?= (int) $filters['praticien_id'] === $p->getId() ? ' selected' : '' ?>><?= e($p->getNomComplet()) ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="form-group"><label class="form-label" for="date_from">Du</label>
            <input class="form-control" type="date" id="date_from" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label" for="date_to">Au</label>
            <input class="form-control" type="date" id="date_to" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>"></div>
        <div class="form-group filter-actions">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a class="btn btn-light" href="<?= e(url('rendez-vous/index.php')) ?>">Réinitialiser</a>
        </div>
    </form>
    <?php if (!$rendezVous): ?>
        <p class="empty">Aucun rendez-vous ne correspond à ces critères.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Date et heure</th><th>Patient</th><th>Praticien</th><th>Motif</th><th>Statut</th><th class="text-right">Montant</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rendezVous as $r): ?>
                <tr>
                    <td><strong><?= e(fmt_date($r['date_rdv'])) ?></strong> <?= e(fmt_time($r['date_rdv'])) ?>–<?= e(fmt_time($r['date_fin'])) ?></td>
                    <td><?= e($r['patient_nom']) ?></td>
                    <td><?= e($r['praticien_nom']) ?></td>
                    <td><?= e($r['motif'] ?? '—') ?></td>
                    <td><?= statut_badge($r['statut']) ?></td>
                    <td class="text-right"><?= (float) $r['montant'] > 0 ? e(money($r['montant'])) : '—' ?></td>
                    <td class="text-right"><a class="btn btn-light btn-sm" href="<?= e(url('rendez-vous/index.php?action=show&id=' . (int) $r['id'])) ?>">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <?php require TEMPLATE_PATH . '/partials/pagination.php'; ?>
</section>
