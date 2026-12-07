<?php
// Mon compte (besoin 9) : profil et paramètres réunis sur une seule page.
// Variables : $user, $erreurs, $saisie (nom, email), $succes (message ou null)
use App\Model\Auth\User;

$title = 'Mon compte';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow">
    <h1><?= $e($title) ?></h1>

    <?php if ($succes !== null): ?>
        <p class="alert-success" role="status"><?= $e($succes) ?></p>
    <?php endif; ?>
    <?php if ($erreurs !== []): ?>
        <p class="alert-error" role="alert">Rien n'a été enregistré : corrigez le champ en rouge.</p>
    <?php endif; ?>

    <div class="card">
        <p><?= $e($user->email) ?></p>
        <p>Rôle : <span class="badge"><?= $e(User::ROLES[$user->role] ?? $user->role) ?></span>
            <span class="muted">(seul un administrateur peut le changer)</span></p>
        <p class="muted">Membre depuis le <?= $e(date('d/m/Y', (int) strtotime($user->cree_le))) ?></p>
    </div>

    <div class="card">
        <h2>Informations personnelles</h2>
        <form class="stack" method="post" action="<?= $e($url('account/profil')) ?>" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <?php $this->render('auth/_field', [
                'name' => 'nom', 'label' => 'Nom (facultatif)', 'type' => 'text', 'value' => $saisie['nom'],
                'error' => $erreurs['nom'] ?? null,
                'attrs' => 'maxlength="100" autocomplete="name"',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'email', 'label' => 'Adresse e-mail', 'type' => 'email', 'value' => $saisie['email'],
                'error' => $erreurs['email'] ?? null,
                'attrs' => 'required maxlength="254" autocomplete="email"',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'mot_de_passe', 'label' => 'Mot de passe actuel', 'type' => 'password',
                'error' => $erreurs['mot_de_passe'] ?? null,
                'hint' => 'Obligatoire seulement si vous changez d\'adresse e-mail.',
                'attrs' => 'autocomplete="current-password"',
            ]) ?>
            <div class="actions">
                <button type="submit" class="button">Enregistrer</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Mot de passe</h2>
        <form class="stack" method="post" action="<?= $e($url('account/mot-de-passe')) ?>" data-once novalidate>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <?php $this->render('auth/_field', [
                'name' => 'ancien_mot_de_passe', 'label' => 'Mot de passe actuel', 'type' => 'password',
                'error' => $erreurs['ancien_mot_de_passe'] ?? null,
                'attrs' => 'required autocomplete="current-password"',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password', 'label' => 'Nouveau mot de passe', 'type' => 'password',
                'error' => $erreurs['password'] ?? null, 'hint' => 'Au moins 8 caractères.',
                'attrs' => 'required autocomplete="new-password" minlength="8" maxlength="72"',
            ]) ?>
            <?php $this->render('auth/_field', [
                'name' => 'password_confirmation', 'label' => 'Confirmer le nouveau mot de passe', 'type' => 'password',
                'error' => $erreurs['password_confirmation'] ?? null,
                'attrs' => 'required autocomplete="new-password"',
            ]) ?>
            <div class="actions">
                <button type="submit" class="button">Changer le mot de passe</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Préférences</h2>
        <!-- Enregistrées en base : elles restent après la déconnexion -->
        <form class="stack" method="post" action="<?= $e($url('account/preferences')) ?>" data-once>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <div class="field">
                <label for="langue">Langue</label>
                <select id="langue" name="langue">
                    <?php foreach (User::LANGUES as $code => $texte): ?>
                        <option value="<?= $e($code) ?>" <?= $user->langue === $code ? 'selected' : '' ?>><?= $e($texte) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($erreurs['langue'])): ?>
                    <span class="error"><?= $e($erreurs['langue']) ?></span>
                <?php else: ?>
                    <span class="hint">Le site n'existe qu'en français pour le moment : votre choix est enregistré.</span>
                <?php endif; ?>
            </div>
            <label>
                <input type="checkbox" name="notifications" value="1" <?= (int) $user->notifications === 1 ? 'checked' : '' ?>>
                Notifications : être prévenu quand le statut de mes commandes change
            </label>
            <span class="hint">Choix enregistré ; aucun e-mail n'est envoyé dans cette version de test.</span>
            <div class="actions">
                <button type="submit" class="button">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
