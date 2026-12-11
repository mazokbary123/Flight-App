<?php
// Catalogue (liste des produits). Variables : $produits, $total, $page, $nombreDePages, $filtres, $categories
$title = 'Catalogue';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Catalogue' => null]]);
?>
<h1><?= $e($t('Catalogue')) ?></h1>

<!-- Recherche : envoyée au clic sur « Rechercher », ou toute seule 600 ms après la dernière lettre tapée -->
<form class="filters card" method="get" action="<?= $e($url('produits')) ?>" data-recherche-auto>
    <input type="search" name="q" value="<?= $e($filtres['q']) ?>" placeholder="<?= $e($t('Rechercher un produit…')) ?>">

    <select name="categorie">
        <option value=""><?= $e($t('Toutes les catégories')) ?></option>
        <?php foreach ($categories as $id => $nom): ?>
            <option value="<?= $e($id) ?>" <?= $filtres['categorie'] == $id ? 'selected' : '' ?>><?= $e($nom) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="tri">
        <option value="nom" <?= $filtres['tri'] === 'nom' ? 'selected' : '' ?>><?= $e($t('Trier par nom')) ?></option>
        <option value="prix" <?= $filtres['tri'] === 'prix' ? 'selected' : '' ?>><?= $e($t('Trier par prix')) ?></option>
        <option value="date" <?= $filtres['tri'] === 'date' ? 'selected' : '' ?>><?= $e($t('Trier par nouveauté')) ?></option>
    </select>

    <select name="ordre">
        <option value="asc"><?= $e($t('Croissant')) ?></option>
        <option value="desc" <?= $filtres['ordre'] === 'desc' ? 'selected' : '' ?>><?= $e($t('Décroissant')) ?></option>
    </select>

    <label><input type="checkbox" name="dispo" value="1" <?= $filtres['dispo'] === '1' ? 'checked' : '' ?>> <?= $e($t('En stock')) ?></label>

    <button type="submit" class="button"><?= $e($t('Rechercher')) ?></button>
    <a href="<?= $e($url('produits')) ?>"><?= $e($t('Effacer')) ?></a>
</form>

<p class="muted"><?= $e($t('%d produit(s)', $total)) ?></p>

<?php if ($produits === []): ?>
    <div class="card empty">
        <p><?= $e($t('Aucun produit ne correspond à votre recherche.')) ?></p>
        <p><a href="<?= $e($url('produits')) ?>"><?= $e($t('Voir tout le catalogue')) ?></a></p>
    </div>
<?php else: ?>
    <div class="grid">
        <?php foreach ($produits as $produit): ?>
            <div class="card">
                <!-- Le lien garde les filtres et la page : « Retour » ramènera ici -->
                <a href="<?= $e($url('produits/' . $produit->id, $filtres + ['page' => $page])) ?>">
                    <strong><?= $e($produit->nom) ?></strong>
                </a>
                <span class="muted"><?= $e($produit->categorie_nom) ?></span>
                <span class="price"><?= $e($prix($produit->prix)) ?></span>
                <?php if ($produit->stock > 0): ?>
                    <span class="badge"><?= $e($t('En stock')) ?> : <?= $e($produit->stock) ?></span>
                <?php else: ?>
                    <span class="badge out"><?= $e($t('Rupture de stock')) ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <?php $this->render('layout/pagination', ['chemin' => 'produits', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
