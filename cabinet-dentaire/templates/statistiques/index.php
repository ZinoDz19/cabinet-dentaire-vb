<div class="page-header">
    <div><h2>Statistiques</h2><p class="muted">Période : <strong><?= e($data['periode']) ?></strong></p></div>
</div>
<section class="card">
    <form class="card-body filters" method="get" action="<?= e(url('statistiques/index.php')) ?>">
        <div class="form-group"><label class="form-label" for="mois">Période</label>
            <select class="form-control" id="mois" name="mois" data-autosubmit>
                <option value="all"<?= $mois === 'all' ? ' selected' : '' ?>>Toutes périodes</option>
                <?php foreach ($months as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= $mois === $key ? ' selected' : '' ?>><?= e(ucfirst($label)) ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php if ($praticiens): ?>
        <div class="form-group"><label class="form-label" for="praticien_id">Praticien</label>
            <select class="form-control" id="praticien_id" name="praticien_id" data-autosubmit>
                <option value="">Tous les praticiens</option>
                <?php foreach ($praticiens as $p): ?>
                    <option value="<?= (int) $p->getId() ?>"<?= (int) $praticienId === $p->getId() ? ' selected' : '' ?>><?= e($p->getNomComplet()) ?></option>
                <?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <noscript><div class="form-group filter-actions"><button class="btn btn-primary" type="submit">Appliquer</button></div></noscript>
    </form>
</section>

<section class="stats-grid">
    <article class="stat-card"><span class="stat-icon violet"><?= icon('dollar', 22) ?></span>
        <div><p class="stat-label">Chiffre d'affaires</p><p class="stat-value"><?= e(money($data['ca_periode'])) ?></p></div></article>
    <?php foreach (['prevu' => ['Prévus', 'clock', 'amber'], 'realise' => ['Réalisés', 'check', 'green'], 'annule' => ['Annulés', 'x', 'red']] as $key => [$label, $ic, $color]): ?>
        <article class="stat-card"><span class="stat-icon <?= e($color) ?>"><?= icon($ic, 22) ?></span>
            <div><p class="stat-label">Rendez-vous <?= e(mb_strtolower($label)) ?></p><p class="stat-value"><?= (int) $data['statuts'][$key] ?></p></div></article>
    <?php endforeach; ?>
</section>

<section class="chart-grid" id="charts" data-api="<?= e($apiUrl) ?>">
    <article class="card"><div class="card-header"><h2>Rendez-vous par statut</h2></div>
        <div class="card-body"><canvas id="chart-statuts" height="260" role="img" aria-label="Rendez-vous par statut"></canvas></div></article>
    <article class="card"><div class="card-header"><h2>Chiffre d'affaires (6 derniers mois)</h2></div>
        <div class="card-body"><canvas id="chart-ca" height="260" role="img" aria-label="Chiffre d'affaires mensuel"></canvas></div></article>
    <article class="card"><div class="card-header"><h2>Rendez-vous par praticien</h2></div>
        <div class="card-body"><canvas id="chart-praticiens" height="260" role="img" aria-label="Rendez-vous par praticien"></canvas></div></article>
    <article class="card"><div class="card-header"><h2>Patients les plus fréquents</h2></div>
        <div class="card-body"><canvas id="chart-patients" height="260" role="img" aria-label="Patients les plus fréquents"></canvas></div></article>
</section>

<section class="two-cols">
    <article class="card"><div class="card-header"><h2>Rendez-vous par praticien</h2></div>
        <div class="table-wrap"><table class="table"><thead><tr><th>Praticien</th><th class="text-right">Rendez-vous</th></tr></thead><tbody>
        <?php foreach ($data['par_praticien'] as $r): ?>
            <tr><td>Dr <?= e($r['praticien_nom']) ?></td><td class="text-right"><?= (int) $r['nb_rdv'] ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <p class="card-note muted">Hors rendez-vous annulés.</p></article>
    <article class="card"><div class="card-header"><h2>Patients les plus fréquents</h2></div>
        <?php if (!$data['top_patients']): ?><p class="empty">Aucune donnée.</p><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>Patient</th><th class="text-right">Rendez-vous</th></tr></thead><tbody>
        <?php foreach ($data['top_patients'] as $r): ?>
            <tr><td><?= e($r['patient_nom']) ?></td><td class="text-right"><?= (int) $r['nb_rdv'] ?></td></tr>
        <?php endforeach; ?></tbody></table></div><?php endif; ?></article>
</section>
