<?php
// Fil d'Ariane. $liens = ['Accueil' => '/', 'Catalogue' => '/produits', 'Page actuelle' => null]
?>
<nav class="breadcrumb">
    <?php $numero = 0; ?>
    <?php foreach ($liens as $texte => $lien): ?>
        <?php if ($numero > 0): ?> › <?php endif; ?>
        <?php if ($lien === null): ?>
            <span><?= $e($t($texte)) ?></span>
        <?php else: ?>
            <a href="<?= $e($lien) ?>"><?= $e($t($texte)) ?></a>
        <?php endif; ?>
        <?php $numero++; ?>
    <?php endforeach; ?>
</nav>
