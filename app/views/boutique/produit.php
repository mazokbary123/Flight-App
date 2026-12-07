<?php
// Fiche d'un produit. Variables : $produit, $similaires, $retour (filtres de la liste)
$title = $produit->nom;
$lienRetour = $url('produits', $retour);
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Catalogue' => $lienRetour, $produit->nom => null]]);
?>
<div class="card">
    <div class="page-head">
        <h1><?= $e($produit->nom) ?></h1>
        <?php if ($current_user->isAdmin()): ?>
            <a class="button secondary" href="<?= $e($url('admin/produits/' . $produit->id . '/modifier')) ?>">Modifier</a>
        <?php endif; ?>
    </div>

    <p class="muted">Catégorie : <?= $e($produit->categorie_nom) ?></p>
    <p class="price"><?= $e($prix($produit->prix)) ?></p>
    <p><?= nl2br($e($produit->description)) ?></p>

    <?php if ($produit->stock > 0): ?>
        <p><span class="badge">En stock : <?= $e($produit->stock) ?></span></p>
    <?php else: ?>
        <p><span class="badge out">Rupture de stock</span></p>
    <?php endif; ?>
</div>

<p><a href="<?= $e($lienRetour) ?>">← Retour au catalogue</a></p>

<?php if ($similaires !== []): ?>
    <h2>Dans la même catégorie</h2>
    <div class="grid">
        <?php foreach ($similaires as $autre): ?>
            <div class="card">
                <a href="<?= $e($url('produits/' . $autre->id)) ?>"><?= $e($autre->nom) ?></a>
                <span class="price"><?= $e($prix($autre->prix)) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
