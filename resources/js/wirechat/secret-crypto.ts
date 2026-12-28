/**
 * The cryptography of secret chats, on WebCrypto only. Every signed or authenticated
 * statement is a JSON list, so that no field can run into the next.
 *
 * A person has an identity (a signing key and a recovery key). Its private halves leave
 * the browser only encrypted with the recovery code. Each browser has keys of its own,
 * which cannot be exported, certified by the identity. A chat key is wrapped for every
 * browser of both people and for both recovery keys, and signed by the browser that made it.
 *
 * An encrypted group does the same for all its members, and adds two signatures: the
 * sending browser signs every message, because every member holds the same key, and the
 * maker of a key signs whom it was made for (an epoch).
 */
type Bytes = Uint8Array<ArrayBuffer>;

export interface PublicIdentity { signPublic: string; recoveryPublic: string; recoverySignature: string }
export interface StoredIdentity extends PublicIdentity { backup: string; salt: string; iv: string }
export interface PublicDevice { owner: string; uuid: string; ecdhPublic: string; signPublic: string; certificate: string; active: boolean }
export interface Wrap {
    conversation: string; version: number; recipient: string; signer: string; signerDevice: string;
    ephemeral: string; iv: string; wrapped: string; signature: string;
}
export interface LocalDevice {
    uuid: string; identity: string; ecdh: CryptoKey; sign: CryptoKey;
    ecdhPublic: string; signPublic: string; certificate: string;
}
export interface Payload { t: string; r?: string }
/** In a group, d names the sending browser and s is its signature. */
export interface Envelope { v: number; u: string; i: string; c: string; d?: string; s?: string }
export interface Epoch {
    version: number; members: string[]; recipients: string[]; commitment: string;
    signer: string; signerDevice: string; signature: string;
}

const ECDH = { name: 'ECDH', namedCurve: 'P-256' } as const;
const ECDSA = { name: 'ECDSA', namedCurve: 'P-256' } as const;
const SIGNATURE = { name: 'ECDSA', hash: 'SHA-256' } as const;
const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
const PREFIX = 'wcs1:';

// Made on demand: this module is also loaded where neither exists.
const bytes = (text: string): Bytes => new Uint8Array(new TextEncoder().encode(text));
const read = (data: BufferSource): string => new TextDecoder('utf-8', { fatal: true }).decode(data);
const statement = (...parts: (string | number)[]): Bytes => bytes(JSON.stringify(parts));
const random = (length: number): Bytes => crypto.getRandomValues(new Uint8Array(length));

export function encode(data: ArrayBuffer | Bytes): string {
    let binary = '';
    for (const byte of new Uint8Array(data)) binary += String.fromCharCode(byte);

    return btoa(binary).replaceAll('+', '-').replaceAll('/', '_').replaceAll('=', '');
}

export function decode(text: string): Bytes {
    const binary = atob(text.replaceAll('-', '+').replaceAll('_', '/'));
    const data = new Uint8Array(binary.length);
    for (let index = 0; index < binary.length; index++) data[index] = binary.charCodeAt(index);

    return data;
}

export function uuid(): string {
    const data = random(16);
    data[6] = (data[6]! & 0x0f) | 0x40;
    data[8] = (data[8]! & 0x3f) | 0x80;
    const hex = Array.from(data, byte => byte.toString(16).padStart(2, '0')).join('');

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

/** 160 random bits, written in groups of four. */
export function newRecoveryCode(): string {
    let bits = 0;
    let value = 0;
    let code = '';
    for (const byte of random(20)) {
        value = ((value << 8) | byte) & 0xffff;
        bits += 8;
        while (bits >= 5) {
            bits -= 5;
            code += ALPHABET[(value >>> bits) & 31];
        }
    }

    return code.match(/.{4}/g)!.join('-');
}

/** The code as it may be typed: any case, with or without dashes and spaces. */
export function normalizeCode(input: string): string | null {
    const code = input.toUpperCase().replaceAll('O', '0').replace(/[IL]/g, '1').replace(/[^0-9A-Z]/g, '');

    return code.length === 32 && [...code].every(letter => ALPHABET.includes(letter)) ? code : null;
}

async function derive(secret: BufferSource, salt: Bytes, info: Bytes): Promise<CryptoKey> {
    const material = await crypto.subtle.importKey('raw', secret, 'HKDF', false, ['deriveKey']);

    return crypto.subtle.deriveKey({ name: 'HKDF', hash: 'SHA-256', salt, info }, material,
        { name: 'AES-GCM', length: 256 }, false, ['encrypt', 'decrypt']);
}

const publicKey = async (key: CryptoKey): Promise<string> => encode(await crypto.subtle.exportKey('raw', key));
const ecdhKey = (raw: string) => crypto.subtle.importKey('raw', decode(raw), ECDH, false, []);
const verifyKey = (raw: string) => crypto.subtle.importKey('raw', decode(raw), ECDSA, false, ['verify']);
const sign = async (key: CryptoKey, data: Bytes): Promise<string> => encode(await crypto.subtle.sign(SIGNATURE, key, data));

async function verify(signer: string, signature: string, data: Bytes): Promise<boolean> {
    try {
        return await crypto.subtle.verify(SIGNATURE, await verifyKey(signer), decode(signature), data);
    } catch {
        return false;
    }
}

const gcm = (iv: Bytes, additionalData: Bytes) => ({ name: 'AES-GCM', iv, additionalData }) as const;

export async function createIdentity(me: string, code: string): Promise<StoredIdentity> {
    // Extractable only long enough to be written into the backup.
    const signing = await crypto.subtle.generateKey(ECDSA, true, ['sign', 'verify']);
    const recovery = await crypto.subtle.generateKey(ECDH, true, ['deriveBits']);
    const signPublic = await publicKey(signing.publicKey);
    const recoveryPublic = await publicKey(recovery.publicKey);
    const salt = random(16);
    const iv = random(12);
    const secret = await derive(bytes(code), salt, bytes('wcs1-backup'));
    const backup = await crypto.subtle.encrypt(gcm(iv, statement('wcs1-backup', me, signPublic, recoveryPublic)), secret,
        bytes(JSON.stringify({
            sign: await crypto.subtle.exportKey('jwk', signing.privateKey),
            recovery: await crypto.subtle.exportKey('jwk', recovery.privateKey),
        })));

    return {
        signPublic, recoveryPublic,
        recoverySignature: await sign(signing.privateKey, statement('wcs1-recovery', me, recoveryPublic)),
        backup: encode(backup), salt: encode(salt), iv: encode(iv),
    };
}

/** Throws on a wrong code, or when the server's public keys are not the ones in the backup. */
export async function openBackup(me: string, identity: StoredIdentity, code: string): Promise<{ sign: CryptoKey; recovery: CryptoKey }> {
    const secret = await derive(bytes(code), decode(identity.salt), bytes('wcs1-backup'));
    const plain = await crypto.subtle.decrypt(
        gcm(decode(identity.iv), statement('wcs1-backup', me, identity.signPublic, identity.recoveryPublic)),
        secret, decode(identity.backup));
    const keys = JSON.parse(read(plain)) as { sign: JsonWebKey; recovery: JsonWebKey };

    return {
        sign: await crypto.subtle.importKey('jwk', keys.sign, ECDSA, false, ['sign']),
        recovery: await crypto.subtle.importKey('jwk', keys.recovery, ECDH, false, ['deriveBits']),
    };
}

export const recoveryIsAuthentic = (owner: string, identity: PublicIdentity): Promise<boolean> =>
    verify(identity.signPublic, identity.recoverySignature, statement('wcs1-recovery', owner, identity.recoveryPublic));

const certificateStatement = (owner: string, id: string, ecdh: string, signing: string) =>
    statement('wcs1-device', owner, id, ecdh, signing);

export async function createDevice(me: string, identityKey: CryptoKey, identity: string): Promise<LocalDevice> {
    const ecdh = await crypto.subtle.generateKey(ECDH, false, ['deriveBits']);
    const signing = await crypto.subtle.generateKey(ECDSA, false, ['sign', 'verify']);
    const id = uuid();
    const ecdhPublic = await publicKey(ecdh.publicKey);
    const signPublic = await publicKey(signing.publicKey);

    return {
        uuid: id, identity, ecdh: ecdh.privateKey, sign: signing.privateKey, ecdhPublic, signPublic,
        certificate: await sign(identityKey, certificateStatement(me, id, ecdhPublic, signPublic)),
    };
}

export const deviceIsAuthentic = (device: PublicDevice, identity: PublicIdentity): Promise<boolean> =>
    verify(identity.signPublic, device.certificate, certificateStatement(device.owner, device.uuid, device.ecdhPublic, device.signPublic));

const wrapStatement = (label: string, wrap: Pick<Wrap, 'conversation' | 'version' | 'recipient'>, ...rest: string[]) =>
    statement(label, wrap.conversation, wrap.version, wrap.recipient, ...rest);

export async function wrapChatKey(
    raw: Bytes, target: Pick<Wrap, 'conversation' | 'version' | 'recipient'>, recipientPublic: string, device: LocalDevice,
): Promise<Pick<Wrap, 'recipient' | 'ephemeral' | 'iv' | 'wrapped' | 'signature'>> {
    const once = await crypto.subtle.generateKey(ECDH, false, ['deriveBits']);
    const ephemeral = await publicKey(once.publicKey);
    const shared = await crypto.subtle.deriveBits({ name: 'ECDH', public: await ecdhKey(recipientPublic) }, once.privateKey, 256);
    const info = wrapStatement('wcs1-wrap', target);
    const iv = random(12);
    const wrapped = encode(await crypto.subtle.encrypt(gcm(iv, info), await derive(shared, decode(ephemeral), info), raw));

    return {
        recipient: target.recipient, ephemeral, iv: encode(iv), wrapped,
        signature: await sign(device.sign, wrapStatement('wcs1-wrap-signature', target, ephemeral, encode(iv), wrapped)),
    };
}

/** Binds an epoch to one key without telling it: the key is 256 random bits. */
export async function keyCheck(conversation: string, version: number, raw: Bytes): Promise<string> {
    return encode(await crypto.subtle.digest('SHA-256', statement('wcs1-key-check', conversation, version, encode(raw))));
}

const epochStatement = (conversation: string, epoch: Omit<Epoch, 'signature'>) =>
    statement('wcs1-epoch', conversation, epoch.version, epoch.signer, epoch.signerDevice,
        JSON.stringify(epoch.members), JSON.stringify(epoch.recipients), epoch.commitment);

export const signEpoch = (conversation: string, epoch: Omit<Epoch, 'signature'>, key: CryptoKey): Promise<string> =>
    sign(key, epochStatement(conversation, epoch));

export const epochIsSigned = (conversation: string, epoch: Epoch, signerPublic: string): Promise<boolean> =>
    verify(signerPublic, epoch.signature, epochStatement(conversation, epoch));

/** The chat key, after the signature of the browser that wrapped it has been checked. */
export async function unwrapChatKey(
    wrap: Wrap, signerPublic: string, privateKey: CryptoKey,
): Promise<{ key: CryptoKey; check: string } | null> {
    const signed = wrapStatement('wcs1-wrap-signature', wrap, wrap.ephemeral, wrap.iv, wrap.wrapped);
    if (!await verify(signerPublic, wrap.signature, signed)) return null;

    try {
        const shared = await crypto.subtle.deriveBits({ name: 'ECDH', public: await ecdhKey(wrap.ephemeral) }, privateKey, 256);
        const info = wrapStatement('wcs1-wrap', wrap);
        const raw = new Uint8Array(await crypto.subtle.decrypt(gcm(decode(wrap.iv), info),
            await derive(shared, decode(wrap.ephemeral), info), decode(wrap.wrapped)));
        const key = await crypto.subtle.importKey('raw', raw, 'AES-GCM', false, ['encrypt', 'decrypt']);
        const check = await keyCheck(wrap.conversation, wrap.version, raw);
        raw.fill(0);

        return { key, check };
    } catch {
        return null;
    }
}

const messageStatement = (conversation: string, sender: string, version: number, id: string) =>
    statement('wcs1-message', conversation, sender, version, id);

const signedStatement = (conversation: string, sender: string, envelope: Envelope) =>
    statement('wcs1-group-message', conversation, sender, envelope.d!, envelope.v, envelope.u, envelope.i, envelope.c);

export async function messageIsSigned(conversation: string, sender: string, envelope: Envelope, signerPublic: string): Promise<boolean> {
    return envelope.d !== undefined && envelope.s !== undefined
        && verify(signerPublic, envelope.s, signedStatement(conversation, sender, envelope));
}

/** With a signer, as in a group, the envelope also carries its signature. */
export async function encryptMessage(
    key: CryptoKey, conversation: string, sender: string, version: number, id: string, payload: Payload,
    signer?: Pick<LocalDevice, 'uuid' | 'sign'>,
): Promise<string> {
    // Padded so that the length says little about the text.
    const json = bytes(JSON.stringify(payload));
    const padded = new Uint8Array(Math.ceil((json.length + 1) / 64) * 64).fill(32);
    padded.set(json);
    const iv = random(12);
    const cipher = await crypto.subtle.encrypt(gcm(iv, messageStatement(conversation, sender, version, id)), key, padded);
    const envelope: Envelope = { v: version, u: id, i: encode(iv), c: encode(cipher) };
    if (signer) {
        envelope.d = signer.uuid;
        envelope.s = await sign(signer.sign, signedStatement(conversation, sender, envelope));
    }

    return PREFIX + encode(bytes(JSON.stringify(envelope)));
}

export function readEnvelope(body: string): Envelope | null {
    try {
        const envelope = JSON.parse(read(decode(body.slice(PREFIX.length)))) as Envelope;

        return body.startsWith(PREFIX) && typeof envelope.v === 'number' && typeof envelope.u === 'string' ? envelope : null;
    } catch {
        return null;
    }
}

export async function decryptMessage(key: CryptoKey, conversation: string, sender: string, envelope: Envelope): Promise<Payload | null> {
    try {
        const plain = await crypto.subtle.decrypt(
            gcm(decode(envelope.i), messageStatement(conversation, sender, envelope.v, envelope.u)), key, decode(envelope.c));
        const payload = JSON.parse(read(plain)) as Payload;

        return typeof payload.t === 'string' ? payload : null;
    } catch {
        return null;
    }
}

/** The same 60 digits for both people, from both identity keys. */
export async function safetyNumber(identities: [string, string][]): Promise<string> {
    const sorted = [...identities].sort(([one], [other]) => one < other ? -1 : 1);
    const hash = new Uint8Array(await crypto.subtle.digest('SHA-512', bytes(JSON.stringify(['wcs1-safety', sorted]))));
    const groups: string[] = [];
    for (let index = 0; index < 12; index++) {
        const chunk = hash.subarray(index * 5, index * 5 + 5).reduce((sum, byte) => sum * 256 + byte, 0);
        groups.push(String(chunk % 100000).padStart(5, '0'));
    }

    return groups.join(' ');
}
