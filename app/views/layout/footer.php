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

        // Recherche avec délai (data-recherche-auto) : on attend 600 ms sans frappe avant de chercher,
        // et seulement à partir de 2 lettres (ou champ vidé). Pas une requête à chaque lettre.
        document.querySelectorAll('form[data-recherche-auto]').forEach(function (form) {
            var champ = form.querySelector('input[type="search"]');
            var minuteur = null;
            if (!champ) {
                return;
            }
            champ.addEventListener('input', function () {
                clearTimeout(minuteur);
                minuteur = setTimeout(function () {
                    var texte = champ.value.trim();
                    if (texte.length === 0 || texte.length >= 2) {
                        form.requestSubmit();
                    }
                }, 600);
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
