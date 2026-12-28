/**
 * Photos are made smaller in the browser before they are uploaded: the longest
 * side is bounded and the metadata goes. The server does the same again for what
 * still arrives large.
 */
export interface CompressionRules {
    side: number;
    quality: number;
}

const types = ['image/jpeg', 'image/png', 'image/webp'];

export const isPhoto = (file: File) => types.includes(file.type);

/**
 * Whether redrawing the file would change what it is: an animated PNG or WebP, or a
 * GIF under another name, which the server has to see as it is to refuse it.
 */
export async function animated(file: File) {
    const head = new Uint8Array(await file.slice(0, 65536).arrayBuffer());
    const text = String.fromCharCode(...head.subarray(0, 4096));
    if (text.startsWith('GIF8')) return true;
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

function transparent(context: CanvasRenderingContext2D, canvas: HTMLCanvasElement) {
    const pixels = context.getImageData(0, 0, canvas.width, canvas.height).data;
    for (let at = 3; at < pixels.length; at += 4) {
        if (pixels[at]! < 255) return true;
    }
    return false;
}

/** The smaller picture, or the file itself where that would gain nothing or cannot be done. */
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
        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        // JPEG has no transparency, so a picture that uses it stays a PNG.
        const type = file.type !== 'image/jpeg' && transparent(context, canvas) ? 'image/png' : 'image/jpeg';
        const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, type, quality));
        if (!blob || blob.size >= file.size) return file;
        const name = file.name.replace(/\.[^.]*$/, '') + (type === 'image/png' ? '.png' : '.jpg');
        return new File([blob], name, { type, lastModified: file.lastModified });
    } finally {
        bitmap.close();
    }
}
