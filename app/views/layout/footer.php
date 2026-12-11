    </main>
    <!-- Textes utilisés par formulaires.js (ici pour être traduits) -->
    <div id="connexion" hidden
         data-envoi="<?= $e($t('Envoi…')) ?>"
         data-echec="<?= $e($t('L\'envoi a échoué : pas de connexion Internet. Votre saisie est conservée.')) ?>"
         data-revenue="<?= $e($t('La connexion est revenue : vous pouvez réessayer.')) ?>"
         data-reessayer="<?= $e($t('Réessayer')) ?>"
         data-expire="<?= $e($t('Cette page est trop ancienne : rechargez-la puis recommencez.')) ?>"
         data-erreur="<?= $e($t('Une erreur est survenue. Réessayez dans quelques instants.')) ?>"></div>
    <script nonce="<?= $e($csp_nonce) ?>" src="<?= $e($url('js/formulaires.js')) ?>"></script>
</body>
</html>
