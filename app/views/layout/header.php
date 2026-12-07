<?php
// Haut de chaque page : styles + menu. Le menu dépend du rôle (les liens admin ne s'affichent que pour un admin).
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title) ?> · Flight-App</title>
    <style nonce="<?= $e($csp_nonce) ?>">
        :root {
            --bg: #f6f7f9; --panel: #fff; --text: #1f2937; --muted: #6b7280;
            --border: #e5e7eb; --accent: #2563eb; --danger: #dc2626;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
               background: var(--bg); color: var(--text); line-height: 1.5; }
        a { color: var(--accent); }

        /* En-tête et menu */
        header { display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem 1rem; padding: 0.75rem 1.5rem;
                 background: var(--panel); border-bottom: 1px solid var(--border); }
        header .brand { font-weight: 700; color: var(--text); text-decoration: none; margin-right: auto; }
        header nav { display: flex; flex-wrap: wrap; gap: 0.25rem 1rem; align-items: center; }
        header form { margin: 0; }

        /* Mise en page */
        main { max-width: 960px; margin: 1.5rem auto 3rem; padding: 0 1rem; }
        .narrow { max-width: 460px; margin-left: auto; margin-right: auto; }
        .card { background: var(--panel); border: 1px solid var(--border); border-radius: 8px;
                padding: 1.25rem; margin-bottom: 1rem; }
        h1 { margin: 0 0 1rem; font-size: 1.5rem; }
        h2 { margin: 0 0 0.5rem; font-size: 1.15rem; }
        .muted { color: var(--muted); font-size: 0.9rem; }
        .center { text-align: center; }
        .right { text-align: right; }
        .breadcrumb { font-size: 0.9rem; color: var(--muted); margin-bottom: 1rem; }
        .breadcrumb a { color: var(--muted); }
        .page-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .page-head h1 { margin: 0; }

        /* Erreur affichée dans un formulaire */
        .alert-error { margin: 0 0 1rem; padding: 0.75rem 1rem; border: 1px solid #fecaca; border-radius: 6px; background: #fef2f2; }
        .alert-success { margin: 0 0 1rem; padding: 0.75rem 1rem; border: 1px solid #bbf7d0; border-radius: 6px; background: #f0fdf4; }
        /* Icône en plus de la couleur : le message se comprend même sans voir les couleurs */
        .alert-error::before { content: "⚠ "; }
        .alert-success::before { content: "✓ "; }

        /* Formulaires */
        form.stack { display: flex; flex-direction: column; gap: 1rem; }
        form.inline { display: inline-flex; gap: 0.4rem; align-items: center; margin: 0; }
        .field { display: flex; flex-direction: column; gap: 0.25rem; }
        .field label { font-weight: 600; }
        input, select, textarea { padding: 0.45rem 0.6rem; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; background: #fff; }
        input:focus, select:focus, textarea:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
        [aria-invalid="true"] { border-color: var(--danger); }
        input.qty { width: 5rem; }
        .hint { color: var(--muted); font-size: 0.85rem; }
        .error { color: var(--danger); font-size: 0.9rem; }
        .actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .button { display: inline-block; background: var(--accent); color: #fff; border: 0; border-radius: 6px;
                  padding: 0.5rem 1rem; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        .button.secondary { background: #fff; color: var(--text); border: 1px solid #d1d5db; }
        .button.danger { background: var(--danger); }
        .button:disabled { opacity: 0.6; cursor: wait; }
        .link-button { background: none; border: 0; padding: 0; font: inherit; color: var(--accent);
                       text-decoration: underline; cursor: pointer; }

        /* Listes */
        .filters { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; margin-bottom: 1rem; }
        .filters input[type="search"] { flex: 1 1 14rem; }
        table { width: 100%; border-collapse: collapse; background: var(--panel); }
        th, td { padding: 0.55rem 0.6rem; border-bottom: 1px solid var(--border); text-align: left; vertical-align: middle; }
        th a { color: var(--text); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
        .grid .card { margin: 0; display: flex; flex-direction: column; gap: 0.25rem; }
        .price { font-weight: 700; }
        .badge { display: inline-block; padding: 0.05rem 0.5rem; border-radius: 999px; background: #eef2ff; font-size: 0.85rem; }
        .badge.out { background: #fee2e2; }
        .pagination { display: flex; gap: 0.75rem; align-items: center; justify-content: center; margin-top: 1rem; }
        .empty { padding: 2rem; text-align: center; }
        code { background: #f3f4f6; padding: 0.1rem 0.35rem; border-radius: 4px; }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="<?= $e($base_url) ?>">Flight-App · Boutique</a>
        <nav>
            <?php if ($current_user !== null): ?>
                <?php if ($current_user->isAdmin()): ?>
                    <!-- Menu administrateur -->
                    <a href="<?= $e($url('admin/tableau-de-bord')) ?>">Tableau de bord</a>
                    <a href="<?= $e($url('admin/produits')) ?>">Produits</a>
                    <a href="<?= $e($url('admin/corbeille')) ?>">Corbeille</a>
                    <a href="<?= $e($url('admin/commandes')) ?>">Commandes</a>
                    <a href="<?= $e($url('admin/utilisateurs')) ?>">Autorisations</a>
                <?php else: ?>
                    <!-- Menu client -->
                    <a href="<?= $e($url('')) ?>">Accueil</a>
                    <a href="<?= $e($url('produits')) ?>">Catalogue</a>
                    <a href="<?= $e($url('panier')) ?>">Panier</a>
                    <a href="<?= $e($url('commandes')) ?>">Mes commandes</a>
                <?php endif; ?>
                <a href="<?= $e($url('account')) ?>">Mon compte</a>
                <form method="post" action="<?= $e($url('logout')) ?>">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                    <button type="submit" class="link-button">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a href="<?= $e($url('login')) ?>">Connexion</a>
                <a href="<?= $e($url('register')) ?>">Créer un compte</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <?php // Besoin 10 : message de retour après une action (texte + icône, pas seulement une couleur) ?>
        <?php foreach ($messages_flash ?? [] as $messageFlash): ?>
            <?php if ($messageFlash['type'] === 'succes'): ?>
                <p class="alert-success" role="status"><strong>Succès :</strong> <?= $e($messageFlash['texte']) ?></p>
            <?php else: ?>
                <p class="alert-error" role="alert"><strong>Erreur :</strong> <?= $e($messageFlash['texte']) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
