<?php /** Fragment réutilisé par la page complète et par la recherche AJAX (?partial=1). */ ?>
<?php if (!$patients): ?>
    <p class="empty"><?= $term !== '' ? 'Aucun patient ne correspond à « ' . e($term) . ' ».' : 'Aucun patient enregistré.' ?></p>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Patient</th><th>Naissance</th><th>Téléphone</th><th>E-mail</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($patients as $p): ?>
                <tr>
                    <td><a href="<?= e(url('patients/index.php?action=show&id=' . (int) $p->getId())) ?>"><strong><?= e($p->getNomComplet()) ?></strong></a></td>
                    <td><?= e(fmt_date($p->getDateNaissance())) ?><?= $p->getAge() !== null ? ' <span class="muted">(' . (int) $p->getAge() . ' ans)</span>' : '' ?></td>
                    <td><?= e($p->getTelephone() ?? '—') ?></td>
                    <td><?= e($p->getEmail() ?? '—') ?></td>
                    <td class="actions">
                        <a class="btn-icon" href="<?= e(url('patients/index.php?action=show&id=' . (int) $p->getId())) ?>" title="Consulter" aria-label="Consulter"><?= icon('eye', 18) ?></a>
                        <?php if ($canEdit): ?>
                            <a class="btn-icon" href="<?= e(url('patients/index.php?action=edit&id=' . (int) $p->getId())) ?>" title="Modifier" aria-label="Modifier"><?= icon('edit', 18) ?></a>
                            <form method="post" action="<?= e(url('patients/index.php?action=delete')) ?>" data-confirm="Supprimer définitivement <?= e($p->getNomComplet()) ?> ?">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p->getId() ?>">
                                <button type="submit" class="btn-icon danger" title="Supprimer" aria-label="Supprimer"><?= icon('trash', 18) ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require TEMPLATE_PATH . '/partials/pagination.php'; ?>
