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
