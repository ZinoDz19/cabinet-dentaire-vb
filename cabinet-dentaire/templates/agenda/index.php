<div class="page-header">
    <div><h2><?= e(ucfirst(fmt_date_long($date))) ?></h2><p class="muted"><?= count($rendezVous) ?> rendez-vous<?= $isToday ? ' (aujourd\'hui)' : '' ?></p></div>
    <?php if ($canCreate): ?>
        <a class="btn btn-primary" href="<?= e(url('rendez-vous/index.php?action=create&date=' . $dateString . ($praticienId ? '&praticien_id=' . (int) $praticienId : ''))) ?>"><?= icon('plus', 18) ?> Nouveau rendez-vous</a>
    <?php endif; ?>
</div>
<section class="card">
    <div class="card-body agenda-toolbar">
        <div class="btn-group">
            <a class="btn btn-light" href="<?= e(url_with(['date' => $prev])) ?>" aria-label="Jour précédent">‹</a>
            <a class="btn btn-light" href="<?= e(url_with(['date' => null])) ?>">Aujourd'hui</a>
            <a class="btn btn-light" href="<?= e(url_with(['date' => $next])) ?>" aria-label="Jour suivant">›</a>
        </div>
        <form method="get" action="<?= e(url('agenda/index.php')) ?>" class="inline-filters">
            <input class="form-control" type="date" name="date" value="<?= e($dateString) ?>" data-autosubmit aria-label="Date">
            <?php if ($praticiens): ?>
                <select class="form-control" name="praticien_id" data-autosubmit aria-label="Praticien">
                    <option value="">Tous les praticiens</option>
                    <?php foreach ($praticiens as $p): ?>
                        <option value="<?= (int) $p->getId() ?>"<?= (int) $praticienId === $p->getId() ? ' selected' : '' ?>><?= e($p->getNomComplet()) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <noscript><button class="btn btn-light" type="submit">Afficher</button></noscript>
        </form>
    </div>
    <?php if (!$rendezVous): ?>
        <p class="empty">Aucun rendez-vous ce jour-là.</p>
    <?php else: ?>
        <ul class="agenda-list">
            <?php foreach ($rendezVous as $r): ?>
                <li class="agenda-item status-<?= e($r['statut']) ?>">
                    <div class="agenda-time"><strong><?= e(fmt_time($r['date_rdv'])) ?></strong><span><?= e(fmt_time($r['date_fin'])) ?></span></div>
                    <div class="agenda-body">
                        <p class="agenda-patient"><?= e($r['patient_nom']) ?></p>
                        <p class="muted"><?= e($r['motif'] ?? 'Sans motif') ?><?= $praticiens ? ' · Dr ' . e($r['praticien_nom']) : '' ?></p>
                    </div>
                    <div class="agenda-end"><?= statut_badge($r['statut']) ?>
                        <a class="btn btn-light btn-sm" href="<?= e(url('rendez-vous/index.php?action=show&id=' . (int) $r['id'])) ?>">Ouvrir</a></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
