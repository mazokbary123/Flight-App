<?php
// Admin : formulaire produit (création ou modification).
// Variables : $produit (null = création), $valeurs (saisie ou valeurs actuelles), $erreurs, $categories
if ($produit === null) {
    $title = 'Nouveau produit';
    $action = $url('admin/produits');
    $lienAnnuler = $url('admin/produits');
} else {
    $title = 'Modifier « ' . $produit->nom . ' »';
    $action = $url('admin/produits/' . $produit->id);
    $lienAnnuler = $url('produits/' . $produit->id);
}
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Produits' => $url('admin/produits'), $title => null]]);
?>
<div class="narrow card">
    <h1><?= $e($title) ?></h1>

    <?php if (isset($erreurs['general'])): ?>
        <p class="alert-error" role="alert"><strong>Erreur :</strong> <?= $e($erreurs['general']) ?></p>
    <?php elseif ($erreurs !== []): ?>
        <p class="alert-error" role="alert"><strong>Erreur :</strong> le produit n'a pas été enregistré, corrigez les champs en rouge.</p>
    <?php endif; ?>

    <form class="stack" method="post" action="<?= $e($action) ?>" data-once>
        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

        <div class="field">
            <label for="nom">Nom</label>
            <input id="nom" name="nom" type="text" value="<?= $e($valeurs['nom']) ?>" required maxlength="100">
            <?php if (isset($erreurs['nom'])): ?><span class="error"><?= $e($erreurs['nom']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="categorie_id">Catégorie</label>
            <select id="categorie_id" name="categorie_id" required>
                <option value="">— Choisir —</option>
                <?php foreach ($categories as $id => $nom): ?>
                    <option value="<?= $e($id) ?>" <?= $valeurs['categorie_id'] == $id ? 'selected' : '' ?>><?= $e($nom) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['categorie_id'])): ?><span class="error"><?= $e($erreurs['categorie_id']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="prix">Prix (Ariary)</label>
            <input id="prix" name="prix" type="number" min="1" value="<?= $e($valeurs['prix']) ?>" required>
            <?php if (isset($erreurs['prix'])): ?><span class="error"><?= $e($erreurs['prix']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="stock">Stock</label>
            <input id="stock" name="stock" type="number" min="0" value="<?= $e($valeurs['stock']) ?>" required>
            <?php if (isset($erreurs['stock'])): ?><span class="error"><?= $e($erreurs['stock']) ?></span><?php endif; ?>
        </div>

        <div class="field">
            <label for="description">Description (facultatif)</label>
            <textarea id="description" name="description" rows="4" maxlength="1000"><?= $e($valeurs['description']) ?></textarea>
            <?php if (isset($erreurs['description'])): ?><span class="error"><?= $e($erreurs['description']) ?></span><?php endif; ?>
        </div>

        <div class="actions">
            <a href="<?= $e($lienAnnuler) ?>">Annuler</a>
            <button type="submit" class="button">Enregistrer</button>
        </div>
    </form>
</div>

<?php if ($produit !== null): ?>
    <!-- Supprimer : formulaire séparé, avec demande de confirmation -->
    <div class="narrow">
        <form method="post" action="<?= $e($url('admin/produits/' . $produit->id . '/supprimer')) ?>" data-confirm="Supprimer ce produit ?">
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <button type="submit" class="button danger">Supprimer ce produit</button>
        </form>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
