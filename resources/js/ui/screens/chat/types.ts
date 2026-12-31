// The answers of the reads of an open chat, as the server's resources give them.

import type { LiveConfig } from '../../../wirechat/live';
import type { SlotEntry } from '../../core/slots';

export type Id = number | string;

export interface Picture {
    name: string;
    path: string;
}

export interface Segment {
    text: string;
    href: string | null;
    invite: string | null;
    mention: { own: boolean } | null;
}

export interface Text {
    segments: Segment[];
    folds: boolean;
    split: { part: number; of: number } | null;
    sameAsPrevious: boolean;
    sameAsNext: boolean;
    senderName: string | null;
    invite: { name: string; coverUrl: string | null; link: string } | null;
}

export interface Reply {
    label: string;
    deleted?: boolean;
    id?: number;
    quote?: { text: string; offset: number };
    text?: string | null;
    media?: { url: string; video: boolean; note: boolean; name: string | null; viewId: number | null };
}

export type Attachment =
    | { hidden: true; kind?: undefined; id?: undefined }
    | { hidden?: undefined; kind: 'voice' | 'video_note'; id: number; url: string; name: string; label: string; duration: number | null; durationLabel: string | null }
    | { hidden?: undefined; kind: 'audio'; id: number; url: string; name: string; duration: number | null; durationLabel: string | null }
    | { hidden?: undefined; kind: 'video'; id: number; url: string; width: number | null; height: number | null; portrait: boolean; duration: number | null; durationLabel: string | null }
    | {
        hidden?: undefined; kind: 'image'; id: number; url: string; width: number | null; height: number | null; orientation: string; frame: string | null;
        tags: { tags: { index: number; label: string; own: boolean; opens: boolean }[]; token: string } | null;
    }
    | { hidden?: undefined; kind: 'file'; id?: undefined; name: string; extension: string; iconExtension: string; size: string | null; token: string };

export interface Row {
    id: number;
    mine: boolean;
    sentAt: string | null;
    startsRun: boolean;
    startsUnread: boolean;
    service?: { text?: string; pinned?: number; by?: string | null };
    clock?: string;
    sender?: { name: string; avatarUrl: string | null } | null;
    emoji?: string | null;
    text?: Text | null;
    edited?: boolean;
    album?: string | null;
    receipt?: 'sent' | 'delivered' | 'read' | null;
    forwarded?: { name: string; linked: boolean } | null;
    reply?: Reply | null;
    attachment?: Attachment | null;
    needsReply?: boolean;
    important?: boolean;
    reactions?: { emoji: string; count: number; mine: boolean; names: string }[];
}

/** A row as the list draws it: with its day, and whether the server's day starts with it. */
export interface Shown extends Row {
    day: string;
    opensDay: boolean;
}

export interface Header {
    title: string | null;
    avatarUrl: string | null;
    group: boolean;
    self: boolean;
    verified: boolean;
    announcement: string | null;
    disappearing: boolean;
    showsOnline: boolean;
    muted: boolean;
    canMute: boolean;
    muteDurations: string[];
    menu: boolean;
    clearable: boolean;
    deletable: boolean;
    leavable: boolean;
    requestPending: boolean;
    secretStartUrl: string | null;
    chatsUrl: string | null;
    joinRequests: { count: number; latestId: number | string; summary: string | null } | null;
    peerStatus: { text: string; emoji: string | null; ends: number | null } | null;
    memberCount: string | null;
    statusLine: { memberCount: string | null; typing: boolean; presence: boolean } | null;
    lockable: boolean;
}

export interface Head {
    type: string;
    header: Header;
    live: { follow: LiveConfig | null; channels: { name: string; events: string[] }[] };
    footer: { canCompose: boolean; notice: 'request' | 'admins' | 'self' | 'unavailable' | 'pending' | null };
    solidTone: boolean;
}

export interface Answer {
    days: { label: string; date: string | null; rows: Row[] }[];
    window: string | null;
    older: boolean;
    newer: boolean;
    anchor: number | null;
    jumped: boolean;
    unread: { cursor: string; above: boolean };
    unreadBelow: number;
    head: Head;
    changes: { url: string | null; digest: string | null; channels: string };
    slots?: SlotEntry[];
}

/** What the screen shows of a chat. */
export interface View {
    rows: Shown[];
    window: string | null;
    older: boolean;
    newer: boolean;
    above: boolean;
    unreadBelow: number;
    head: Head;
    changes: Answer['changes'];
    slots: SlotEntry[];
}
