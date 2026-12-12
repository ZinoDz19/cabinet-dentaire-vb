<div class="page-header">
    <div><h2><?= e($patient->getNomComplet()) ?></h2><p class="muted">Dossier patient n°<?= (int) $patient->getId() ?></p></div>
    <div class="btn-group">
        <a class="btn btn-light" href="<?= e(url('patients/index.php')) ?>"><?= icon('arrow-left', 18) ?> Retour</a>
        <?php if ($canEdit): ?>
            <a class="btn btn-light" href="<?= e(url('patients/index.php?action=edit&id=' . (int) $patient->getId())) ?>"><?= icon('edit', 18) ?> Modifier</a>
            <a class="btn btn-primary" href="<?= e(url('rendez-vous/index.php?action=create&patient_id=' . (int) $patient->getId())) ?>"><?= icon('plus', 18) ?> Nouveau rendez-vous</a>
        <?php endif; ?>
    </div>
</div>
<section class="card">
    <div class="card-header"><h2>Informations</h2></div>
    <dl class="detail-grid">
        <div><dt>Nom</dt><dd><?= e($patient->getNom()) ?></dd></div>
        <div><dt>Prénom</dt><dd><?= e($patient->getPrenom()) ?></dd></div>
        <div><dt>Date de naissance</dt><dd><?= e(fmt_date($patient->getDateNaissance())) ?><?= $patient->getAge() !== null ? ' (' . (int) $patient->getAge() . ' ans)' : '' ?></dd></div>
        <div><dt>Téléphone</dt><dd><?= e($patient->getTelephone() ?? '—') ?></dd></div>
        <div><dt>E-mail</dt><dd><?= e($patient->getEmail() ?? '—') ?></dd></div>
    </dl>
</section>
<section class="card">
    <div class="card-header"><h2>Historique des rendez-vous</h2></div>
    <?php if (!$rendezVous): ?>
        <p class="empty">Aucun rendez-vous.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Date</th><th>Praticien</th><th>Motif</th><th>Statut</th><th class="text-right">Montant</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rendezVous as $r): ?>
                <tr>
                    <td><?= e(fmt_datetime($r['date_rdv'])) ?></td>
                    <td><?= e($r['praticien_nom']) ?></td>
                    <td><?= e($r['motif'] ?? '—') ?></td>
                    <td><?= statut_badge($r['statut']) ?></td>
                    <td class="text-right"><?= e(money($r['montant'])) ?></td>
                    <td class="text-right"><a class="btn btn-light btn-sm" href="<?= e(url('rendez-vous/index.php?action=show&id=' . (int) $r['id'])) ?>">Ouvrir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
