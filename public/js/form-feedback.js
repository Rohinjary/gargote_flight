'use strict';

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.method !== 'post') {
        return;
    }

    if (!navigator.onLine) {
        event.preventDefault();
        let status = form.querySelector('.form-submit-status');
        if (!status) {
            status = document.createElement('p');
            status.className = 'form-submit-status';
            status.setAttribute('role', 'alert');
            form.append(status);
        }
        status.textContent = form.dataset.offlineMessage || document.body.dataset.offlineFormMessage || 'Connexion Internet indisponible. Vos données sont conservées ; rétablissez la connexion avant l’envoi.';
        return;
    }

    if (form.hasAttribute('data-submitting')) {
        event.preventDefault();
        return;
    }

    const status = document.createElement('p');
    status.className = 'form-submit-status';
    status.setAttribute('role', 'status');
    form.append(status);
    status.setAttribute('role', 'status');
    status.textContent = 'Envoi en cours…';
    form.setAttribute('data-submitting', '');
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting] > .form-submit-status').forEach((status) => {
        status.parentElement.removeAttribute('data-submitting');
        status.remove();
    });
});
