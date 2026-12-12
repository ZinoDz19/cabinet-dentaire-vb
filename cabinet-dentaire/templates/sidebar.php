<?php
/** Menu latéral : les entrées dépendent du rôle de l'utilisateur connecté. */
if ($user->isSecretaire()) {
    $menu = [
        ['dashboard',   'Tableau de bord', 'home',      'dashboard.php'],
        ['agenda',      'Agenda',          'calendar',  'agenda/index.php'],
        ['rendez-vous', 'Rendez-vous',     'clock',     'rendez-vous/index.php'],
        ['patients',    'Patients',        'users',     'patients/index.php'],
        ['praticiens',  'Praticiens',      'user-check','praticiens/index.php'],
        ['soins',       'Soins et tarifs', 'activity',  'soins/index.php'],
        ['statistiques','Statistiques',    'bar-chart', 'statistiques/index.php'],
    ];
} else {
    $menu = [
        ['dashboard',   'Tableau de bord', 'home',      'dashboard.php'],
        ['agenda',      'Mon agenda',      'calendar',  'agenda/index.php'],
        ['rendez-vous', 'Mes rendez-vous', 'clock',     'rendez-vous/index.php'],
        ['patients',    'Patients',        'users',     'patients/index.php'],
        ['praticiens',  'Mon profil',      'user-check','praticiens/index.php?action=show&id=' . (int) $user->getPraticienId()],
        ['soins',       'Soins et tarifs', 'activity',  'soins/index.php'],
        ['statistiques','Mes statistiques','bar-chart', 'statistiques/index.php'],
    ];
}
?>
<aside class="sidebar" id="sidebar" aria-label="Navigation principale">
    <a class="sidebar-brand" href="<?= e(url('dashboard.php')) ?>">
        <span class="brand-mark"><?= icon('logo', 22) ?></span>
        <span><?= e(\App\Core\Config::get('app.name')) ?></span>
    </a>
    <nav>
        <ul class="nav">
            <?php foreach ($menu as [$key, $label, $iconName, $path]): ?>
                <li>
                    <a class="nav-link<?= $activeMenu === $key ? ' active' : '' ?>" href="<?= e(url($path)) ?>"<?= $activeMenu === $key ? ' aria-current="page"' : '' ?>>
                        <?= icon($iconName, 18) ?> <span><?= e($label) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</aside>
