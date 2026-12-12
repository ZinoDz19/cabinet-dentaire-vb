<main class="auth-card">
    <div class="auth-brand">
        <span class="brand-mark large"><?= icon('logo', 30) ?></span>
        <h1><?= e(\App\Core\Config::get('app.name')) ?></h1>
        <p class="muted">Gestion du cabinet dentaire</p>
    </div>

    <?php if (isset($_GET['logout'])): ?>
        <div class="alert alert-info" role="status"><span>Vous avez été déconnecté.</span></div>
    <?php endif; ?>
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-info" role="status"><span><?= e($flash['message']) ?></span></div>
    <?php endforeach; ?>
    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <?= form_field('email', 'Adresse e-mail', ['email' => $email], [], [
            'type' => 'email', 'required' => true, 'phrase' => 'L\'e-mail',
            'attrs' => ['autocomplete' => 'username', 'autofocus' => true, 'data-type' => 'email', 'maxlength' => 120],
        ]) ?>
        <?= form_field('password', 'Mot de passe', [], [], [
            'type' => 'password', 'required' => true, 'phrase' => 'Le mot de passe',
            'attrs' => ['autocomplete' => 'current-password'],
        ]) ?>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
</main>
<script src="<?= e(asset('js/validation.js')) ?>"></script>
