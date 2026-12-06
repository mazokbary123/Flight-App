<?php
// Panier. Variables : $lignes, $total, $erreurs et $saisies ([id produit => ...])
$title = 'Panier';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Panier' => null]]);
?>
<h1>Panier</h1>

<?php if ($lignes === []): ?>
    <div class="card empty">
        <p>Votre panier est vide.</p>
        <p><a class="button" href="<?= $e($url('produits')) ?>">Voir le catalogue</a></p>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th>Produit</th>
            <th class="right">Prix</th>
            <th>Quantité</th>
            <th class="right">Sous-total</th>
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
                        <button type="submit" class="button secondary">Modifier</button>
                    </form>
                    <?php if (isset($erreurs[$id])): ?>
                        <div class="error"><?= $e($erreurs[$id]) ?></div>
                    <?php endif; ?>
                </td>
                <td class="right"><?= $e($prix($ligne->prix * $ligne->quantite)) ?></td>
                <td>
                    <form class="inline" method="post" action="<?= $e($url('panier/' . $id . '/retirer')) ?>">
                        <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                        <button type="submit" class="link-button">Retirer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

        <tr>
            <th colspan="3" class="right">Total</th>
            <th class="right"><?= $e($prix($total)) ?></th>
            <th></th>
        </tr>
    </table>

    <div class="actions card">
        <a href="<?= $e($url('produits')) ?>">← Continuer mes achats</a>
        <a class="button" href="<?= $e($url('commande')) ?>">Passer la commande</a>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
