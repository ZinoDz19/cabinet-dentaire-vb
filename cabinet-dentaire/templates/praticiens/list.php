<div class="page-header">
    <div><h2>Praticiens</h2><p class="muted">Équipe médicale du cabinet.</p></div>
    <a class="btn btn-primary" href="<?= e(url('praticiens/index.php?action=create')) ?>"><?= icon('plus', 18) ?> Nouveau praticien</a>
</div>
<section class="card">
<?php if (!$praticiens): ?>
    <p class="empty">Aucun praticien enregistré.</p>
<?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Nom</th><th>Spécialité</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($praticiens as $p): ?>
            <tr>
                <td><a href="<?= e(url('praticiens/index.php?action=show&id=' . (int) $p->getId())) ?>"><strong><?= e($p->getNomComplet()) ?></strong></a></td>
                <td><?= e($p->getSpecialite() ?? '—') ?></td>
                <td class="actions">
                    <a class="btn-icon" href="<?= e(url('praticiens/index.php?action=show&id=' . (int) $p->getId())) ?>" title="Consulter" aria-label="Consulter"><?= icon('eye', 18) ?></a>
                    <a class="btn-icon" href="<?= e(url('praticiens/index.php?action=edit&id=' . (int) $p->getId())) ?>" title="Modifier" aria-label="Modifier"><?= icon('edit', 18) ?></a>
                    <form method="post" action="<?= e(url('praticiens/index.php?action=delete')) ?>" data-confirm="Supprimer <?= e($p->getNomComplet()) ?> ?">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p->getId() ?>">
                        <button type="submit" class="btn-icon danger" title="Supprimer" aria-label="Supprimer"><?= icon('trash', 18) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>
