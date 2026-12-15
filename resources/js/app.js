import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Tampilan saja: beri penanda loading pada tombol submit agar tidak diklik dua kali.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || form.dataset.noLoading !== undefined) {
        return;
    }

    const button = form.querySelector('button[type="submit"]:not([disabled])');

    if (! button) {
        return;
    }

    button.disabled = true;
    button.classList.add('is-loading');
});
