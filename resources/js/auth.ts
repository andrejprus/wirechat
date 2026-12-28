import { showLanguage } from './language-picker';
import { signalLogout } from './wirechat/access';
import { smoothMouseWheel } from './wirechat/scroll';
import './zone-cookie';

smoothMouseWheel();

for (const { dataset } of document.querySelectorAll<HTMLElement>('[data-signed-out-panel]')) {
    if (dataset.signedOutPanel) signalLogout(dataset.signedOutPanel);
}

for (const button of document.querySelectorAll<HTMLButtonElement>('[data-password-toggle]')) {
    const input = document.getElementById(button.getAttribute('aria-controls') ?? '');
    if (!(input instanceof HTMLInputElement)) continue;

    button.hidden = false;
    const reveal = (show: boolean) => {
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
    };
    button.addEventListener('click', () => reveal(input.type === 'password'));
    input.form?.addEventListener('submit', () => reveal(false));
}

for (const select of document.querySelectorAll<HTMLSelectElement>('[data-submit-locale]')) {
    showLanguage(select);
    window.addEventListener('pageshow', () => showLanguage(select));
    select.addEventListener('change', () => {
        showLanguage(select);
        select.form?.requestSubmit();
    });
}
