'use strict';

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form.method !== 'post') {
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
    status.textContent = 'Envoi en cours…';
    form.setAttribute('data-submitting', '');
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting] > .form-submit-status').forEach((status) => {
        status.parentElement.removeAttribute('data-submitting');
        status.remove();
    });
});
