<?php
// Validation de la commande. Variables : $lignes, $total, $adresse, $erreurs
$title = 'Valider la commande';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Panier' => $url('panier'), 'Commande' => null]]);
?>
<div class="narrow card">
    <h1>Valider la commande</h1>

    <?php if (isset($erreurs['panier'])): ?>
        <p class="alert-error" role="alert"><strong>Erreur :</strong> <?= $e($erreurs['panier']) ?></p>
    <?php endif; ?>

    <table>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><?= $e($ligne->quantite) ?> × <?= $e($ligne->nom) ?></td>
                <td class="right"><?= $e($prix($ligne->prix * $ligne->quantite)) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th>Total à payer</th>
            <th class="right"><?= $e($prix($total)) ?></th>
        </tr>
    </table>

    <form class="stack" method="post" action="<?= $e($url('commande')) ?>" data-once>
        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

        <div class="field">
            <label for="adresse">Adresse de livraison</label>
            <textarea id="adresse" name="adresse" rows="3" required><?= $e($adresse) ?></textarea>
            <?php if (isset($erreurs['adresse'])): ?>
                <span class="error"><?= $e($erreurs['adresse']) ?></span>
            <?php else: ?>
                <span class="hint">Lot, quartier, ville (10 à 255 caractères).</span>
            <?php endif; ?>
        </div>

        <div class="actions">
            <a href="<?= $e($url('panier')) ?>">Annuler</a>
            <button type="submit" class="button">Confirmer la commande</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
