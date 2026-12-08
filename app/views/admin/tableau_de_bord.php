<?php
// Admin : tableau de bord. Variables : $indicateurs, $commandesParStatut, $alertes, $commandesRecentes, $ventesParJour, $periode, $periodes, $du (1er jour de la période)
use App\Model\Boutique\Commande;

$title = 'Tableau de bord';
require __DIR__ . '/../layout/header.php';
$this->render('layout/fil_ariane', ['liens' => ['Accueil' => $url(''), 'Tableau de bord' => null]]);

$labelsPeriode = [7 => '7 jours', 30 => '30 jours', 90 => '90 jours', 0 => 'Depuis le début'];

// Plus grande valeur de chaque graphique : la plus grande barre prend toute la largeur
$maxStatut = max(array_merge([1], array_column($commandesParStatut, 'nombre')));
$maxJour = max(array_merge([1], array_column($ventesParJour, 'total')));
?>

<div class="page-head">
    <h1>Tableau de bord</h1>
    <!-- Pas de JavaScript : on choisit la période puis on clique sur « Afficher » -->
    <form class="filters" method="get" action="<?= $e($url('admin/tableau-de-bord')) ?>">
        <label for="periode">Période :</label>
        <select name="periode" id="periode">
            <?php foreach ($periodes as $p): ?>
                <option value="<?= $e($p) ?>"<?= $p === $periode ? ' selected' : '' ?>><?= $e($labelsPeriode[$p] ?? $p) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="button secondary">Afficher</button>
    </form>
</div>

<div class="dashboard-kpi">
    <div class="card kpi">
        <span class="kpi-value"><?= $e($indicateurs['commandes_jour']) ?></span>
        <span class="kpi-label">Commandes aujourd'hui</span>
    </div>
    <div class="card kpi">
        <span class="kpi-value"><?= $e($prix($indicateurs['chiffre_affaires'])) ?></span>
        <span class="kpi-label">Chiffre d'affaires (<?= $e($labelsPeriode[$periode]) ?>)</span>
    </div>
    <div class="card kpi">
        <span class="kpi-value"><?= $e($indicateurs['commandes']) ?></span>
        <span class="kpi-label">Commandes (<?= $e($labelsPeriode[$periode]) ?>)</span>
        <!-- Même période que ce chiffre : la liste affiche le même total -->
        <a href="<?= $e($url('admin/commandes', $du !== '' ? ['du' => $du] : [])) ?>">Voir ces commandes</a>
    </div>
    <div class="card kpi">
        <span class="kpi-value"><?= $e($indicateurs['produits_actifs']) ?></span>
        <span class="kpi-label">Produits actifs</span>
        <a href="<?= $e($url('admin/produits')) ?>">Voir les produits</a>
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
                ⚠ <strong><?= $e($alertes['en_attente']) ?></strong> commande(s) en attente de traitement.
                <a href="<?= $e($url('admin/commandes', ['statut' => 'en_attente'])) ?>">Traiter</a>
            </li>
        <?php endif; ?>
        <?php if ($alertes['rupture'] > 0): ?>
            <li class="alerte-danger">
                ⚠ <strong><?= $e($alertes['rupture']) ?></strong> produit(s) en rupture de stock.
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

<div class="dashboard-deux">
    <div class="card">
        <h2>Ventes par jour (<?= $e($labelsPeriode[$periode]) ?>)</h2>
        <?php if ($periode === 0): ?>
            <p class="muted">Choisissez 7, 30 ou 90 jours pour voir les ventes jour par jour.</p>
        <?php elseif ($ventesParJour === []): ?>
            <p class="muted">Aucune vente sur cette période.</p>
        <?php else: ?>
            <!-- Graphique en barres : une barre par jour, avec le montant écrit à côté -->
            <ul class="graphique">
                <?php foreach ($ventesParJour as $jour): ?>
                    <li>
                        <span class="graphique-label"><?= $e(date('d/m', (int) strtotime($jour['jour']))) ?></span>
                        <progress class="barre" max="<?= $e($maxJour) ?>" value="<?= $e($jour['total']) ?>"></progress>
                        <span class="graphique-valeur"><?= $e($prix($jour['total'])) ?> · <?= $e($jour['nombre']) ?> cde</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Commandes par statut (<?= $e($labelsPeriode[$periode]) ?>)</h2>
        <?php if ($commandesParStatut === []): ?>
            <p class="muted">Aucune commande sur cette période.</p>
        <?php else: ?>
            <ul class="graphique">
                <?php foreach ($commandesParStatut as $ligne): ?>
                    <li>
                        <span class="graphique-label"><span class="badge statut-<?= $e($ligne['statut']) ?>"><?= $e(Commande::STATUTS[$ligne['statut']] ?? $ligne['statut']) ?></span></span>
                        <progress class="barre" max="<?= $e($maxStatut) ?>" value="<?= $e($ligne['nombre']) ?>"></progress>
                        <span class="graphique-valeur"><?= $e($ligne['nombre']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Dernières commandes</h2>
    <?php if ($commandesRecentes === []): ?>
        <p class="empty muted">Aucune commande pour le moment.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>N°</th>
                <th>Client</th>
                <th>Statut</th>
                <th class="right">Total</th>
                <th>Date</th>
            </tr>
            <?php foreach ($commandesRecentes as $commande): ?>
                <tr>
                    <td><a href="<?= $e($url('commandes/' . $commande['id'])) ?>">#<?= $e($commande['id']) ?></a></td>
                    <td><?= $e($commande['client_email']) ?></td>
                    <td><span class="badge statut-<?= $e($commande['statut']) ?>"><?= $e(Commande::STATUTS[$commande['statut']] ?? $commande['statut']) ?></span></td>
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
        <a href="<?= $e($url('admin/utilisateurs')) ?>" class="button secondary">Autorisations</a>
    </div>
</div>

<style nonce="<?= $e($csp_nonce) ?>">
    .dashboard-kpi { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
    .kpi { text-align: center; display: flex; flex-direction: column; gap: 0.25rem; margin: 0; }
    .kpi-value { font-size: 1.6rem; font-weight: 700; color: var(--accent); }
    .kpi-label { color: var(--muted); font-size: 0.9rem; }
    .kpi a { font-size: 0.85rem; }
    .alertes-list { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.5rem; }
    .alertes-list li { padding: 0.5rem 0.75rem; border-radius: 6px; }
    .alerte-warn { background: #fef3c7; border: 1px solid #fcd34d; }
    .alerte-danger { background: #fef2f2; border: 1px solid #fecaca; }
    .dashboard-deux { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; }
    .dashboard-deux .card { margin: 0 0 1rem; }
    .graphique { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 0.6rem; }
    .graphique li { display: grid; grid-template-columns: 6.5rem 1fr auto; align-items: center; gap: 0.6rem; }
    .graphique-label { font-size: 0.9rem; }
    .graphique-valeur { font-size: 0.85rem; color: var(--muted); white-space: nowrap; }
    .dashboard-shortcuts { display: flex; flex-wrap: wrap; gap: 0.5rem; }
</style>

<?php require __DIR__ . '/../layout/footer.php'; ?>
