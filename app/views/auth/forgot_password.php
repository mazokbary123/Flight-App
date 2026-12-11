<?php
// Demande du lien. Variables : $errors, $old (email)
$title = 'Mot de passe oublié';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <div class="card">
        <h1><?= $e($title) ?></h1>
        <p class="muted">Indiquez l'adresse de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>

        <form class="stack" method="post" action="<?= $e($base_url) ?>forgot-password" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

            <?php $this->render('auth/_field', [
                'name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'value' => $old['email'],
                'error' => $errors['email'] ?? null,
                'hint' => $app_env === 'production' ? null : 'Version de test : l\'e-mail est écrit dans app/log/emails.log.',
                'attrs' => 'required autocomplete="email" autofocus',
            ]) ?>

            <div class="actions">
                <button type="submit" class="button">Envoyer le lien</button>
                <a href="<?= $e($base_url) ?>login">Retour à la connexion</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
