<?php
// Partial : page de confirmation avant une action irréversible.
// Variables : $titre, $message, $action_url, $action_label, $retour_url, $retour_label (facultatif)
?>
<div class="card narrow center">
    <h2><?= $e($titre) ?></h2>
    <p><?= $e($message) ?></p>
    <div class="actions" style="justify-content: center;">
        <a href="<?= $e($retour_url) ?>" class="button secondary"><?= $e($retour_label ?? 'Annuler') ?></a>
        <form method="post" action="<?= $e($action_url) ?>" data-once>
            <input type="hidden" name="_csrf" value="<?= $e($csrf_token) ?>">
            <button type="submit" class="button danger"><?= $e($action_label) ?></button>
        </form>
    </div>
</div>
