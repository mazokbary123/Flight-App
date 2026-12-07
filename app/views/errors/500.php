<?php
// Erreur inattendue (besoin 10) : message simple, jamais le détail technique (il est dans app/log/).
$title = 'Une erreur est survenue';
require __DIR__ . '/../layout/header.php';
?>
<div class="narrow card center">
    <h1>Une erreur est survenue</h1>
    <p>Votre demande n'a pas pu être traitée. Réessayez dans quelques instants.</p>
    <p>Si le problème continue, contactez l'administrateur de la boutique.</p>
    <p><a class="button" href="<?= $e($url('')) ?>">Retour à l'accueil</a></p>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
