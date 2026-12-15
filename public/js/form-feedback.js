'use strict';

function showRetry(form, status) {
    status.textContent = document.body.dataset.offlineFormMessage || 'Connexion Internet indisponible.';
    status.setAttribute('role', 'alert');
    form.dataset.retryPending = 'true';
    if (!form.querySelector('[data-form-retry]')) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-primary';
        button.dataset.formRetry = '';
        button.textContent = document.body.dataset.retryLabel || 'Réessayer';
        button.hidden = !navigator.onLine;
        status.after(button);
        button.addEventListener('click', () => {
            if (!navigator.onLine) return;
            form.removeAttribute('data-retry-pending');
            form.removeAttribute('data-submitting');
            button.remove();
            status.textContent = document.body.dataset.sendingLabel || 'Envoi en cours…';
            status.setAttribute('role', 'status');
            form.requestSubmit();
        });
    }
}

window.addEventListener('online', () => {
    document.querySelectorAll('form[data-retry-pending="true"] [data-form-retry]').forEach((button) => {
        button.hidden = false;
    });
});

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
        showRetry(form, status);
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
