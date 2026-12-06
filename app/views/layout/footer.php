    </main>
    <script nonce="<?= $e($csp_nonce) ?>">
        // Formulaire avec data-once : le bouton est désactivé après le 1er clic (pas de double envoi)
        document.querySelectorAll('form[data-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                form.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
                    bouton.disabled = true;
                    bouton.textContent = 'Envoi…';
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
