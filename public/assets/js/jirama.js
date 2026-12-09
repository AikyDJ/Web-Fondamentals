/**
 * Rano & Jiro Pro — comportements UI partagés.
 *
 * Confirmation de suppression : tout formulaire portant `data-confirm`
 * ouvre la boîte de dialogue commune avant d'être réellement soumis.
 */
(function () {
  'use strict';

  var dialog = document.getElementById('confirm-delete-dialog');
  var message = dialog ? dialog.querySelector('[data-confirm-message]') : null;
  var accept = dialog ? dialog.querySelector('[data-confirm-accept]') : null;
  var cancel = dialog ? dialog.querySelector('[data-confirm-cancel]') : null;
  var pendingForm = null;

  function openConfirmation(form, text) {
    pendingForm = form;

    if (message) {
      message.textContent = text;
    }

    if (dialog && typeof dialog.showModal === 'function') {
      dialog.showModal();
      return;
    }

    // Fallback pour les navigateurs sans <dialog>.
    if (window.confirm(text)) {
      form.submit();
    }
    pendingForm = null;
  }

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) {
      return;
    }

    var text = form.getAttribute('data-confirm');
    if (!text) {
      return;
    }

    event.preventDefault();
    openConfirmation(form, text);
  });

  if (accept) {
    accept.addEventListener('click', function () {
      if (!pendingForm) {
        return;
      }

      var form = pendingForm;
      pendingForm = null;

      if (dialog) {
        dialog.close();
      }

      form.submit();
    });
  }

  if (cancel) {
    cancel.addEventListener('click', function () {
      pendingForm = null;
      if (dialog) {
        dialog.close();
      }
    });
  }

  if (dialog) {
    dialog.addEventListener('close', function () {
      pendingForm = null;
    });
  }
})();
