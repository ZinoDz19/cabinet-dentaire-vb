<div class="page-header">
    <div><h2>Soins et tarifs</h2><p class="muted">Catalogue des actes proposés par le cabinet.</p></div>
    <?php if ($canEdit): ?>
        <a class="btn btn-primary" href="<?= e(url('soins/index.php?action=create')) ?>"><?= icon('plus', 18) ?> Nouveau soin</a>
    <?php endif; ?>
</div>
<section class="card">
<?php if (!$soins): ?>
    <p class="empty">Aucun soin enregistré.</p>
<?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Soin</th><th class="text-right">Tarif</th><?php if ($canEdit): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($soins as $s): ?>
            <tr>
                <td><?= e($s->getLibelle()) ?></td>
                <td class="text-right"><strong><?= e(money($s->getTarif())) ?></strong></td>
                <?php if ($canEdit): ?>
                <td class="actions">
                    <a class="btn-icon" href="<?= e(url('soins/index.php?action=edit&id=' . (int) $s->getId())) ?>" title="Modifier" aria-label="Modifier"><?= icon('edit', 18) ?></a>
                    <form method="post" action="<?= e(url('soins/index.php?action=delete')) ?>" data-confirm="Supprimer le soin « <?= e($s->getLibelle()) ?> » ?">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s->getId() ?>">
                        <button type="submit" class="btn-icon danger" title="Supprimer" aria-label="Supprimer"><?= icon('trash', 18) ?></button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
</section>
