// public/js/app.js : interactions legeres (pas de framework).
(function () {
    // 1) Indicateur de chargement : desactive le bouton apres envoi.
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var submitter = event.submitter;
            if (!submitter || !submitter.classList.contains('js-submit')) {
                return;
            }
            if (submitter.dataset.loading === '1') {
                event.preventDefault();
                return;
            }
            submitter.dataset.loading = '1';
            submitter.disabled = true;
            submitter.textContent = 'Envoi...';
        });
    });

    // 2) Formulaire de reservation : ajouter / retirer des lignes.
    var linesContainer = document.querySelector('[data-lines]');
    var template = document.querySelector('template[data-line-template]');

    if (linesContainer && template) {
        document.querySelectorAll('[data-add-line]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var clone = template.content.cloneNode(true);
                linesContainer.appendChild(clone);
            });
        });

        linesContainer.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-remove-line]');
            if (!btn) {
                return;
            }
            var row = btn.closest('[data-line-row]');
            var rows = linesContainer.querySelectorAll('[data-line-row]');
            if (rows.length <= 1) {
                return; // garder au moins une ligne
            }
            row.remove();
        });
    }

    // 3) Recherche : attendre 400 ms apres la derniere frappe (debounce).
    document.querySelectorAll('[data-search-debounce]').forEach(function (input) {
        var timer = null;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (input.form) {
                    input.form.submit();
                }
            }, 400);
        });
    });
})();
