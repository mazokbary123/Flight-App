<?php
// Liens « Précédente / Suivante ». Les filtres restent dans l'adresse.
// Variables : $chemin (ex. 'produits'), $filtres, $page, $nombreDePages
?>
<?php if ($nombreDePages > 1): ?>
    <nav class="pagination">
        <?php if ($page > 1): ?>
            <a href="<?= $e($url($chemin, $filtres + ['page' => $page - 1])) ?>">← Précédente</a>
        <?php endif; ?>

        <span>Page <?= $e($page) ?> sur <?= $e($nombreDePages) ?></span>

        <?php if ($page < $nombreDePages): ?>
            <a href="<?= $e($url($chemin, $filtres + ['page' => $page + 1])) ?>">Suivante →</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
