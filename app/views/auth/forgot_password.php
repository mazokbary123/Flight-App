<?php
$title = 'Mot de passe oublié';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <div class="card">
        <h1><?= $e($title) ?></h1>
        <p class="muted">Indiquez l'adresse de votre compte et choisissez un nouveau mot de passe.</p>

        <form class="stack" method="post" action="<?= $e($base_url) ?>forgot-password" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

            <?php $this->render('auth/_field', [
                'name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'value' => $old['email'],
                'error' => $errors['email'] ?? null,
                'attrs' => 'required autocomplete="email" autofocus',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password', 'label' => 'Nouveau mot de passe', 'type' => 'password',
                'error' => $errors['password'] ?? null, 'hint' => '8 caractères minimum.',
                'attrs' => 'required autocomplete="new-password" minlength="8"',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password_confirmation', 'label' => 'Confirmer le mot de passe', 'type' => 'password',
                'error' => $errors['password_confirmation'] ?? null,
                'attrs' => 'required autocomplete="new-password"',
            ]) ?>

            <div class="actions">
                <button type="submit" class="button">Changer le mot de passe</button>
                <a href="<?= $e($base_url) ?>login">Retour à la connexion</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
