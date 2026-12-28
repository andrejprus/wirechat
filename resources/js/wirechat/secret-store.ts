/** Keys of this browser. CryptoKeys that cannot be exported are stored as they are. */
const DATABASE = 'wirechat-secret';
const STORE = 'keys';

function open(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DATABASE, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(STORE);
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function run<T>(mode: IDBTransactionMode, work: (store: IDBObjectStore) => IDBRequest<T>): Promise<T> {
    const database = await open();
    try {
        return await new Promise<T>((resolve, reject) => {
            const transaction = database.transaction(STORE, mode);
            const request = work(transaction.objectStore(STORE));
            transaction.oncomplete = () => resolve(request.result);
            transaction.onerror = () => reject(transaction.error);
            transaction.onabort = () => reject(transaction.error);
        });
    } finally {
        database.close();
    }
}

export const read = <T>(key: string): Promise<T | undefined> => run('readonly', store => store.get(key) as IDBRequest<T | undefined>);
export const write = (key: string, value: unknown) => run('readwrite', store => store.put(value, key));

/** Every entry of one account, when its browser key was revoked or replaced. */
export async function wipe(owner: string): Promise<void> {
    const keys = await run('readonly', store => store.getAllKeys());
    for (const key of keys) {
        // Pinned identities, accepted members and verified signing keys stay: they are public, and
        // a change or a newcomer must still be noticed.
        if (typeof key === 'string' && key.startsWith(`${owner}|`) && !['pin', 'roster', 'signer'].some(kept => key.startsWith(`${owner}|${kept}|`))) {
            await run('readwrite', store => store.delete(key));
        }
    }
}
