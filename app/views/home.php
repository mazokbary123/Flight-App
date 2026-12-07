<?php
$title = 'Accueil';
require __DIR__ . '/layout/header.php';
?>
<div class="card">
    <h1>Bienvenue sur la boutique</h1>
    <p>Connecté en tant que <strong><?= $e($user->email) ?></strong>
        (<?= $e(\App\Model\Auth\User::ROLES[$user->role] ?? $user->role) ?>).</p>
    <p>
        <a class="button" href="<?= $e($url('produits')) ?>">Voir le catalogue</a>
    </p>
</div>

<?php if ($user->isAdmin()): ?>
    <div class="card">
        <h2>Administration</h2>
        <p>
            <a href="<?= $e($url('admin/produits')) ?>">Gérer les produits</a> ·
            <a href="<?= $e($url('admin/utilisateurs')) ?>">Gérer les autorisations</a>
        </p>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
