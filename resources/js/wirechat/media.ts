/** Seconds as m:ss. */
export function clock(seconds: number) {
    const total = Number.isFinite(seconds) && seconds > 0 ? Math.floor(seconds) : 0;
    return Math.floor(total / 60) + ':' + String(total % 60).padStart(2, '0');
}

/** Only one recording or video of the chat plays at a time, in every widget on the page. */
export function pauseOthers(current: unknown) {
    for (const media of document.querySelectorAll<HTMLMediaElement>('[data-wc-media] video, [data-wc-media] audio')) {
        // The silent loop of a video message runs on beside anything else.
        const loop = media.muted && media.dataset?.wcLoop !== undefined;
        if (media !== current && !loop) media.pause();
    }
}

/**
 * Plays, and reports only a real failure: scrolling away or closing the widget
 * can interrupt play().
 */
export async function tryPlay(media: HTMLMediaElement, failed: () => void): Promise<boolean> {
    try {
        await media.play();
        return true;
    } catch (reason) {
        if (media.isConnected && !(reason instanceof DOMException && reason.name === 'AbortError')) failed();
        return false;
    }
}
