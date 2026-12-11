<?php
// Nouveau mot de passe, après avoir ouvert le lien reçu par e-mail. Variables : $errors, $jeton
$title = 'Nouveau mot de passe';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <div class="card">
        <h1><?= $e($title) ?></h1>

        <form class="stack" method="post" action="<?= $e($base_url) ?>reset-password" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <input type="hidden" name="jeton" value="<?= $e($jeton) ?>">

            <?php $this->render('auth/_field', [
                'name' => 'password', 'label' => 'Nouveau mot de passe', 'type' => 'password',
                'error' => $errors['password'] ?? null, 'hint' => 'Au moins 8 caractères.',
                'attrs' => 'required autocomplete="new-password" minlength="8" maxlength="72" autofocus',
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
