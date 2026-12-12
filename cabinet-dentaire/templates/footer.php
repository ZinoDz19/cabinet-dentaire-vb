<?php if ($layoutName === 'app' && $user !== null): ?>
        </main>
    </div>
</div>
<?php endif; ?>

<dialog id="confirm-dialog" class="modal" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title">Confirmation</h2>
        <p id="confirm-message"></p>
        <div class="modal-actions">
            <button type="submit" value="cancel" class="btn btn-light">Annuler</button>
            <button type="submit" value="confirm" class="btn btn-danger">Confirmer</button>
        </div>
    </form>
</dialog>

<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
