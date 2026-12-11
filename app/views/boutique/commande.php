<?php
// Détail d'une commande. Variables : $commande, $lignes, $historique, $estAdmin, $peutAnnuler, $statutsSuivants, $erreur
use App\Model\Boutique\Commande;

$title = $t('Commande') . ' #' . $commande->id;
if ($estAdmin) {
    $lienListe = $url('admin/commandes');
    $titreListe = 'Toutes les commandes';
} else {
    $lienListe = $url('commandes');
    $titreListe = $current_user->isClient() ? 'Mes commandes' : 'Toutes les commandes';
}
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), $titreListe => $lienListe, $title => null]]);
?>
<div class="card">
    <h1><?= $e($title) ?></h1>

    <?php if ($erreur !== ''): ?>
        <p class="alert-error" role="alert"><strong><?= $e($t('Erreur :')) ?></strong> <?= $e($erreur) ?></p>
    <?php endif; ?>

    <p><?= $e($t('Statut')) ?> : <span class="badge statut-<?= $e($commande->statut) ?>"><?= $e($t(Commande::STATUTS[$commande->statut])) ?></span></p>
    <p><?= $e($t('Passée le')) ?> <?= $e($date($commande->cree_le)) ?> par <?= $e($commande->client_email) ?>
        <?php if ($estAdmin && $commande->estEnRetard()): ?><span class="badge out">⚠ <?= $e($t('En retard')) ?></span><?php endif; ?></p>
    <p><?= $e($t('Livraison')) ?> : <?= $e($commande->adresse) ?></p>

    <table>
        <tr>
            <th><?= $e($t('Produit')) ?></th>
            <th class="right"><?= $e($t('Prix unitaire')) ?></th>
            <th class="right"><?= $e($t('Quantité')) ?></th>
            <th class="right"><?= $e($t('Sous-total')) ?></th>
        </tr>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><a href="<?= $e($url('produits/' . $ligne->produit_id)) ?>"><?= $e($ligne->nom) ?></a></td>
                <td class="right"><?= $e($prix($ligne->prix_unitaire)) ?></td>
                <td class="right"><?= $e($ligne->quantite) ?></td>
                <td class="right"><?= $e($prix($ligne->sousTotal())) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th colspan="3" class="right"><?= $e($t('Total')) ?></th>
            <th class="right"><?= $e($prix($commande->total)) ?></th>
        </tr>
    </table>
</div>

<!-- Actions : affichées seulement si l'utilisateur en a le droit -->
<?php if ($statutsSuivants !== []): ?>
    <div class="card">
        <form class="inline" method="post" action="<?= $e($url('admin/commandes/' . $commande->id . '/statut')) ?>" data-once>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <label for="statut"><?= $e($t('Nouveau statut')) ?></label>
            <select id="statut" name="statut">
                <?php foreach ($statutsSuivants as $code): ?>
                    <option value="<?= $e($code) ?>"><?= $e($t(Commande::STATUTS[$code])) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button"><?= $e($t('Mettre à jour')) ?></button>
        </form>
    </div>
<?php endif; ?>

<?php if ($peutAnnuler): ?>
    <div class="card">
        <form class="inline" method="post" action="<?= $e($url('commandes/' . $commande->id . '/annuler')) ?>" data-confirm="<?= $e($t('Annuler cette commande ?')) ?>">
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <button type="submit" class="button danger"><?= $e($t('Annuler la commande')) ?></button>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <h2><?= $e($t('Historique')) ?></h2>
    <ul>
        <?php foreach ($historique as $etape): ?>
            <li>
                <?= $e($date($etape->cree_le)) ?> —
                <?php if ($etape->ancien_statut !== null): ?><?= $e($t(Commande::STATUTS[$etape->ancien_statut])) ?> → <?php endif; ?><?= $e($t(Commande::STATUTS[$etape->statut])) ?>
                <span class="muted">(<?= $e($etape->auteur_email) ?>)</span>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<p><a href="<?= $e($lienListe) ?>"><?= $e($t('← Retour à la liste')) ?></a></p>

<?php require __DIR__ . '/../layout/footer.php'; ?>
