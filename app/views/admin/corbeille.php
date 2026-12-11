<?php
// Admin : corbeille des produits supprimés. Variables : $produits, $total, $page, $nombreDePages, $erreur (facultatif)
$title = 'Corbeille';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Produits' => $url('admin/produits'), 'Corbeille' => null]]);
?>
<div class="page-head">
    <h1><?= $e($t('Corbeille')) ?></h1>
    <a href="<?= $e($url('admin/produits')) ?>"><?= $e($t('← Retour aux produits')) ?></a>
</div>

<?php if (isset($erreur) && $erreur !== ''): ?>
    <p class="alert-error" role="alert"><strong><?= $e($t('Erreur :')) ?></strong> <?= $e($erreur) ?></p>
<?php endif; ?>

<?php if ($produits === []): ?>
    <div class="card empty"><p><?= $e($t('La corbeille est vide.')) ?></p></div>
<?php else: ?>
    <p class="muted"><?= $e($total) ?> produit(s) dans la corbeille</p>
    <table>
        <tr>
            <th><?= $e($t('Nom')) ?></th>
            <th><?= $e($t('Catégorie')) ?></th>
            <th class="right"><?= $e($t('Prix')) ?></th>
            <th><?= $e($t('Supprimé le')) ?></th>
            <th></th>
        </tr>
        <?php foreach ($produits as $produit): ?>
            <tr>
                <td><?= $e($produit->nom) ?></td>
                <td><?= $e($produit->categorie_nom) ?></td>
                <td class="right"><?= $e($prix($produit->prix)) ?></td>
                <td><?= $e($date($produit->supprime_le)) ?></td>
                <td>
                    <form class="inline" method="post" action="<?= $e($url('admin/produits/' . $produit->id . '/restaurer')) ?>" data-once>
                        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                        <button type="submit" class="button secondary"><?= $e($t('Restaurer')) ?></button>
                    </form>
                    <form class="inline" method="post" action="<?= $e($url('admin/produits/' . $produit->id . '/supprimer-definitivement')) ?>" data-confirm="Supprimer définitivement ce produit ? Cette action est irréversible.">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                        <button type="submit" class="button danger"><?= $e($t('Supprimer définitivement')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'admin/corbeille', 'filtres' => [], 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
