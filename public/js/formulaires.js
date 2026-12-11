// Formulaires : confirmation, envoi, perte de connexion et recherche avec délai.
// Les textes sont dans le <div id="connexion"> de app/views/layout/footer.php (pour la traduction).
(function () {
    var textes = document.getElementById('connexion').dataset;
    var bandeau = document.getElementById('hors-ligne');
    var principal = document.querySelector('main');

    // ---------- En ligne / hors ligne ----------
    function afficherEtat() {
        bandeau.hidden = navigator.onLine;
        document.querySelectorAll('.envoi-echec strong').forEach(function (texte) {
            texte.textContent = navigator.onLine ? textes.revenue : textes.echec;
        });
    }
    window.addEventListener('online', afficherEtat);
    window.addEventListener('offline', afficherEtat);
    afficherEtat();

    // ---------- Boutons pendant l'envoi ----------
    function occuper(form) {
        form.setAttribute('aria-busy', 'true');
        form.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
            bouton.dataset.texte = bouton.textContent;
            bouton.disabled = true;
            bouton.textContent = textes.envoi;
        });
    }

    function liberer(form) {
        form.removeAttribute('aria-busy');
        form.querySelectorAll('button[type="submit"]').forEach(function (bouton) {
            bouton.disabled = false;
            if (bouton.dataset.texte) {
                bouton.textContent = bouton.dataset.texte;
            }
        });
    }

    // Retour avec le bouton « Précédent » : boutons normaux, et nouvelle clé (c'est un nouvel envoi)
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form').forEach(function (form) {
            liberer(form);
            delete form.dataset.cle;
        });
    });

    // ---------- Envoi d'un formulaire ----------
    // La clé reste la même tant qu'on n'a pas de réponse : le serveur reconnaît un nouvel essai
    // et ne crée pas de doublon (AntiDoublonMiddleware).
    function cleDe(form) {
        if (!form.dataset.cle) {
            var octets = crypto.getRandomValues(new Uint8Array(16));
            form.dataset.cle = Array.from(octets, function (octet) {
                return octet.toString(16).padStart(2, '0');
            }).join('');
        }
        return form.dataset.cle;
    }

    function enleverEchec(form) {
        if (form.nextElementSibling && form.nextElementSibling.classList.contains('envoi-echec')) {
            form.nextElementSibling.remove();
        }
    }

    // Pas de réseau : la page ne change pas, donc la saisie reste là
    function montrerEchec(form) {
        enleverEchec(form);
        var message = document.createElement('div');
        message.className = 'alert-error envoi-echec';
        message.setAttribute('role', 'alert');
        var texte = document.createElement('strong');
        texte.textContent = textes.echec;
        var bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'button secondary';
        bouton.textContent = textes.reessayer;
        bouton.addEventListener('click', function () {
            form.requestSubmit();
        });
        message.append(texte, ' ', bouton);
        form.after(message);
        bouton.focus();
    }

    // Formulaire refusé (ex. 422) : on affiche le contenu de la réponse à la place de la page
    function afficherReponse(form, html, statut) {
        var nouveau = new DOMParser().parseFromString(html, 'text/html').querySelector('main');
        if (nouveau) {
            principal.innerHTML = nouveau.innerHTML;
            window.scrollTo(0, 0);
            return;
        }
        liberer(form);
        alert(statut === 403 ? textes.expire : textes.erreur);
    }

    async function envoyer(form) {
        var donnees = new URLSearchParams(new FormData(form));
        donnees.set('_envoi', cleDe(form));
        occuper(form);
        try {
            var reponse = await fetch(form.action, {
                method: 'POST', body: donnees, headers: { 'X-Envoi': 'js' }, credentials: 'same-origin'
            });
            if (reponse.redirected) {
                // Action réussie : on garde « Envoi… » jusqu'à la page suivante
                location.assign(reponse.url);
                return;
            }
            var html = await reponse.text();
            delete form.dataset.cle;
            enleverEchec(form);
            afficherReponse(form, html, reponse.status);
        } catch (erreur) {
            liberer(form);
            montrerEchec(form);
        }
    }

    document.addEventListener('submit', function (evenement) {
        var form = evenement.target;
        // data-confirm : on demande confirmation (ex. supprimer)
        if (form.hasAttribute('data-confirm') && !confirm(form.getAttribute('data-confirm'))) {
            evenement.preventDefault();
            return;
        }
        if (form.method !== 'post') {
            // Recherche ou filtre : hors ligne, on reste sur la page
            if (!navigator.onLine) {
                evenement.preventDefault();
            }
            return;
        }
        evenement.preventDefault();
        if (form.getAttribute('aria-busy') !== 'true') {
            envoyer(form);
        }
    });

    // ---------- Recherche avec délai (data-recherche-auto) ----------
    // On attend 600 ms sans frappe, et au moins 2 lettres (ou champ vidé).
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
})();
