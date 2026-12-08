<?php
// Admin : toutes les commandes. Variables : $commandes, $total, $page, $nombreDePages, $filtres
use App\Model\Boutique\Commande;

$title = 'Toutes les commandes';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Administration : commandes' => null]]);
?>
<h1>Toutes les commandes</h1>

<form class="filters" method="get" action="<?= $e($url('admin/commandes')) ?>">
    <input type="search" name="q" value="<?= $e($filtres['q']) ?>" placeholder="E-mail du client…">
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (Commande::STATUTS as $code => $texte): ?>
            <option value="<?= $e($code) ?>" <?= $filtres['statut'] === $code ? 'selected' : '' ?>><?= $e($texte) ?></option>
        <?php endforeach; ?>
    </select>
    <label>Du <input type="date" name="du" value="<?= $e($filtres['du']) ?>"></label>
    <label>Au <input type="date" name="au" value="<?= $e($filtres['au']) ?>"></label>
    <input type="hidden" name="tri" value="<?= $e($filtres['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= $e($filtres['ordre']) ?>">
    <button type="submit" class="button secondary">Rechercher</button>
    <a href="<?= $e($url('admin/commandes')) ?>">Effacer</a>
</form>

<?php if ($commandes === []): ?>
    <div class="card empty"><p>Aucune commande à afficher.</p></div>
<?php else: ?>
    <p class="muted"><?= $e($total) ?> commande(s)</p>
    <table>
        <tr>
            <th>N°</th>
            <th>Client</th>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/commandes', 'filtres' => $filtres, 'colonne' => 'date', 'titre' => 'Date']); ?></th>
            <th class="right"><?php $this->render('layout/lien_tri', ['chemin' => 'admin/commandes', 'filtres' => $filtres, 'colonne' => 'total', 'titre' => 'Total']); ?></th>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/commandes', 'filtres' => $filtres, 'colonne' => 'statut', 'titre' => 'Statut']); ?></th>
        </tr>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><a href="<?= $e($url('commandes/' . $commande->id)) ?>">#<?= $e($commande->id) ?></a></td>
                <td><?= $e($commande->client_email) ?></td>
                <td><?= $e($date($commande->cree_le)) ?></td>
                <td class="right"><?= $e($prix($commande->total)) ?></td>
                <td><span class="badge statut-<?= $e($commande->statut) ?>"><?= $e(Commande::STATUTS[$commande->statut]) ?></span></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'admin/commandes', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
