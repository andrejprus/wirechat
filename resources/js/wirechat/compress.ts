/**
 * Photos are made smaller in the browser before they are uploaded: the longest
 * side is bounded and the file becomes a JPEG, which also drops its metadata.
 */
export interface CompressionRules {
    side: number;
    hdSide: number;
    quality: number;
}

export interface CompressionChoice {
    on: boolean;
    hd: boolean;
}

const STORAGE_KEY = 'wirechat:photo-compression';

const types = ['image/jpeg', 'image/png', 'image/webp'];

export function compressionChoice(): CompressionChoice {
    try {
        const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '{}') as Partial<CompressionChoice>;
        return { on: stored.on !== false, hd: stored.hd === true };
    } catch {
        return { on: true, hd: false };
    }
}

export function rememberCompression(choice: CompressionChoice) {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify({ on: choice.on, hd: choice.hd }));
    } catch {
        // Private windows may refuse storage; the choice then lasts for this page.
    }
}

export const isPhoto = (file: File) => types.includes(file.type);

/** Animated PNG and WebP would lose all but their first frame. */
export async function animated(file: File) {
    const head = new Uint8Array(await file.slice(0, 65536).arrayBuffer());
    const text = String.fromCharCode(...head.subarray(0, 4096));
    if (file.type === 'image/webp') return text.slice(12, 16) === 'VP8X' && ((head[20] ?? 0) & 0x02) !== 0;
    if (file.type !== 'image/png') return false;
    for (let at = 8; at + 8 <= head.length;) {
        const length = ((head[at]! << 24) | (head[at + 1]! << 16) | (head[at + 2]! << 8) | head[at + 3]!) >>> 0;
        const name = String.fromCharCode(...head.subarray(at + 4, at + 8));
        if (name === 'acTL') return true;
        if (name === 'IDAT') return false;
        at += 12 + length;
    }
    return false;
}

/** The smaller JPEG, or the file itself where that would gain nothing or cannot be done. */
export async function compressPhoto(file: File, side: number, quality: number): Promise<File> {
    if (!isPhoto(file) || typeof createImageBitmap !== 'function' || await animated(file)) return file;
    let bitmap: ImageBitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return file;
    }
    try {
        const scale = Math.min(1, side / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const context = canvas.getContext('2d');
        if (!context) return file;
        // JPEG has no transparency.
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (!blob || (scale === 1 && blob.size >= file.size)) return file;
        const name = file.name.replace(/\.[^.]*$/, '') + '.jpg';
        return new File([blob], name, { type: 'image/jpeg', lastModified: file.lastModified });
    } finally {
        bitmap.close();
    }
}
