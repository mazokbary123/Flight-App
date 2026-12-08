<?php
// Mes commandes. Variables : $commandes, $total, $page, $nombreDePages, $filtres
use App\Model\Boutique\Commande;

// Le gestionnaire voit toutes les commandes (lecture seule)
$title = $current_user->isClient() ? 'Mes commandes' : 'Toutes les commandes';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), $title => null]]);
?>
<h1><?= $e($title) ?></h1>

<form class="filters" method="get" action="<?= $e($url('commandes')) ?>">
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (Commande::STATUTS as $code => $texte): ?>
            <option value="<?= $e($code) ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>><?= $e($texte) ?></option>
        <?php endforeach; ?>
    </select>
    <label>Du <input type="date" name="du" value="<?= $e($filtres['du']) ?>"></label>
    <label>Au <input type="date" name="au" value="<?= $e($filtres['au']) ?>"></label>
    <button type="submit" class="button secondary">Filtrer</button>
    <a href="<?= $e($url('commandes')) ?>">Effacer</a>
</form>

<?php if ($commandes === []): ?>
    <div class="card empty">
        <p>Aucune commande à afficher.</p>
        <p><a class="button" href="<?= $e($url('produits')) ?>">Voir le catalogue</a></p>
    </div>
<?php else: ?>
    <table>
        <tr>
            <th>N°</th>
            <?php if (!$current_user->isClient()): ?>
                <th>Client</th>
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
                <td><span class="badge statut-<?= $e($commande->statut) ?>"><?= $e(Commande::STATUTS[$commande->statut]) ?></span></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'commandes', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
