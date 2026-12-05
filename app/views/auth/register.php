<?php
$title = 'Créer un compte';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <div class="card">
        <h1><?= $e($title) ?></h1>

        <form class="stack" method="post" action="<?= $e($base_url) ?>register" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

            <?php $this->render('auth/_field', [
                'name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'value' => $old['email'],
                'error' => $errors['email'] ?? null,
                'attrs' => 'required autocomplete="email" maxlength="254" autofocus',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password', 'label' => 'Mot de passe', 'type' => 'password',
                'error' => $errors['password'] ?? null, 'hint' => 'Au moins 8 caractères.',
                'attrs' => 'required autocomplete="new-password" minlength="8" maxlength="72"',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password_confirmation', 'label' => 'Confirmer le mot de passe', 'type' => 'password',
                'error' => $errors['password_confirmation'] ?? null,
                'attrs' => 'required autocomplete="new-password"',
            ]) ?>

            <div class="actions">
                <button type="submit" class="button">Créer mon compte</button>
            </div>
        </form>
    </div>
    <p class="center muted">Déjà inscrit ? <a href="<?= $e($base_url) ?>login">Se connecter</a></p>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
