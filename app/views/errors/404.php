<?php
$title = 'Page introuvable';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow card center">
    <h1>Page introuvable (404)</h1>
    <p><?= $e($message) ?></p>
    <p><a class="button" href="<?= $e($url('')) ?>">Retour à l'accueil</a></p>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
