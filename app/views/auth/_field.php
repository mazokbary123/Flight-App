<?php
/**
 * Un champ de formulaire : libellé, aide et message d'erreur reliés (accessibilité).
 * Utilisation : <?php $this->render('auth/_field', ['name' => 'email', 'label' => '…', 'type' => 'email', …]) ?>
 *
 * @var callable $e
 * @var string $name
 * @var string $label
 * @var string $type
 * @var string|null $value   null = champ vide (toujours le cas pour un mot de passe)
 * @var string|null $error
 * @var string|null $hint
 * @var string $attrs        attributs HTML écrits par le développeur (jamais une saisie utilisateur)
 */
$value = $value ?? null;
$error = $error ?? null;
$hint = $hint ?? null;
$attrs = $attrs ?? '';
?>
<div class="field">
    <label for="<?= $e($name) ?>"><?= $e($t($label)) ?></label>
    <input id="<?= $e($name) ?>" name="<?= $e($name) ?>" type="<?= $e($type) ?>"
        <?php if ($value !== null): ?>value="<?= $e($value) ?>"<?php endif; ?>
        <?php if ($error): ?>aria-invalid="true" aria-describedby="<?= $e($name) ?>-error"<?php elseif ($hint): ?>aria-describedby="<?= $e($name) ?>-hint"<?php endif; ?>
        <?= $attrs ?>>
    <?php if ($hint && !$error): ?><span class="hint" id="<?= $e($name) ?>-hint"><?= $e($t($hint)) ?></span><?php endif; ?>
    <?php if ($error): ?><span class="error" id="<?= $e($name) ?>-error"><?= $e($t($error)) ?></span><?php endif; ?>
</div>
