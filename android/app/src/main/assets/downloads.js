// Livewire revokes its temporary blob on the next tick. Start reading it on
// click, then keep just one bounded transfer alive while Android picks a file.
(() => {
    const channel = window.wirechatSave;
    if (window !== window.top || !channel) return;
    let file, offset, busy = false;
    const reset = () => { file = null; busy = false; };
    const fail = () => { reset(); channel.postMessage('failed'); };
    channel.onmessage = ({ data }) => {
        if (data !== 'next' || !file) return reset();
        if (offset >= file.size) {
            channel.postMessage('done');
            return reset();
        }
        const reader = new FileReader();
        reader.onload = () => channel.postMessage('data:' + reader.result.split(',')[1]);
        reader.onerror = fail;
        reader.readAsDataURL(file.slice(offset, offset += 96 * 1024));
    };
    document.addEventListener('click', async event => {
        const link = event.target.closest?.('a[download][href]');
        if (!link || link.origin !== location.origin || !['https:', 'blob:'].includes(link.protocol)) return;
        event.preventDefault();
        if (busy) return;
        busy = true;
        try {
            const response = await fetch(link.href, { mode: 'same-origin', redirect: 'error' });
            if (!response.ok || Number(response.headers.get('content-length')) > 52428800) return fail();
            file = await response.blob();
            if (file.size > 52428800) return fail();
            offset = 0;
            channel.postMessage(JSON.stringify({name: link.download, type: file.type, size: file.size}));
        } catch { fail(); }
    }, true);
})();
