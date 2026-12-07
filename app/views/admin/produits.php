<?php
// Admin : tableau des produits. Variables : $produits, $total, $page, $nombreDePages, $filtres, $categories
$title = 'Produits';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Administration : produits' => null]]);
?>
<div class="page-head">
    <h1>Produits</h1>
    <div>
        <a href="<?= $e($url('admin/corbeille')) ?>">Corbeille</a>
        <a class="button" href="<?= $e($url('admin/produits/nouveau')) ?>">Nouveau produit</a>
    </div>
</div>

<form class="filters" method="get" action="<?= $e($url('admin/produits')) ?>">
    <input type="search" name="q" value="<?= $e($filtres['q']) ?>" placeholder="Nom du produit…">
    <select name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $id => $nom): ?>
            <option value="<?= $e($id) ?>" <?= $filtres['categorie'] == $id ? 'selected' : '' ?>><?= $e($nom) ?></option>
        <?php endforeach; ?>
    </select>
    <!-- Garde le tri choisi en cliquant sur les colonnes -->
    <input type="hidden" name="tri" value="<?= $e($filtres['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= $e($filtres['ordre']) ?>">
    <button type="submit" class="button secondary">Rechercher</button>
    <a href="<?= $e($url('admin/produits')) ?>">Effacer</a>
</form>

<?php if ($produits === []): ?>
    <div class="card empty"><p>Aucun produit ne correspond à votre recherche.</p></div>
<?php else: ?>
    <p class="muted"><?= $e($total) ?> produit(s)</p>
    <table>
        <tr>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'colonne' => 'nom', 'titre' => 'Nom']); ?></th>
            <th>Catégorie</th>
            <th class="right"><?php $this->render('layout/lien_tri', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'colonne' => 'prix', 'titre' => 'Prix']); ?></th>
            <th class="right"><?php $this->render('layout/lien_tri', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'colonne' => 'stock', 'titre' => 'Stock']); ?></th>
            <th></th>
        </tr>
        <?php foreach ($produits as $produit): ?>
            <tr>
                <td><a href="<?= $e($url('produits/' . $produit->id)) ?>"><?= $e($produit->nom) ?></a></td>
                <td><?= $e($produit->categorie_nom) ?></td>
                <td class="right"><?= $e($prix($produit->prix)) ?></td>
                <td class="right"><?= $e($produit->stock) ?></td>
                <td><a href="<?= $e($url('admin/produits/' . $produit->id . '/modifier')) ?>">Modifier</a></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'admin/produits', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
