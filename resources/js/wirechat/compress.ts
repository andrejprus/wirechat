/**
 * Photos are made smaller in the browser before they are uploaded: the longest
 * side is bounded and the metadata goes. The server does the same again for what
 * still arrives large.
 */
import { isPhoto, type CompressionRules, type Layer } from './composer-wire';

export const photoFont = 'system-ui, sans-serif';
const maxEditorPixels = 16_000_000;

/**
 * Whether redrawing the file would change what it is: an animated PNG or WebP, or a
 * GIF under another name, which the server has to see as it is to refuse it.
 */
export async function animated(file: File) {
    // Only PNG needs a walk through the chunks. A WebP flag is in its header.
    const bytes = file.type === 'image/png' ? 65536 : 21;
    const head = new Uint8Array(await file.slice(0, bytes).arrayBuffer());
    const tag = (at: number) => String.fromCharCode(...head.subarray(at, at + 4));
    if (tag(0) === 'GIF8') return true;
    if (file.type === 'image/webp') return tag(12) === 'VP8X' && ((head[20] ?? 0) & 0x02) !== 0;
    if (file.type !== 'image/png') return false;
    const chunks = new DataView(head.buffer);
    for (let at = 8; at + 8 <= head.length;) {
        const name = tag(at + 4);
        if (name === 'acTL') return true;
        if (name === 'IDAT') return false;
        at += 12 + chunks.getUint32(at);
    }
    return false;
}

function transparent(context: CanvasRenderingContext2D) {
    // Read at most 4 MiB of RGBA at a time, and stop on the first transparent pixel.
    const { width, height } = context.canvas;
    const rows = Math.max(1, Math.floor(1_048_576 / width));
    for (let top = 0; top < height; top += rows) {
        const pixels = context.getImageData(0, top, width, Math.min(rows, height - top)).data;
        for (let at = 3; at < pixels.length; at += 4) {
            if (pixels[at]! < 255) return true;
        }
    }
    return false;
}

/** Scale and draw at the final resolution, then encode once. Never substitute
 * the untouched photo for an edit that could not be drawn. */
export async function preparePhoto(file: File, rules: CompressionRules | null | undefined, layers: Layer[] | undefined, allowPng: boolean) {
    const editing = !!layers?.length;
    const fallback = editing ? null : file;
    // The editor already checked the source before enabling drawing.
    if (!editing && (!rules || !isPhoto(file) || typeof createImageBitmap !== 'function' || await animated(file))) return file;
    let bitmap: ImageBitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return fallback;
    }
    const canvas = document.createElement('canvas');
    let context: CanvasRenderingContext2D | null;
    const png = file.type !== 'image/jpeg' && (!editing || allowPng);
    try {
        const { width, height } = bitmap;
        const scale = Math.min(1, rules ? rules.side / Math.max(width, height) : 1,
            editing ? Math.sqrt(maxEditorPixels / (width * height)) : 1);
        const round = editing ? Math.floor : Math.round;
        canvas.width = Math.max(1, round(width * scale));
        canvas.height = Math.max(1, round(height * scale));
        context = canvas.getContext('2d');
        if (!context) return fallback;
        if (editing && !png) {
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
        }
        context.imageSmoothingQuality = 'high';
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    } finally {
        // Release the full resolution bitmap before reading pixels or encoding.
        bitmap.close();
    }
    if (editing) {
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.shadowColor = 'rgba(0, 0, 0, 0.6)';
        for (const layer of layers) {
            const size = layer.size * canvas.width;
            context.font = `600 ${size}px ${photoFont}`;
            context.shadowBlur = size * 0.12;
            context.fillStyle = layer.color;
            context.fillText(layer.text, layer.x * canvas.width, layer.y * canvas.height);
        }
    }
    const type = png && (!rules || transparent(context)) ? 'image/png' : 'image/jpeg';
    const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, type, rules?.quality ?? 0.95));
    // Release the backing store before the next photo in a batch.
    canvas.width = 0;
    if (!blob) return fallback;
    if (!editing && blob.size >= file.size) return file;
    const name = file.name.replace(/\.[^.]*$/, '') + (blob.type === 'image/png' ? '.png' : '.jpg');
    return new File([blob], name, { type: blob.type, lastModified: file.lastModified });
}
