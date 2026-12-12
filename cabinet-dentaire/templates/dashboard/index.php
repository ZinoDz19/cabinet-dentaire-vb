<?php
$cardDefs = [
    ['patients',   $user->isSecretaire() ? 'Patients' : 'Mes patients', 'users',      'blue'],
    ['praticiens', 'Praticiens',                                       'user-check', 'teal'],
    ['rdv_jour',   'Rendez-vous du jour',                              'calendar',   'indigo'],
    ['en_attente', 'Rendez-vous en attente',                           'clock',      'amber'],
    ['realises',   'Rendez-vous réalisés',                             'check',      'green'],
    ['ca_mois',    'Chiffre d\'affaires de ' . $moisLabel,             'dollar',     'violet'],
];
?>
<section class="stats-grid" aria-label="Indicateurs clés">
    <?php foreach ($cardDefs as [$key, $label, $iconName, $color]): ?>
        <?php if ($cards[$key] === null) { continue; } ?>
        <article class="stat-card">
            <span class="stat-icon <?= e($color) ?>"><?= icon($iconName, 22) ?></span>
            <div>
                <p class="stat-label"><?= e($label) ?></p>
                <p class="stat-value"><?= $key === 'ca_mois' ? e(money($cards[$key])) : (int) $cards[$key] ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<section class="chart-grid" id="charts" data-api="<?= e($apiUrl) ?>">
    <article class="card">
        <div class="card-header"><h2>Rendez-vous par statut</h2></div>
        <div class="card-body"><canvas id="chart-statuts" height="260" role="img" aria-label="Répartition des rendez-vous par statut"></canvas></div>
    </article>
    <article class="card">
        <div class="card-header"><h2>Chiffre d'affaires (6 derniers mois)</h2></div>
        <div class="card-body"><canvas id="chart-ca" height="260" role="img" aria-label="Chiffre d'affaires mensuel"></canvas></div>
    </article>
    <article class="card">
        <div class="card-header"><h2>Rendez-vous par praticien</h2></div>
        <div class="card-body"><canvas id="chart-praticiens" height="260" role="img" aria-label="Rendez-vous par praticien"></canvas></div>
    </article>
</section>

<section class="card">
    <div class="card-header">
        <h2>Rendez-vous d'aujourd'hui</h2>
        <a class="btn btn-light btn-sm" href="<?= e(url('agenda/index.php')) ?>">Voir l'agenda</a>
    </div>
    <?php if (!$rdvDuJour): ?>
        <p class="empty">Aucun rendez-vous aujourd'hui.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Heure</th><th>Patient</th><?php if ($user->isSecretaire()): ?><th>Praticien</th><?php endif; ?><th>Motif</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($rdvDuJour as $r): ?>
                    <tr>
                        <td><strong><?= e(fmt_time($r['date_rdv'])) ?></strong> – <?= e(fmt_time($r['date_fin'])) ?></td>
                        <td><?= e($r['patient_nom']) ?></td>
                        <?php if ($user->isSecretaire()): ?><td><?= e($r['praticien_nom']) ?></td><?php endif; ?>
                        <td><?= e($r['motif'] ?? '—') ?></td>
                        <td><?= statut_badge($r['statut']) ?></td>
                        <td class="text-right"><a class="btn btn-light btn-sm" href="<?= e(url('rendez-vous/index.php?action=show&id=' . (int) $r['id'])) ?>">Ouvrir</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
