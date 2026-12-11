<?php
// Titre de colonne cliquable pour trier. 1er clic : croissant, 2e clic : décroissant.
// Variables : $chemin, $filtres, $colonne (ex. 'prix'), $titre (ex. 'Prix')
$estTriee = $filtres['tri'] === $colonne;
$nouvelOrdre = ($estTriee && $filtres['ordre'] !== 'desc') ? 'desc' : 'asc';
$fleche = '';
if ($estTriee) {
    $fleche = $filtres['ordre'] === 'desc' ? ' ▼' : ' ▲';
}
?>
<a href="<?= $e($url($chemin, ['tri' => $colonne, 'ordre' => $nouvelOrdre] + $filtres)) ?>"><?= $e($t($titre) . $fleche) ?></a>
