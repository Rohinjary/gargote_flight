'use strict';

(() => {
    const indicator = document.querySelector('[data-network-status]');
    const label = indicator?.querySelector('[data-network-status-text]');

    if (!(indicator instanceof HTMLElement) || !(label instanceof HTMLElement)) {
        return;
    }

    let previousOnlineState = null;

    const updateNetworkStatus = () => {
        const online = navigator.onLine;
        indicator.classList.toggle('is-online', online);
        indicator.classList.toggle('is-offline', !online);
        label.textContent = online
            ? indicator.dataset.onlineLabel
            : indicator.dataset.offlineLabel;
        indicator.hidden = false;

        if (previousOnlineState !== null && previousOnlineState !== online) {
            label.textContent = online
                ? indicator.dataset.restoredLabel
                : indicator.dataset.lostLabel;
            indicator.classList.add('is-notice');
            window.clearTimeout(indicator.noticeTimeout);
            indicator.noticeTimeout = window.setTimeout(() => {
                indicator.classList.remove('is-notice');
                label.textContent = navigator.onLine
                    ? indicator.dataset.onlineLabel
                    : indicator.dataset.offlineLabel;
            }, 4000);
        }

        previousOnlineState = online;
    };

    updateNetworkStatus();
    window.addEventListener('online', updateNetworkStatus);
    window.addEventListener('offline', updateNetworkStatus);
})();
