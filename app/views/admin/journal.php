<?php
// Admin : journal des actions sensibles. Variables : $lignes, $total, $page, $nombreDePages, $filtres
use App\Model\Boutique\JournalAction;

$title = 'Journal';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Administration : journal' => null]]);
?>
<h1>Journal des actions</h1>

<form class="filters" method="get" action="<?= $e($url('admin/journal')) ?>">
    <input type="search" name="q" value="<?= $e($filtres['q']) ?>" placeholder="E-mail de l'utilisateur…">
    <select name="action" aria-label="Action">
        <option value="">Toutes les actions</option>
        <?php foreach (JournalAction::ACTIONS as $code => $texte): ?>
            <option value="<?= $e($code) ?>" <?= $filtres['action'] === $code ? 'selected' : '' ?>><?= $e($texte) ?></option>
        <?php endforeach; ?>
    </select>
    <label>Du <input type="date" name="du" value="<?= $e($filtres['du']) ?>"></label>
    <label>Au <input type="date" name="au" value="<?= $e($filtres['au']) ?>"></label>
    <button type="submit" class="button secondary">Rechercher</button>
    <a href="<?= $e($url('admin/journal')) ?>">Effacer</a>
</form>

<?php if ($lignes === []): ?>
    <div class="card empty"><p>Aucune action à afficher.</p></div>
<?php else: ?>
    <p class="muted"><?= $e($total) ?> action(s)</p>
    <table>
        <tr>
            <th>Date</th>
            <th>Action</th>
            <th>Utilisateur</th>
            <th>Détail</th>
        </tr>
        <?php foreach ($lignes as $ligne): ?>
            <tr>
                <td><?= $e($date($ligne->cree_le)) ?></td>
                <td><?= $e(JournalAction::ACTIONS[$ligne->action] ?? $ligne->action) ?></td>
                <td><?= $e($ligne->email) ?></td>
                <td><?= $e($ligne->adresse_ip !== '' ? 'IP ' . $ligne->adresse_ip : $ligne->detail) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'admin/journal', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
