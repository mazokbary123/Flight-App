<?php
/**
 * Bas de chaque page (ouvert par layout/header.php).
 *
 * @var callable $e
 * @var string $csp_nonce
 */
?>
    </main>
    <script nonce="<?= $e($csp_nonce) ?>">
        // Empêche le double envoi : désactive le bouton après le premier clic
        document.querySelectorAll('form[data-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                form.querySelectorAll('button[type="submit"]').forEach(function (b) {
                    b.disabled = true;
                    b.textContent = 'Envoi…';
                });
            });
        });
    </script>
</body>
</html>
