<?php
// Mes commandes. Variables : $commandes, $total, $page, $nombreDePages, $filtres
use App\Model\Boutique\Commande;

// Le gestionnaire voit toutes les commandes (lecture seule)
$title = $current_user->isClient() ? 'Mes commandes' : 'Toutes les commandes';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), $title => null]]);
?>
<h1><?= $e($t($title)) ?></h1>

<form class="filters" method="get" action="<?= $e($url('commandes')) ?>">
    <select name="statut">
        <option value=""><?= $e($t('Tous les statuts')) ?></option>
        <?php foreach (Commande::STATUTS as $code => $texte): ?>
            <option value="<?= $e($code) ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>><?= $e($t($texte)) ?></option>
        <?php endforeach; ?>
    </select>
    <label><?= $e($t('Du')) ?> <input type="date" name="du" value="<?= $e($filtres['du']) ?>"></label>
    <label><?= $e($t('Au')) ?> <input type="date" name="au" value="<?= $e($filtres['au']) ?>"></label>
    <button type="submit" class="button secondary"><?= $e($t('Filtrer')) ?></button>
    <a href="<?= $e($url('commandes')) ?>"><?= $e($t('Effacer')) ?></a>
</form>

<?php if ($commandes === []): ?>
    <div class="card empty">
        <p><?= $e($t('Aucune commande à afficher.')) ?></p>
        <p><a class="button" href="<?= $e($url('produits')) ?>"><?= $e($t('Voir le catalogue')) ?></a></p>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th><?= $e($t('N°')) ?></th>
            <?php if (!$current_user->isClient()): ?>
                <th><?= $e($t('Client')) ?></th>
            <?php endif; ?>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'commandes', 'filtres' => $filtres, 'colonne' => 'date', 'titre' => 'Date']); ?></th>
            <th class="right"><?php $this->render('layout/lien_tri', ['chemin' => 'commandes', 'filtres' => $filtres, 'colonne' => 'total', 'titre' => 'Total']); ?></th>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'commandes', 'filtres' => $filtres, 'colonne' => 'statut', 'titre' => 'Statut']); ?></th>
        </tr>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><a href="<?= $e($url('commandes/' . $commande->id)) ?>">#<?= $e($commande->id) ?></a></td>
                <?php if (!$current_user->isClient()): ?>
                    <td><?= $e($commande->client_email) ?></td>
                <?php endif; ?>
                <td><?= $e($date($commande->cree_le)) ?></td>
                <td class="right"><?= $e($prix($commande->total)) ?></td>
                <td><span class="badge statut-<?= $e($commande->statut) ?>"><?= $e($t(Commande::STATUTS[$commande->statut])) ?></span></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'commandes', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
