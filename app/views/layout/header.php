<?php
// Haut de chaque page : styles + menu. Le menu dépend du rôle (les liens admin ne s'affichent que pour un admin).
?>
<!DOCTYPE html>
<html lang="<?= $e($langue) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($t($title)) ?> · Flight-App</title>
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
        .alert-info { margin: 0 0 1rem; padding: 0.75rem 1rem; border: 1px solid #fde68a; border-radius: 6px; background: #fffbeb; }
        .alert-error::before, .alert-info::before { content: "⚠ "; }
        .alert-success::before { content: "✓ "; }

        /* Perte de connexion */
        .hors-ligne { margin: 0; border-width: 0 0 1px; border-radius: 0; text-align: center; }
        .envoi-echec { margin-top: 1rem; }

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
        td.right { white-space: nowrap; }

        /* Finitions : survol, focus clavier, ombres légères */
        header nav a { text-decoration: none; font-weight: 500; }
        header nav a:hover { text-decoration: underline; }
        .card { box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04); }
        .grid .card { transition: border-color 0.15s, box-shadow 0.15s; }
        .grid .card:hover { border-color: #bfdbfe; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08); }
        .button:hover { background: #1d4ed8; }
        .button.secondary:hover { background: #f3f4f6; }
        .button.danger:hover { background: #b91c1c; }
        a:focus-visible, button:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        th { background: #f9fafb; font-size: 0.9rem; }
        tr:hover td { background: #fafafa; }

        /* Statut d'une commande : une couleur par étape, toujours avec le texte */
        .badge.statut-en_attente { background: #fef3c7; }
        .badge.statut-expediee { background: #dbeafe; }
        .badge.statut-livree { background: #dcfce7; }
        .badge.statut-annulee { background: #fee2e2; }

        /* Barres des graphiques (élément <progress>, sans JavaScript) */
        progress.barre { width: 100%; height: 0.9rem; border: 0; border-radius: 999px; background: #eef2ff; overflow: hidden; }
        progress.barre::-webkit-progress-bar { background: #eef2ff; border-radius: 999px; }
        progress.barre::-webkit-progress-value { background: var(--accent); border-radius: 999px; }
        progress.barre::-moz-progress-bar { background: var(--accent); border-radius: 999px; }

        /* Menu toujours visible en haut (sauf sur téléphone, où il prend trop de place) */
        @media (min-width: 641px) {
            header { position: sticky; top: 0; z-index: 10; }
        }

        /* Logo */
        header .brand { display: inline-flex; align-items: center; gap: 0.5rem; }
        header .brand svg { flex: none; }

        /* Téléphone (écran étroit) */
        @media (max-width: 640px) {
            header { padding: 0.75rem 1rem; }
            header nav { width: 100%; }
            main { margin-top: 1rem; padding: 0 0.75rem; }
            .card { padding: 1rem; }
            h1 { font-size: 1.3rem; }
            /* Un filtre par ligne, sur toute la largeur */
            .filters > * { flex: 1 1 100%; min-width: 0; }
            input, select, textarea { max-width: 100%; }
            /* Deux petites cartes de produit par ligne */
            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
            /* Un grand tableau défile sur le côté au lieu de dépasser de l'écran */
            table { display: block; overflow-x: auto; }
            /* Boutons plus faciles à toucher avec le doigt */
            .button { padding: 0.65rem 1rem; }
        }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="<?= $e($base_url) ?>">
            <!-- Logo : un sac de courses bleu (couleur principale de la charte) -->
            <svg width="28" height="28" viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="7" width="18" height="15" rx="3" fill="#2563eb"/>
                <path d="M8 9V6a4 4 0 0 1 8 0v3" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round"/>
                <circle cx="9" cy="12" r="1.2" fill="#fff"/>
                <circle cx="15" cy="12" r="1.2" fill="#fff"/>
            </svg>
            <span>Flight-App · Boutique</span>
        </a>
        <nav>
            <?php if ($current_user !== null): ?>
                <?php if ($current_user->isAdmin()): ?>
                    <!-- Menu administrateur -->
                    <a href="<?= $e($url('admin/tableau-de-bord')) ?>"><?= $e($t('Tableau de bord')) ?></a>
                    <a href="<?= $e($url('admin/produits')) ?>"><?= $e($t('Produits')) ?></a>
                    <a href="<?= $e($url('admin/corbeille')) ?>"><?= $e($t('Corbeille')) ?></a>
                    <a href="<?= $e($url('admin/commandes')) ?>"><?= $e($t('Commandes')) ?></a>
                    <a href="<?= $e($url('admin/utilisateurs')) ?>"><?= $e($t('Autorisations')) ?></a>
                    <a href="<?= $e($url('admin/journal')) ?>"><?= $e($t('Journal')) ?></a>
                <?php elseif ($current_user->isGestionnaire()): ?>
                    <!-- Menu gestionnaire : consultation seulement -->
                    <a href="<?= $e($url('')) ?>"><?= $e($t('Accueil')) ?></a>
                    <a href="<?= $e($url('produits')) ?>"><?= $e($t('Catalogue')) ?></a>
                    <a href="<?= $e($url('commandes')) ?>"><?= $e($t('Commandes')) ?></a>
                <?php else: ?>
                    <!-- Menu client -->
                    <a href="<?= $e($url('')) ?>"><?= $e($t('Accueil')) ?></a>
                    <a href="<?= $e($url('produits')) ?>"><?= $e($t('Catalogue')) ?></a>
                    <a href="<?= $e($url('panier')) ?>"><?= $e($t('Panier')) ?></a>
                    <a href="<?= $e($url('commandes')) ?>"><?= $e($t('Mes commandes')) ?></a>
                <?php endif; ?>
                <a href="<?= $e($url('account')) ?>"><?= $e($t('Mon compte')) ?></a>
                <form method="post" action="<?= $e($url('logout')) ?>">
                    <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                    <button type="submit" class="link-button"><?= $e($t('Se déconnecter')) ?></button>
                </form>
            <?php else: ?>
                <a href="<?= $e($url('login')) ?>"><?= $e($t('Connexion')) ?></a>
                <a href="<?= $e($url('register')) ?>"><?= $e($t('Créer un compte')) ?></a>
            <?php endif; ?>
        </nav>
    </header>
    <!-- Affiché par public/js/formulaires.js quand le réseau est coupé -->
    <p class="alert-info hors-ligne" id="hors-ligne" role="status" hidden><?= $e($t('Vous êtes hors ligne : rien ne sera envoyé avant le retour de la connexion.')) ?></p>
    <main>
        <?php if ($current_user !== null && $current_user->isClient() && !$current_user->emailVerifie()): ?>
            <p class="alert-info"><?= $e($t('Votre adresse e-mail n\'est pas encore vérifiée : ouvrez le lien reçu pour pouvoir commander.')) ?>
                <a href="<?= $e($url('account')) ?>"><?= $e($t('Renvoyer le lien')) ?></a></p>
        <?php endif; ?>
        <?php // Besoin 10 : message de retour après une action (texte + icône, pas seulement une couleur) ?>
        <?php foreach ($messages_flash ?? [] as $messageFlash): ?>
            <?php if ($messageFlash['type'] === 'succes'): ?>
                <p class="alert-success" role="status"><strong><?= $e($t('Succès :')) ?></strong> <?= $e($t($messageFlash['texte'])) ?></p>
            <?php else: ?>
                <p class="alert-error" role="alert"><strong><?= $e($t('Erreur :')) ?></strong> <?= $e($t($messageFlash['texte'])) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
