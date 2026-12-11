// public/js/form-resilience.js
// Niveau 3 partie 2 - Etape 4 (Midera)
// Objectif : envoyer les formulaires en AJAX (fetch), gérer hors-ligne/erreur réseau,
// garder la saisie, proposer Réessayer, sans message technique.

(function () {
  // On récupère tous les formulaires POST marqués pour l'amélioration.
  // (data-enhanced="1" évite de casser les petits formulaires comme logout/delete)
  var forms = document.querySelectorAll('form[data-enhanced="1"]');

  // Fonction utilitaire : affiche un message clair près du formulaire.
  function showMessage(form, text, type) {
    var box = form.querySelector('.js-form-message');
    if (!box) {
      box = document.createElement('div'); // crée un élément <div>
      box.className = 'js-form-message';
      form.insertBefore(box, form.firstChild); // place le message en haut du formulaire
    }
    box.textContent = text; // texte visible (pas de HTML injecté)
    box.className = 'js-form-message ' + (type === 'error' ? 'alert alert-error' : 'alert alert-success');
  }

  // Fonction utilitaire : ajoute/affiche un bouton "Réessayer".
  function showRetry(form, onRetry) {
    var btn = form.querySelector('.js-retry-btn');
    if (!btn) {
      btn = document.createElement('button');
      btn.type = 'button'; // pas un submit normal
      btn.className = 'btn secondary js-retry-btn';
      btn.textContent = 'Réessayer';
      form.appendChild(btn);
    }
    btn.style.display = 'inline-block';
    btn.onclick = onRetry; // au clic, on relance l'envoi
  }

  function hideRetry(form) {
    var btn = form.querySelector('.js-retry-btn');
    if (btn) btn.style.display = 'none';
  }

  // Met à jour l'état de connexion affiché (si une zone existe).
  function updateOnlineStatus() {
    var status = document.getElementById('network-status');
    if (!status) return;
    if (navigator.onLine) { // navigator.onLine indique l'état connu par le navigateur
      status.textContent = 'Connexion disponible.';
      status.className = 'muted';
    } else {
      status.textContent = 'Vous êtes hors connexion. Vérifiez votre réseau puis réessayez.';
      status.className = 'alert alert-error';
    }
  }

  // Événements navigateur : se déclenchent quand la connexion revient/part.
  window.addEventListener('online', updateOnlineStatus);
  window.addEventListener('offline', updateOnlineStatus);
  updateOnlineStatus();

  // Pour chaque formulaire ciblé, on intercepte le submit.
  forms.forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault(); // empêche l'envoi classique (rechargement page)

      // Si le navigateur se sait hors ligne, on n'envoie pas la requête.
      if (!navigator.onLine) {
        showMessage(form, "Vous êtes hors connexion. Votre saisie est conservée. Réessayez quand la connexion revient.", 'error');
        showRetry(form, function () { form.dispatchEvent(new Event('submit', { cancelable: true })); });
        return;
      }

      var formData = new FormData(form); // récupère tous les champs du formulaire
      var action = form.getAttribute('action') || window.location.href; // URL cible
      var method = (form.getAttribute('method') || 'POST').toUpperCase();

      showMessage(form, 'Envoi en cours...', 'success');
      hideRetry(form);

      // fetch() envoie la requête HTTP en arrière-plan.
      fetch(action, {
        method: method,
        body: formData,
        credentials: 'same-origin', // envoie les cookies de session
        headers: { 'X-Requested-With': 'fetch' } // indique une requête AJAX côté serveur (optionnel)
      })
      .then(function (response) {
        // Si le serveur répond par une redirection, on suit la redirection.
        if (response.redirected) {
          window.location.href = response.url;
          return null;
        }
        // Si erreur HTTP (403/500...), on affiche un message simple.
        if (!response.ok) {
          throw new Error('http_error');
        }
        // Sinon on recharge la page cible (le serveur a souvent rendu du HTML / flash).
        return response.text().then(function () {
          window.location.href = action.replace(/\/(nouveau|modifier).*$/, '') || window.location.href;
        });
      })
      .catch(function () {
        // catch() attrape les erreurs réseau (serveur injoignable, connexion coupée, etc.)
        // IMPORTANT : on ne montre pas le détail technique à l'utilisateur.
        showMessage(form, "L'envoi a échoué. Vérifiez votre connexion. Votre saisie est conservée.", 'error');
        showRetry(form, function () { form.dispatchEvent(new Event('submit', { cancelable: true })); });
      });
    });
  });
})();

// Limites de navigator.onLine (à expliquer dans le .md) :
// - true peut seulement vouloir dire "connecté à un réseau local", pas forcément à Internet.
// - false est fiable pour "hors ligne", mais true ne garantit pas que le serveur répond.
// - D'où le besoin du catch(fetch) pour gérer les vraies pannes réseau.
