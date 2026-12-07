    </main>
    <script nonce="<?= $e($csp_nonce) ?>">
        // Formulaire avec data-once : le bouton est désactivé après le 1er clic (pas de double envoi)
        // et affiche « Envoi… » pendant le chargement (indicateur de chargement, besoin 10)
        document.querySelectorAll('form[data-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                form.setAttribute('aria-busy', 'true');
                form.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
                    bouton.dataset.texte = bouton.textContent;
                    bouton.disabled = true;
                    bouton.textContent = 'Envoi…';
                });
            });
        });

        // Retour sur la page avec le bouton « Précédent » du navigateur : on remet les boutons
        // dans leur état normal (sinon « Envoi… » resterait affiché pour toujours)
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[aria-busy="true"]').forEach(function (form) {
                form.removeAttribute('aria-busy');
                form.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
                    bouton.disabled = false;
                    if (bouton.dataset.texte) {
                        bouton.textContent = bouton.dataset.texte;
                    }
                });
            });
        });

        // Formulaire avec data-confirm : on demande confirmation avant d'envoyer (ex. supprimer)
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (evenement) {
                if (!confirm(form.getAttribute('data-confirm'))) {
                    evenement.preventDefault();
                }
            });
        });
    </script>
</body>
</html>
