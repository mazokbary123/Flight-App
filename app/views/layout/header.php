<?php
/**
 * Haut de chaque page : <head> et menu. Fermé par layout/footer.php.
 *
 * @var callable $e
 * @var string $title          défini par la page avant le require
 * @var string $base_url
 * @var string $csp_nonce
 * @var string $csrf_token
 * @var \App\Model\Auth\User|null $current_user
 */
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

        /* En-tête */
        header { display: flex; align-items: center; gap: 1rem; padding: 0.75rem 1.5rem;
                 background: var(--panel); border-bottom: 1px solid var(--border); }
        header .brand { font-weight: 700; color: var(--text); text-decoration: none; margin-right: auto; }
        header form { margin: 0; }

        /* Mise en page */
        main { max-width: 720px; margin: 2.5rem auto; padding: 0 1rem; }
        .narrow { max-width: 420px; margin-left: auto; margin-right: auto; }
        .card { background: var(--panel); border: 1px solid var(--border); border-radius: 8px;
                padding: 1.5rem; margin-bottom: 1rem; }
        h1 { margin: 0 0 1rem; font-size: 1.5rem; }
        h2 { margin: 0 0 0.5rem; font-size: 1.15rem; }
        .muted { color: var(--muted); font-size: 0.9rem; }
        .center { text-align: center; }

        /* Erreur affichée dans un formulaire */
        .alert-error { margin: 0 0 1rem; padding: 0.75rem 1rem; border: 1px solid #fecaca; border-radius: 6px; background: #fef2f2; }

        /* Formulaires */
        form.stack { display: flex; flex-direction: column; gap: 1rem; }
        .field { display: flex; flex-direction: column; gap: 0.25rem; }
        .field label { font-weight: 600; }
        .field input { padding: 0.55rem 0.7rem; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; }
        .field input:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
        .field input[aria-invalid="true"] { border-color: var(--danger); }
        .hint { color: var(--muted); font-size: 0.85rem; }
        .error { color: var(--danger); font-size: 0.9rem; }
        .actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .button { background: var(--accent); color: #fff; border: 0; border-radius: 6px;
                  padding: 0.6rem 1.2rem; font: inherit; font-weight: 600; cursor: pointer; }
        .button:disabled { opacity: 0.6; cursor: wait; }
        .link-button { background: none; border: 0; padding: 0; font: inherit; color: var(--accent);
                       text-decoration: underline; cursor: pointer; }

        /* Divers */
        ul.posts { list-style: none; padding: 0; margin: 0; }
        ul.posts li { padding: 0.75rem 0; border-bottom: 1px solid var(--border); }
        code { background: #f3f4f6; padding: 0.1rem 0.35rem; border-radius: 4px; }
    </style>
</head>
<body>
    <header>
        <a class="brand" href="<?= $e($base_url) ?>">Flight-App</a>
        <?php if ($current_user !== null): ?>
            <a href="<?= $e($base_url) ?>account">Mon compte</a>
            <form method="post" action="<?= $e($base_url) ?>logout">
                <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
                <button type="submit" class="link-button">Se déconnecter</button>
            </form>
        <?php endif; ?>
    </header>
    <main>
