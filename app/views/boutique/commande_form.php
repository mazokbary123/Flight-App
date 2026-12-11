<?php
// Validation de la commande. Variables : $lignes, $total, $adresse, $erreurs
$title = 'Valider la commande';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Panier' => $url('panier'), 'Commande' => null]]);
?>
<div class="narrow card">
    <h1><?= $e($t('Valider la commande')) ?></h1>

    <?php if (isset($erreurs['panier'])): ?>
        <p class="alert-error" role="alert"><strong><?= $e($t('Erreur :')) ?></strong> <?= $e($erreurs['panier']) ?></p>
    <?php endif; ?>

    <table>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><?= $e($ligne->quantite) ?> × <?= $e($ligne->nom) ?></td>
                <td class="right"><?= $e($prix($ligne->prix * $ligne->quantite)) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th><?= $e($t('Total à payer')) ?></th>
            <th class="right"><?= $e($prix($total)) ?></th>
        </tr>
    </table>

    <form class="stack" method="post" action="<?= $e($url('commande')) ?>" data-once>
        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

        <div class="field">
            <label for="adresse"><?= $e($t('Adresse de livraison')) ?></label>
            <textarea id="adresse" name="adresse" rows="3" required><?= $e($adresse) ?></textarea>
            <?php if (isset($erreurs['adresse'])): ?>
                <span class="error"><?= $e($erreurs['adresse']) ?></span>
            <?php else: ?>
                <span class="hint"><?= $e($t('Lot, quartier, ville (10 à 255 caractères).')) ?></span>
            <?php endif; ?>
        </div>

        <div class="actions">
            <a href="<?= $e($url('panier')) ?>"><?= $e($t('Annuler')) ?></a>
            <button type="submit" class="button"><?= $e($t('Confirmer la commande')) ?></button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
