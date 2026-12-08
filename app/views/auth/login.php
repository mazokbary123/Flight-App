<?php
$title = 'Connexion';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <div class="card">
        <h1><?= $e($title) ?></h1>

        <?php if ($error): ?>
            <p class="alert-error" role="alert"><strong>Erreur :</strong> <?= $e($error) ?></p>
        <?php endif; ?>

        <form class="stack" method="post" action="<?= $e($base_url) ?>login" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">

            <?php $this->render('auth/_field', [
                'name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'value' => $old['email'],
                'attrs' => 'required autocomplete="username" autofocus',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password', 'label' => 'Mot de passe', 'type' => 'password',
                'attrs' => 'required autocomplete="current-password"',
            ]) ?>

            <div class="actions">
                <button type="submit" class="button">Se connecter</button>
                <a href="<?= $e($base_url) ?>forgot-password">Mot de passe oublié ?</a>
            </div>
        </form>
    </div>
    <p class="center muted">Pas encore de compte ? <a href="<?= $e($base_url) ?>register">Créer un compte</a></p>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
