<?php
$title = 'Accueil';
require __DIR__ . '/layout/header.php';
?>
<div class="card">
    <h1><?= $e($t('Bienvenue sur la boutique')) ?></h1>
    <p><?= $e($t('Connecté en tant que')) ?> <strong><?= $e($user->email) ?></strong>
        (<?= $e($t(\App\Model\Auth\User::ROLES[$user->role] ?? $user->role)) ?>).</p>
    <p>
        <a class="button" href="<?= $e($url('produits')) ?>"><?= $e($t('Voir le catalogue')) ?></a>
        <?php if ($user->isClient()): ?>
            <a class="button secondary" href="<?= $e($url('panier')) ?>"><?= $e($t('Mon panier')) ?></a>
            <a class="button secondary" href="<?= $e($url('commandes')) ?>"><?= $e($t('Mes commandes')) ?></a>
        <?php elseif ($user->isGestionnaire()): ?>
            <a class="button secondary" href="<?= $e($url('commandes')) ?>"><?= $e($t('Toutes les commandes')) ?></a>
        <?php endif; ?>
    </p>
</div>

<?php if ($user->isAdmin()): ?>
    <div class="card">
        <h2><?= $e($t('Administration')) ?></h2>
        <p>
            <a href="<?= $e($url('admin/produits')) ?>"><?= $e($t('Gérer les produits')) ?></a> ·
            <a href="<?= $e($url('admin/commandes')) ?>"><?= $e($t('Suivre les commandes')) ?></a> ·
            <a href="<?= $e($url('admin/utilisateurs')) ?>"><?= $e($t('Gérer les autorisations')) ?></a>
        </p>
    </div>
<?php endif; ?>

<h2><?= $e($t('Nouveautés')) ?></h2>
<?php if ($nouveautes === []): ?>
    <p class="card empty muted"><?= $e($t('Aucun produit disponible pour le moment.')) ?></p>
<?php else: ?>
    <div class="grid">
        <?php foreach ($nouveautes as $produit): ?>
            <div class="card">
                <a href="<?= $e($url('produits/' . $produit->id)) ?>"><?= $e($produit->nom) ?></a>
                <span class="muted"><?= $e($produit->categorie_nom) ?></span>
                <span class="price"><?= $e($prix($produit->prix)) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/layout/footer.php'; ?>
