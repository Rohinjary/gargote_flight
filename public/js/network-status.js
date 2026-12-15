'use strict';

(() => {
    const indicator = document.querySelector('[data-network-status]');
    const label = indicator?.querySelector('[data-network-status-text]');

    if (!(indicator instanceof HTMLElement) || !(label instanceof HTMLElement)) {
        return;
    }

    const updateNetworkStatus = () => {
        const online = navigator.onLine;
        indicator.classList.toggle('is-online', online);
        indicator.classList.toggle('is-offline', !online);
        label.textContent = online
            ? indicator.dataset.onlineLabel
            : indicator.dataset.offlineLabel;
        indicator.hidden = false;
    };

    updateNetworkStatus();
    window.addEventListener('online', updateNetworkStatus);
    window.addEventListener('offline', updateNetworkStatus);
})();
