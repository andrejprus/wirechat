// Where each account stopped in the long videos it watched, kept in this browser
// only and removed with the drafts on logout.
import { purgedSince, resumePrefix } from './private-storage';

/** Shorter videos start over, in seconds. */
const longVideo = 60;
/** Closer to the start or the end than this is not a place to return to. */
const margin = 10;
const limit = 100;

type Places = [string, number][];

function read(key: string): Places {
    try {
        const places: unknown = JSON.parse(window.localStorage.getItem(key) ?? '[]');
        return Array.isArray(places) ? places.filter((place): place is [string, number] =>
            Array.isArray(place) && typeof place[0] === 'string' && typeof place[1] === 'number') : [];
    } catch {
        return [];
    }
}

/** The file, without the query a signed address changes every time. */
function fileOf(media: HTMLMediaElement) {
    const source = media.currentSrc || media.src;
    try {
        const url = new URL(source);
        return url.protocol === 'blob:' ? '' : url.pathname;
    } catch {
        return '';
    }
}

/**
 * Follows the videos of one player. `scope` names the panel and the account, so
 * nothing is kept where the page does not say who is watching.
 */
export function keepPlace(scope: () => string | undefined) {
    const opened = Date.now();
    let saved = { file: '', time: 0 };

    const target = (media: HTMLMediaElement) => {
        const owner = scope();
        const file = fileOf(media);
        // A video message loops silently and is short.
        if (!owner || !file || media.dataset?.wcLoop !== undefined || !(media.duration >= longVideo)
            || !Number.isFinite(media.duration)) return null;
        return { key: `${resumePrefix}${owner}:videos`, file };
    };

    return {
        restore(media: HTMLMediaElement) {
            const found = target(media);
            const time = found && read(found.key).find(([file]) => file === found.file)?.[1];
            if (found && time && time < media.duration - margin && media.currentTime < 1) {
                saved = { file: found.file, time };
                media.currentTime = time;
            }
        },
        /** While playing, every few seconds; `now` for a pause. */
        save(media: HTMLMediaElement, now = false) {
            const found = target(media);
            if (!found || purgedSince(found.key, opened)) return;
            const time = media.currentTime;
            // A new source reports zero before it has played: that forgets nothing.
            if (time < margin) return;
            if (!now && found.file === saved.file && Math.abs(time - saved.time) < 3) return;
            saved = { file: found.file, time };
            const places = read(found.key).filter(([file]) => file !== found.file);
            if (time < media.duration - margin) places.push([found.file, Math.floor(time)]);
            try {
                window.localStorage.setItem(found.key, JSON.stringify(places.slice(-limit)));
            } catch {
                // Storage can be refused: the video then starts over.
            }
        },
    };
}
