// What the parts of the composer use of the chat component, and their shared state.
import type { Stop } from './alpine';
import type { CompressionRules } from './compress';

export type Field = 'files' | 'media';
export type Progress = (event: CustomEvent<{ progress: number }>) => void;

interface UploadRules {
    extensions: string[];
    maxBytes: number;
    tooMany: string;
    tooLarge: string;
    invalidType: string;
}

export interface UploadOptions extends Record<Field, UploadRules> {
    failed: string;
    batchSize: number;
    maxUploads: number | null;
    maxPostBytes: number;
    dropBusy: string;
    dropUnavailable: string;
    compression?: CompressionRules | null;
}

export interface Transfer {
    field: Field | null;
    progress: number;
    transmitting: boolean;
    disposed: boolean;
    /** Raised by cancelling, so that work still under way gives up. */
    attempt?: number;
}

/** A picked photo, kept so that the choice to compress it can still be changed. */
export interface Original {
    file: File;
    sent: string;
    /** What the editor drew, and on which picture, so that it can be changed again. */
    edit?: { base: File; layers: Layer[] } | undefined;
}

/** One text or emoji on a photo. Place and size are parts of the picture's width and height. */
export interface Layer {
    id: number;
    text: string;
    x: number;
    y: number;
    size: number;
    color: string;
}

export interface Composer {
    $el: HTMLElement;
    $hook(name: 'morph', callback: (event: { toEl: HTMLElement }) => void): Stop;
    $hook(name: 'morphed', callback: Stop): Stop;
    body: string | null;
    media: unknown[];
    files: unknown[];
    sendMessage(): Promise<void>;
    sendLike(): Promise<void>;
    removeReply(): Promise<void>;
    editingMessageId: number | null;
    editLastMessage(): Promise<void>;
    updateMessage(): Promise<void>;
    cancelEditingMessage(): Promise<void>;
    sendAttempt: string | null;
    wasSent(text: string, seconds: number): Promise<boolean>;
    $set(field: 'body', value: string, live: false): void;
    mentionIds?: number[];
    $set(field: 'mentionIds', value: number[], live: false): void;
    interceptMessage(name: 'sendMessage', callback: (hooks: {
        onSend(handler: Stop): void;
        onCancel(handler: Stop): void;
        onFailure(handler: Stop): void;
        onError(handler: Stop): void;
        onSuccess(handler: (hooks: { onSync(handler: Stop): void }) => void): void;
    }) => void): Stop;
    upload(field: Field, file: File, done: Stop, failed: Stop, progress: Progress, cancel: Stop): void;
    uploadMultiple(field: Field, files: File[], done: Stop, failed: Stop, progress: Progress, cancel: Stop): void;
    cancelUpload(field: Field): void;
    removeUpload(field: Field, filename: string, done?: Stop, failed?: Stop): void;
    reorderUploads(field: Field, names: string[]): Promise<void>;
    photoTagCandidates(search: string): Promise<{ id: number; name: string; username?: string | null }[]>;
    applyPhotoEdit(name: string, replacement: string | null, ids: number[]): Promise<void>;
}
