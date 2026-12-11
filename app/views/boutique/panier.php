<?php
// Panier. Variables : $lignes, $total, $erreurs et $saisies ([id produit => ...])
$title = 'Panier';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Panier' => null]]);
?>
<h1><?= $e($t('Panier')) ?></h1>

<?php if ($lignes === []): ?>
    <div class="card empty">
        <p><?= $e($t('Votre panier est vide.')) ?></p>
        <p><a class="button" href="<?= $e($url('produits')) ?>"><?= $e($t('Voir le catalogue')) ?></a></p>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th><?= $e($t('Produit')) ?></th>
            <th class="right"><?= $e($t('Prix')) ?></th>
            <th><?= $e($t('Quantité')) ?></th>
            <th class="right"><?= $e($t('Sous-total')) ?></th>
            <th></th>
        </tr>

        <?php foreach ($lignes as $ligne): ?>
            <?php $id = $ligne->produit_id; ?>
            <tr>
                <td><a href="<?= $e($url('produits/' . $id)) ?>"><?= $e($ligne->nom) ?></a></td>
                <td class="right"><?= $e($prix($ligne->prix)) ?></td>
                <td>
                    <form class="inline" method="post" action="<?= $e($url('panier/' . $id)) ?>" data-once>
                        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                        <input class="qty" name="quantite" type="number" min="1" max="<?= $e($ligne->stock) ?>"
                               value="<?= $e($saisies[$id] ?? $ligne->quantite) ?>">
                        <button type="submit" class="button secondary"><?= $e($t('Modifier')) ?></button>
                    </form>
                    <?php if (isset($erreurs[$id])): ?>
                        <div class="error"><?= $e($erreurs[$id]) ?></div>
                    <?php endif; ?>
                </td>
                <td class="right"><?= $e($prix($ligne->prix * $ligne->quantite)) ?></td>
                <td>
                    <form class="inline" method="post" action="<?= $e($url('panier/' . $id . '/retirer')) ?>">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                        <button type="submit" class="link-button"><?= $e($t('Retirer')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

        <tr>
            <th colspan="3" class="right"><?= $e($t('Total')) ?></th>
            <th class="right"><?= $e($prix($total)) ?></th>
            <th></th>
        </tr>
    </table>

    <div class="actions card">
        <a href="<?= $e($url('produits')) ?>"><?= $e($t('← Continuer mes achats')) ?></a>
        <a class="button" href="<?= $e($url('commande')) ?>"><?= $e($t('Passer la commande')) ?></a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
