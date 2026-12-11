<?php
// Admin : tableau des produits. Variables : $produits, $total, $page, $nombreDePages, $filtres, $categories
use App\Model\Boutique\Produit;

$title = 'Produits';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Administration : produits' => null]]);
?>
<div class="page-head">
    <h1><?= $e($t('Produits')) ?></h1>
    <div>
        <a href="<?= $e($url('admin/corbeille')) ?>"><?= $e($t('Corbeille')) ?></a>
        <a class="button" href="<?= $e($url('admin/produits/nouveau')) ?>"><?= $e($t('Nouveau produit')) ?></a>
    </div>
</div>

<form class="filters" method="get" action="<?= $e($url('admin/produits')) ?>" data-recherche-auto>
    <input type="search" name="q" value="<?= $e($filtres['q']) ?>" placeholder="Nom du produit…">
    <select name="categorie">
        <option value=""><?= $e($t('Toutes les catégories')) ?></option>
        <?php foreach ($categories as $id => $nom): ?>
            <option value="<?= $e($id) ?>" <?= $filtres['categorie'] == $id ? 'selected' : '' ?>><?= $e($nom) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="dispo">
        <option value=""><?= $e($t('Tous les stocks')) ?></option>
        <option value="1" <?= $filtres['dispo'] === '1' ? 'selected' : '' ?>><?= $e($t('En stock')) ?></option>
        <option value="bas" <?= $filtres['dispo'] === 'bas' ? 'selected' : '' ?>><?= $e($t('Stock bas')) ?> (1 - <?= $e(Produit::SEUIL_STOCK_BAS) ?>)</option>
        <option value="0" <?= $filtres['dispo'] === '0' ? 'selected' : '' ?>><?= $e($t('Rupture de stock')) ?></option>
    </select>
    <!-- Garde le tri choisi en cliquant sur les colonnes -->
    <input type="hidden" name="tri" value="<?= $e($filtres['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= $e($filtres['ordre']) ?>">
    <button type="submit" class="button secondary"><?= $e($t('Rechercher')) ?></button>
    <a href="<?= $e($url('admin/produits')) ?>"><?= $e($t('Effacer')) ?></a>
</form>

<?php if ($produits === []): ?>
    <div class="card empty"><p><?= $e($t('Aucun produit ne correspond à votre recherche.')) ?></p></div>
<?php else: ?>
    <p class="muted"><?= $e($t('%d produit(s)', $total)) ?></p>
    <table>
        <tr>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'colonne' => 'nom', 'titre' => 'Nom']); ?></th>
            <th><?= $e($t('Catégorie')) ?></th>
            <th class="right"><?php $this->render('layout/lien_tri', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'colonne' => 'prix', 'titre' => 'Prix']); ?></th>
            <th class="right"><?php $this->render('layout/lien_tri', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'colonne' => 'stock', 'titre' => 'Stock']); ?></th>
            <th></th>
        </tr>
        <?php foreach ($produits as $produit): ?>
            <tr>
                <td><?= $e($produit->nom) ?></td>
                <td><?= $e($produit->categorie_nom) ?></td>
                <td class="right"><?= $e($prix($produit->prix)) ?></td>
                <td class="right"><?= $e($produit->stock) ?></td>
                <td><a href="<?= $e($url('admin/produits/' . $produit->id . '/modifier')) ?>"><?= $e($t('Modifier')) ?></a></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
