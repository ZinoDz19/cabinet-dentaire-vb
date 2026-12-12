<?php /** Variables attendues : $pager (Paginator). */ ?>
<?php if ($pager->totalPages > 1): ?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($pager->page > 1): ?>
        <a class="btn btn-light btn-sm" href="<?= e(url_with(['page' => $pager->page - 1, 'partial' => null])) ?>">‹ Précédent</a>
    <?php endif; ?>
    <span class="muted">Page <?= (int) $pager->page ?> sur <?= (int) $pager->totalPages ?> (<?= (int) $pager->total ?> résultats)</span>
    <?php if ($pager->page < $pager->totalPages): ?>
        <a class="btn btn-light btn-sm" href="<?= e(url_with(['page' => $pager->page + 1, 'partial' => null])) ?>">Suivant ›</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
