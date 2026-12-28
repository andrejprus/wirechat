<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Facades\WirechatEncryption;
use Wirechat\Wirechat\Models\Message;

/**
 * HMAC-SHA256 signatures that make a changed message or attachment row, or a
 * replaced file, detectable. The key is derived from APP_KEY, so whoever writes
 * to the database or the disk without it cannot forge them.
 *
 * Verification works on stored (raw) rows and needs no query.
 */
class MessageSignatures
{
    public const string OK = 'ok';

    public const string FAILED = 'failed';

    public const string UNSIGNED = 'unsigned';

    /** The row was read without the columns a signature covers, or is not stored yet. */
    public const string UNKNOWN = 'unknown';

    private const string LABEL = 'wirechat:message-signature:v1';

    private const string FORMAT = '1';

    private const array MESSAGE_COLUMNS = ['uid', 'conversation_id', 'participant_id', 'reply_id', 'type', 'body', 'meta', 'created_at', 'signed_facts', 'signature', 'signature_key'];

    private const array ATTACHMENT_COLUMNS = ['attachable_type', 'attachable_id', 'file_path', 'file_name', 'original_name', 'mime_type', 'meta', 'content_hash', 'signature', 'signature_key'];

    /** The parts of a message's `meta` that decide what a reader sees. */
    private const array META_KEYS = ['forwarded', 'quote', 'service', 'mentions', 'caption_of', 'album', 'edited_at'];

    /** @var array<string, string>|null Derived keys by their id, the current one first. */
    private ?array $keys = null;

    /** @var array<string, true> Tables known to have the columns. */
    private array $ready = [];

    /** @var array<string, array{0: string, 1: string}> */
    private array $senders = [];

    /** @var array<string, string|null> */
    private array $hashes = [];

    /** @var array<string, true> */
    private array $reported = [];

    /** Whether unsigned rows count as tampered. Turn on once every row is signed. */
    public function strict(): bool
    {
        return (bool) config('wirechat.signatures.strict', false);
    }

    /** Whether the table has been migrated. Only a yes is remembered. */
    public function ready(Model $model): bool
    {
        $connection = $model->getConnection();
        $key = $connection->getName().'|'.$model->getTable();

        if (! isset($this->ready[$key]) && $connection->getSchemaBuilder()->hasColumn($model->getTable(), 'signature')) {
            $this->ready[$key] = true;
        }

        return isset($this->ready[$key]);
    }

    /** @param  array<string, mixed>  $row  A stored message row. */
    public function messageStatus(array $row): string
    {
        return $this->status($row, self::MESSAGE_COLUMNS, function (array $row): ?string {
            $facts = $this->facts($row);

            // A force-deleted parent nulls the reply in SQL; it cannot point elsewhere.
            if ($facts === null || ($row['reply_id'] !== null && (string) $row['reply_id'] !== $facts['r'])) {
                return null;
            }

            return $this->messagePayload($row);
        });
    }

    /** @param  array<string, mixed>  $row  A stored attachment row. */
    public function attachmentStatus(array $row): string
    {
        return $this->status($row, self::ATTACHMENT_COLUMNS, $this->attachmentPayload(...));
    }

    /**
     * The sender a message was signed for.
     *
     * @param  array<string, mixed>  $row
     * @return array{0: string, 1: string}|null
     */
    public function signedSender(array $row): ?array
    {
        return $this->facts($row)['s'] ?? null;
    }

    /**
     * The columns that sign a message row.
     *
     * @param  array<string, mixed>  $row
     * @param  array{0: string, 1: string}  $sender  Morph type and key of the participant.
     * @return array{uid: string, signed_facts: string, signature: string, signature_key: string}
     */
    public function signMessage(array $row, array $sender): array
    {
        $row['uid'] = filled($row['uid'] ?? null) ? $row['uid'] : (string) Str::uuid();
        $row['signed_facts'] = $this->encode([
            'r' => isset($row['reply_id']) ? (string) $row['reply_id'] : null,
            's' => $sender,
        ]);

        return ['uid' => $row['uid'], 'signed_facts' => $row['signed_facts']] + $this->sign($this->messagePayload($row));
    }

    /**
     * The columns that sign an attachment row.
     *
     * @param  array<string, mixed>  $row
     * @return array{content_hash: string|null, signature: string, signature_key: string}
     */
    public function signAttachment(array $row, ?string $contentHash): array
    {
        $row['content_hash'] = $contentHash;

        return ['content_hash' => $contentHash] + $this->sign($this->attachmentPayload($row));
    }

    /**
     * Who the participant is, as signed with their messages.
     *
     * @return array{0: string, 1: string}
     */
    public function sender(Model $message, mixed $participantId): array
    {
        $key = $message->getConnectionName().'|'.$participantId;

        if (! isset($this->senders[$key])) {
            $participant = Wirechat::participantModel()->setConnection($message->getConnectionName())
                ->newQueryWithoutScopes()->whereKey($participantId)->toBase()
                ->first(['participantable_type', 'participantable_id']);

            if ($participant === null) {
                return ['', ''];
            }

            $this->senders[$key] = [(string) $participant->participantable_type, (string) $participant->participantable_id];
        }

        return $this->senders[$key];
    }

    /**
     * SHA-256 of a stored file, or null when there is none. Read once per
     * request, so callers can hash before they open a write transaction.
     */
    public function hashFile(string $path): ?string
    {
        if (! array_key_exists($path, $this->hashes)) {
            $this->hashes[$path] = $this->hashNow($path);
        }

        return $this->hashes[$path];
    }

    public function forgetHash(string $path): void
    {
        unset($this->hashes[$path]);
    }

    /**
     * Whether a file may be handed out: its row verifies and it still holds the
     * signed bytes. A download reads the file once; later requests for the same
     * unchanged file, such as the ranges of a video, use the cached answer.
     */
    public function fileIntact(Model $attachment, ?Model $message = null): bool
    {
        $row = $attachment->getRawOriginal();

        // Who may have a file follows from its message, so that one must verify too.
        if (($row['attachable_type'] ?? null) === Wirechat::messageModel()->getMorphClass()) {
            // The caller has usually read the message already.
            $message ??= $attachment->relationLoaded('attachable') ? $attachment->getRelation('attachable')
                : Wirechat::messageModelClass()::query()->withoutGlobalScopes()->find($row['attachable_id']);

            if ($message instanceof Message && $message->isTampered()) {
                return false;
            }
        }

        $status = $this->attachmentStatus($row);

        if ($status === self::UNKNOWN || ($status === self::UNSIGNED && ! $this->strict())) {
            return true;
        }

        // Signed while the file was absent: the row is genuine, its bytes were never seen.
        if ($status === self::OK && $row['content_hash'] === null && ! $this->strict()) {
            return true;
        }

        $intact = false;

        if ($status === self::OK && is_string($row['content_hash'])) {
            $path = (string) $row['file_path'];
            $disk = Storage::disk(Wirechat::storage()->diskOf($path));

            try {
                $local = $disk->path($path);
                // The change time cannot be set back the way the modification time can.
                $stat = is_file($local) ? stat($local) : false;
                $version = $stat === false
                    ? [$disk->size($path), $disk->lastModified($path)]
                    : [$stat['ino'], $stat['size'], $stat['mtime'], $stat['ctime']];

                $key = 'wirechat:intact:'.hash('sha256', $this->encode([$path, $row['signature'], $version]));
                $intact = Cache::get($key) === true;

                if (! $intact && hash_equals($row['content_hash'], (string) $this->hashNow($path))) {
                    $intact = true;
                    Cache::put($key, true, now()->addDay());
                }
            } catch (Throwable) {
                $intact = false;
            }
        }

        if (! $intact) {
            $this->report('attachment', $attachment->getKey());
        }

        return $intact;
    }

    /** Only the id goes to the log: never what the row holds. */
    public function report(string $kind, mixed $id): void
    {
        if (! isset($this->reported[$kind.$id])) {
            $this->reported[$kind.$id] = true;
            Log::warning("Wirechat {$kind} failed its signature check.", ["{$kind}_id" => $id]);
        }
    }

    private function hashNow(string $path): ?string
    {
        try {
            $stream = Storage::disk(Wirechat::storage()->diskOf($path))->readStream($path);

            if (! is_resource($stream)) {
                return null;
            }

            $context = hash_init('sha256');
            hash_update_stream($context, $stream);
            fclose($stream);

            return hash_final($context);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $columns
     * @param  callable(array<string, mixed>): ?string  $payload
     */
    private function status(array $row, array $columns, callable $payload): string
    {
        foreach ($columns as $column) {
            if (! array_key_exists($column, $row)) {
                return self::UNKNOWN;
            }
        }

        if ($row['signature'] === null) {
            return self::UNSIGNED;
        }

        $key = $this->keys()[(string) $row['signature_key']] ?? null;

        try {
            $signed = $key === null ? null : $payload($row);
        } catch (Throwable) {
            $signed = null;
        }

        return $signed !== null && hash_equals(hash_hmac('sha256', $signed, $key), (string) $row['signature'])
            ? self::OK : self::FAILED;
    }

    /** @return array{signature: string, signature_key: string} */
    private function sign(string $payload): array
    {
        $id = array_key_first($this->keys());

        return ['signature' => hash_hmac('sha256', $payload, $this->keys()[$id]), 'signature_key' => (string) $id];
    }

    /** @return array<string, string> */
    private function keys(): array
    {
        if ($this->keys !== null) {
            return $this->keys;
        }

        $keys = [];

        foreach ([config('app.key'), ...(array) config('app.previous_keys')] as $secret) {
            if (! is_string($secret) || $secret === '') {
                continue;
            }

            if (str_starts_with($secret, 'base64:')) {
                $secret = (string) base64_decode(substr($secret, 7));
            }

            $derived = hash_hmac('sha256', self::LABEL, $secret, true);
            $keys[self::FORMAT.':'.substr(hash('sha256', $derived), 0, 12)] ??= $derived;
        }

        if ($keys === []) {
            throw new \RuntimeException('Wirechat signs messages with a key derived from APP_KEY, which is empty.');
        }

        return $this->keys = $keys;
    }

    /**
     * A JSON list: every field keeps its place and null differs from ''.
     *
     * @param  array<string, mixed>  $row
     */
    private function messagePayload(array $row): string
    {
        $meta = $this->decode($row['meta'] ?? null);
        $body = $row['body'] ?? null;

        if ($body !== null) {
            $body = base64_encode((string) WirechatEncryption::decryptStringFromStorage((string) $body, $meta));
        }

        $parts = [];
        foreach (self::META_KEYS as $key) {
            $parts[] = array_key_exists($key, $meta) ? [$this->sorted($meta[$key])] : null;
        }

        // The quoted text may be stored encrypted; what it says is what is signed.
        $quote = $meta['quote'] ?? null;
        if (is_array($quote) && is_string($quote['text'] ?? null)) {
            $text = (string) WirechatEncryption::decryptStringFromStorage($quote['text'], (array) ($quote['meta'] ?? []));
            $parts[array_search('quote', self::META_KEYS, true)] = [base64_encode($text), (int) ($quote['offset'] ?? 0)];
        }

        return $this->encode([
            'message',
            (string) $row['uid'],
            (string) $row['conversation_id'],
            (string) $row['participant_id'],
            (string) $row['type'],
            $row['created_at'] === null ? null : (string) $row['created_at'],
            (string) $row['signed_facts'],
            $body,
            $parts,
        ]);
    }

    /** @param  array<string, mixed>  $row */
    private function attachmentPayload(array $row): string
    {
        return $this->encode([
            'attachment',
            (string) $row['attachable_type'],
            (string) $row['attachable_id'],
            (string) $row['file_path'],
            (string) $row['file_name'],
            (string) $row['original_name'],
            (string) $row['mime_type'],
            $this->sorted($this->decode($row['meta'] ?? null)),
            $row['content_hash'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{r: string|null, s: array{0: string, 1: string}}|null
     */
    private function facts(array $row): ?array
    {
        $facts = $this->decode($row['signed_facts'] ?? null);
        $sender = $facts['s'] ?? null;

        if (! array_key_exists('r', $facts) || ! is_array($sender) || ! is_string($sender[0] ?? null) || ! is_string($sender[1] ?? null)) {
            return null;
        }

        return ['r' => is_string($facts['r']) ? $facts['r'] : null, 's' => [$sender[0], $sender[1]]];
    }

    /** @return array<array-key, mixed> */
    private function decode(mixed $json): array
    {
        $value = is_string($json) ? json_decode($json, true) : $json;

        return is_array($value) ? $value : [];
    }

    private function sorted(mixed $value): mixed
    {
        if (is_array($value)) {
            ksort($value);

            return array_map($this->sorted(...), $value);
        }

        return $value;
    }

    private function encode(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }
}
