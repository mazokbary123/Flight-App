<?php
$title = 'Mon compte';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <div class="card">
        <h1><?= $e($title) ?></h1>
        <p><?= $e($user->email) ?></p>
        <p>Rôle : <span class="badge"><?= $e(\App\Model\Auth\User::ROLES[$user->role] ?? $user->role) ?></span></p>
        <p class="muted">Membre depuis le <?= $e(date('d/m/Y', (int) strtotime($user->cree_le))) ?></p>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
