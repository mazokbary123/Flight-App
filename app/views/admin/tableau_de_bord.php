<?php
// Admin : tableau de bord. Variables : $indicateurs, $commandesParStatut, $alertes, $commandesRecentes, $ventesParJour, $periode, $periodes
$title = 'Tableau de bord';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Tableau de bord' => null]]);

$labelsPeriode = [7 => '7 jours', 30 => '30 jours', 90 => '90 jours', 0 => 'Tout'];
$labelsStatut = ['en_attente' => 'En attente', 'expediee' => 'Expediee', 'livree' => 'Livree', 'annulee' => 'Annulee'];
?>

<div class="page-head">
    <h1>Tableau de bord</h1>
    <form class="filters" method="get" action="<?= $e($url('admin/tableau-de-bord')) ?>">
        <label for="periode">Periode :</label>
        <select name="periode" id="periode" onchange="this.form.submit()">
            <?php foreach ($periodes as $p): ?>
                <option value="<?= $e($p) ?>"<?= $p === $periode ? ' selected' : '' ?>><?= $e($labelsPeriode[$p] ?? $p) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="dashboard-kpi">
    <div class="card kpi">
        <span class="kpi-value"><?= $e($indicateurs['produits_actifs']) ?></span>
        <span class="kpi-label">Produits actifs</span>
        <a href="<?= $e($url('admin/produits')) ?>">Voir les produits</a>
    </div>
    <div class="card kpi">
        <span class="kpi-value"><?= $e($indicateurs['commandes']) ?></span>
        <span class="kpi-label">Commandes</span>
        <a href="<?= $e($url('admin/commandes')) ?>">Voir les commandes</a>
    </div>
    <div class="card kpi">
        <span class="kpi-value"><?= $e($prix($indicateurs['chiffre_affaires'])) ?></span>
        <span class="kpi-label">Chiffre d'affaires</span>
    </div>
    <div class="card kpi">
        <span class="kpi-value"><?= $e($indicateurs['clients']) ?></span>
        <span class="kpi-label">Clients inscrits</span>
        <a href="<?= $e($url('admin/utilisateurs')) ?>">Voir les comptes</a>
    </div>
</div>

<?php if ($alertes['en_attente'] > 0 || $alertes['rupture'] > 0 || $alertes['stock_bas'] !== []): ?>
<div class="card">
    <h2>Alertes</h2>
    <ul class="alertes-list">
        <?php if ($alertes['en_attente'] > 0): ?>
            <li class="alerte-warn">
                <strong><?= $e($alertes['en_attente']) ?></strong> commande(s) en attente de traitement.
                <a href="<?= $e($url('admin/commandes', ['statut' => 'en_attente'])) ?>">Traiter</a>
            </li>
        <?php endif; ?>
        <?php if ($alertes['rupture'] > 0): ?>
            <li class="alerte-danger">
                <strong><?= $e($alertes['rupture']) ?></strong> produit(s) en rupture de stock.
                <a href="<?= $e($url('admin/produits', ['dispo' => '0'])) ?>">Voir</a>
            </li>
        <?php endif; ?>
        <?php foreach ($alertes['stock_bas'] as $produit): ?>
            <li class="alerte-warn">
                <strong><?= $e($produit['nom']) ?></strong> : plus que <?= $e($produit['stock']) ?> en stock.
                <a href="<?= $e($url('admin/produits/' . $produit['id'] . '/modifier')) ?>">Modifier</a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($commandesParStatut !== []): ?>
<div class="card">
    <h2>Commandes par statut<?= $periode > 0 ? ' (' . $e($labelsPeriode[$periode]) . ')' : '' ?></h2>
    <div class="statut-bars">
        <?php foreach ($commandesParStatut as $ligne): ?>
            <div class="statut-row">
                <span class="statut-label badge<?= $ligne['statut'] === 'annulee' ? ' out' : '' ?>"><?= $e($labelsStatut[$ligne['statut']] ?? $ligne['statut']) ?></span>
                <span class="statut-count"><?= $e($ligne['nombre']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($ventesParJour !== []): ?>
<div class="card">
    <h2>Ventes par jour (<?= $e($labelsPeriode[$periode]) ?>)</h2>
    <table>
        <tr>
            <th>Jour</th>
            <th class="right">Commandes</th>
            <th class="right">Montant</th>
        </tr>
        <?php foreach ($ventesParJour as $jour): ?>
            <tr>
                <td><?= $e($date($jour['jour'] . ' 00:00:00')) ?></td>
                <td class="right"><?= $e($jour['nombre']) ?></td>
                <td class="right"><?= $e($prix($jour['total'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<div class="card">
    <h2>Dernieres commandes</h2>
    <?php if ($commandesRecentes === []): ?>
    <p class="empty muted">Aucune commande pour le moment.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>#</th>
            <th>Client</th>
            <th>Statut</th>
            <th class="right">Total</th>
            <th>Date</th>
        </tr>
        <?php foreach ($commandesRecentes as $commande): ?>
            <tr>
                <td><a href="<?= $e($url('admin/commandes')) ?>"><?= $e($commande['id']) ?></a></td>
                <td><?= $e($commande['client_email']) ?></td>
                <td><span class="badge<?= $commande['statut'] === 'annulee' ? ' out' : '' ?>"><?= $e($labelsStatut[$commande['statut']] ?? $commande['statut']) ?></span></td>
                <td class="right"><?= $e($prix($commande['total'])) ?></td>
                <td><?= $e($date($commande['cree_le'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Raccourcis</h2>
    <div class="dashboard-shortcuts">
        <a href="<?= $e($url('admin/produits/nouveau')) ?>" class="button">Nouveau produit</a>
        <a href="<?= $e($url('admin/commandes')) ?>" class="button secondary">Commandes</a>
        <a href="<?= $e($url('admin/corbeille')) ?>" class="button secondary">Corbeille<?php if ($indicateurs['produits_corbeille'] > 0): ?> (<?= $e($indicateurs['produits_corbeille']) ?>)<?php endif; ?></a>
        <a href="<?= $e($url('admin/utilisateurs')) ?>" class="button secondary">Utilisateurs</a>
    </div>
</div>

<style nonce="<?= $e($csp_nonce) ?>">
    .dashboard-kpi { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
    .kpi { text-align: center; display: flex; flex-direction: column; gap: 0.25rem; }
    .kpi-value { font-size: 1.75rem; font-weight: 700; color: var(--accent); }
    .kpi-label { color: var(--muted); font-size: 0.9rem; }
    .kpi a { font-size: 0.85rem; }
    .alertes-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.5rem; }
    .alertes-list li { padding: 0.5rem 0.75rem; border-radius: 6px; }
    .alerte-warn { background: #fef3c7; border: 1px solid #fcd34d; }
    .alerte-danger { background: #fef2f2; border: 1px solid #fecaca; }
    .statut-bars { display: flex; flex-direction: column; gap: 0.5rem; }
    .statut-row { display: flex; align-items: center; gap: 0.75rem; }
    .statut-count { font-weight: 700; }
    .dashboard-shortcuts { display: flex; flex-wrap: wrap; gap: 0.5rem; }
</style>

<?php require __DIR__ . '/../layout/footer.php'; ?>
