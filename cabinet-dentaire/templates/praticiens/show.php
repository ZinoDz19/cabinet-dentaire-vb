<div class="page-header">
    <div><h2><?= e($praticien->getNomComplet()) ?></h2><p class="muted"><?= e($praticien->getSpecialite() ?? 'Spécialité non renseignée') ?></p></div>
    <?php if ($canEdit): ?>
    <div class="btn-group">
        <a class="btn btn-light" href="<?= e(url('praticiens/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
        <a class="btn btn-light" href="<?= e(url('praticiens/index.php?action=edit&id=' . (int) $praticien->getId())) ?>"><?= icon('edit', 18) ?> Modifier</a>
    </div>
    <?php endif; ?>
</div>
<section class="card">
    <div class="card-header"><h2>Rendez-vous</h2></div>
    <?php if (!$rendezVous): ?>
        <p class="empty">Aucun rendez-vous.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Date</th><th>Patient</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rendezVous as $r): ?>
                <tr>
                    <td><?= e(fmt_datetime($r['date_rdv'])) ?></td>
                    <td><?= e($r['patient_nom']) ?></td>
                    <td><?= e($r['motif'] ?? '—') ?></td>
                    <td><?= statut_badge($r['statut']) ?></td>
                    <td class="text-right"><a class="btn btn-light btn-sm" href="<?= e(url('rendez-vous/index.php?action=show&id=' . (int) $r['id'])) ?>">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
