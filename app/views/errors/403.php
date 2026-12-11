<?php
$title = 'Accès refusé';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow card center">
    <h1><?= $e($t('Accès refusé')) ?> (403)</h1>
    <p><?= $e($message ?? 'Cette page est réservée aux administrateurs.') ?></p>
    <p><a class="button" href="<?= $e($url('')) ?>"><?= $e($t('Retour à l\'accueil')) ?></a></p>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
