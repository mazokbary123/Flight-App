<?php
// Admin : page « Autorisations ». Variables : $comptes, $total, $page, $nombreDePages, $filtres, $moi, $erreurs
use App\Model\Auth\User;

$title = 'Autorisations';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Administration : autorisations' => null]]);
?>
<h1><?= $e($t('Autorisations')) ?></h1>
<p class="muted">
    Un <strong>client</strong> achète et voit ses propres commandes.
    Un <strong>administrateur</strong> gère aussi les produits, toutes les commandes et les rôles.
</p>

<form class="filters" method="get" action="<?= $e($url('admin/utilisateurs')) ?>">
    <input type="search" name="q" value="<?= $e($filtres['q']) ?>" placeholder="E-mail…">
    <select name="role">
        <option value="">Tous les rôles</option>
        <?php foreach (User::ROLES as $code => $texte): ?>
            <option value="<?= $e($code) ?>" <?= $filtres['role'] === $code ? 'selected' : '' ?>><?= $e($texte) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="hidden" name="tri" value="<?= $e($filtres['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= $e($filtres['ordre']) ?>">
    <button type="submit" class="button secondary"><?= $e($t('Rechercher')) ?></button>
    <a href="<?= $e($url('admin/utilisateurs')) ?>"><?= $e($t('Effacer')) ?></a>
</form>

<?php if ($comptes === []): ?>
    <div class="card empty"><p>Aucun compte ne correspond à votre recherche.</p></div>
<?php else: ?>
    <table>
        <tr>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/utilisateurs', 'filtres' => $filtres, 'colonne' => 'email', 'titre' => 'E-mail']); ?></th>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/utilisateurs', 'filtres' => $filtres, 'colonne' => 'role', 'titre' => 'Rôle']); ?></th>
            <th><?php $this->render('layout/lien_tri', ['chemin' => 'admin/utilisateurs', 'filtres' => $filtres, 'colonne' => 'date', 'titre' => 'Inscrit le']); ?></th>
            <th>Changer le rôle</th>
        </tr>
        <?php foreach ($comptes as $compte): ?>
            <tr>
                <td><?= $e($compte->email) ?></td>
                <td><span class="badge"><?= $e(User::ROLES[$compte->role]) ?></span></td>
                <td><?= $e($date($compte->cree_le)) ?></td>
                <td>
                    <?php if ($compte->id === $moi->id): ?>
                        <span class="muted">(vous)</span>
                    <?php else: ?>
                        <!-- Le formulaire renvoie vers la même liste (mêmes filtres, même page) -->
                        <form class="inline" method="post" action="<?= $e($url('admin/utilisateurs/' . $compte->id . '/role', $filtres + ['page' => $page])) ?>" data-once>
                            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                            <select name="role">
                                <?php foreach (User::ROLES as $code => $texte): ?>
                                    <option value="<?= $e($code) ?>" <?= $compte->role === $code ? 'selected' : '' ?>><?= $e($texte) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="button secondary">Enregistrer</button>
                        </form>
                    <?php endif; ?>
                    <?php if (isset($erreurs[$compte->id])): ?>
                        <div class="error"><?= $e($erreurs[$compte->id]) ?></div>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <?php $this->render('layout/pagination', ['chemin' => 'admin/utilisateurs', 'filtres' => $filtres, 'page' => $page, 'nombreDePages' => $nombreDePages]); ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>
