<?php
// Fiche d'un produit. Variables : $produit, $similaires, $dansPanier, $erreurs, $quantite, $retour (filtres de la liste)
$title = $produit->nom;
$lienRetour = $url('produits', $retour);
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Catalogue' => $lienRetour, $produit->nom => null]]);
?>
<div class="card">
    <div class="page-head">
        <h1><?= $e($produit->nom) ?></h1>
        <?php if ($current_user->isAdmin()): ?>
            <a class="button secondary" href="<?= $e($url('admin/produits/' . $produit->id . '/modifier')) ?>"><?= $e($t('Modifier')) ?></a>
        <?php endif; ?>
    </div>

    <p class="muted"><?= $e($t('Catégorie')) ?> : <?= $e($produit->categorie_nom) ?></p>
    <p class="price"><?= $e($prix($produit->prix)) ?></p>
    <p><?= nl2br($e($produit->description)) ?></p>

    <?php if ($produit->stock > 0): ?>
        <p><span class="badge"><?= $e($t('En stock')) ?> : <?= $e($produit->stock) ?></span></p>
    <?php else: ?>
        <p><span class="badge out"><?= $e($t('Rupture de stock')) ?></span></p>
    <?php endif; ?>

    <?php if ($current_user->isClient() && $dansPanier > 0): ?>
        <p class="muted"><a href="<?= $e($url('panier')) ?>"><?= $e($t('Déjà %d dans votre panier', $dansPanier)) ?></a></p>
    <?php endif; ?>

    <?php if ($current_user->isClient() && $produit->stock > 0): ?>
        <form class="inline" method="post" action="<?= $e($url('produits/' . $produit->id . '/panier', $retour)) ?>" data-once>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <label for="quantite"><?= $e($t('Quantité')) ?></label>
            <input class="qty" id="quantite" name="quantite" type="number" min="1" max="<?= $e($produit->stock) ?>" value="<?= $e($quantite) ?>">
            <button type="submit" class="button"><?= $e($t('Ajouter au panier')) ?></button>
        </form>
        <?php if (isset($erreurs['quantite'])): ?>
            <p class="error"><?= $e($erreurs['quantite']) ?></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<p><a href="<?= $e($lienRetour) ?>"><?= $e($t('← Retour au catalogue')) ?></a></p>

<?php if ($similaires !== []): ?>
    <h2><?= $e($t('Dans la même catégorie')) ?></h2>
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
