import { signalLogout } from './wirechat/access';
import { smoothMouseWheel } from './wirechat/scroll';
import './wirechat/select';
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
    select.addEventListener('change', () => select.form?.requestSubmit());
}

// A form that is on its way takes no second press. Back brings the page from the cache as it was.
document.addEventListener('submit', event => {
    if (!event.defaultPrevented) (event as SubmitEvent).submitter?.setAttribute('aria-busy', 'true');
});
document.addEventListener('click', event => {
    if ((event.target as Element).closest('button[aria-busy="true"]')) event.preventDefault();
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[aria-busy="true"]').forEach(element => element.removeAttribute('aria-busy'));
});

// The time left of a locked form, counted from a deadline so that a sleeping tab stays right.
for (const notice of document.querySelectorAll<HTMLElement>('[data-lock-seconds]')) {
    const clock = notice.querySelector('[data-lock-clock]');
    if (!clock) continue;

    const until = Date.now() + Number(notice.dataset.lockSeconds) * 1000;
    const two = (value: number) => String(value).padStart(2, '0');
    const timer = window.setInterval(() => {
        const left = Math.ceil((until - Date.now()) / 1000);
        if (left <= 0) {
            window.clearInterval(timer);
            notice.textContent = notice.dataset.lockDone ?? '';
            return;
        }
        const minutes = Math.floor(left / 60);
        clock.textContent =
            left >= 3600
                ? `${Math.floor(left / 3600)}:${two(minutes % 60)}:${two(left % 60)}`
                : `${minutes}:${two(left % 60)}`;
    }, 1000);
}
