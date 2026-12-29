<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;

/**
 * Which sends are stored already. The token of a send is written in the
 * transaction that stores its messages, under a unique index per participant, so
 * that no repeat of it stores them again, however late it comes.
 *
 * What a send held is noted as keyed hashes only: message bodies are encrypted,
 * and a plain hash of a short one could be guessed.
 */
final class SendTokens
{
    /** A token the browser made, as it is stored; null for anything else. */
    public static function clean(mixed $token): ?string
    {
        return is_string($token) && Str::isUuid($token) ? strtolower($token) : null;
    }

    public static function has(Model $participant, string $token): bool
    {
        return self::find($participant, $token) !== null;
    }

    /** Whether the user stored a send with this token in this chat, which may not exist yet. */
    public static function storedIn(?Conversation $conversation, Model $user, string $token): bool
    {
        $participant = $conversation?->participant($user, withoutGlobalScopes: true);

        return $participant !== null && self::has($participant, $token);
    }

    /**
     * To be called first inside the transaction that stores the messages.
     *
     * @param  ?string  $text  the composer's text, null for a send that is known by its token alone
     * @param  list<string>  $uploads  temporary names of the files sent with it
     * @param  ?string  $quote  names the quoted part of the message replied to, null without one
     *
     * @throws AlreadySent when it is stored: for a send of the composer only if the stored one holds all of it
     */
    public static function claim(Model $participant, string $token, ?string $text = null, array $uploads = [], mixed $reply = null, ?string $quote = null): void
    {
        try {
            self::table($participant)->insert([
                'participant_id' => $participant->getKey(),
                'token' => $token,
                'text_hash' => $text === null ? null : self::hash(trim($text)),
                'upload_hashes' => $uploads === [] ? null : json_encode(array_map(self::hash(...), $uploads)),
                'reply_id' => $reply,
                'quote_hash' => $quote === null ? null : self::hash($quote),
                'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $taken) {
            if ($text === null) {
                throw new AlreadySent;
            }

            // Another send may have committed since the token was looked up,
            // holding something else. The refused insert has the write lock,
            // so what is read now stays so.
            [$next, $stored] = self::resolve($participant, $token, $text, $uploads, $reply, $quote);

            if ($stored) {
                throw new AlreadySent;
            }

            throw_if($next === $token, $taken);
            self::claim($participant, $next, $text, $uploads, $reply, $quote);
        }
    }

    /**
     * For a send of the composer: the token to claim, and whether exactly this
     * was stored already. A token seen with other content does not stand for it:
     * the content gets a token of its own, which repeats just as well.
     *
     * @param  list<string>  $uploads
     * @return array{0: string, 1: bool}
     */
    public static function resolve(Model $participant, string $token, string $text, array $uploads = [], mixed $reply = null, ?string $quote = null): array
    {
        $hash = self::hash(trim($text));

        while (($row = self::find($participant, $token)) !== null) {
            if (self::covers($row, $text, $uploads, $reply, $quote)) {
                return [$token, true];
            }

            $token = hash('sha256', $token.'|'.$hash);
        }

        return [$token, false];
    }

    /** Whether a send with this token stored this text. */
    public static function delivered(Model $participant, string $token, string $text): bool
    {
        $hash = self::hash(trim($text));

        while (($row = self::find($participant, $token)) !== null) {
            if ($row->text_hash === $hash) {
                return true;
            }

            $token = hash('sha256', $token.'|'.$hash);
        }

        return false;
    }

    /**
     * The sends that took any of these files with them. Temporary files are kept
     * for a day, so nothing older can name one.
     *
     * @param  array<array-key, string>  $uploads  temporary file names
     * @return array{uploads: array<array-key, string>, sends: list<object>} the given names that were stored, under their keys
     */
    public static function withUploads(Model $participant, array $uploads): array
    {
        $rows = self::table($participant)->where('participant_id', $participant->getKey())
            ->whereNotNull('upload_hashes')->where('created_at', '>=', now()->subDays(2))->get()->all();
        $wanted = array_map(self::hash(...), $uploads);
        $sends = [];
        $stored = [];

        foreach ($rows as $row) {
            $found = array_intersect($wanted, (array) json_decode((string) $row->upload_hashes, true));

            if ($found !== []) {
                $sends[] = $row;
                $stored += array_intersect_key($uploads, $found);
            }
        }

        return ['uploads' => $stored, 'sends' => $sends];
    }

    /**
     * Whether a stored send holds everything the composer holds now: the same
     * text, no other file, no other reply and no other quoted part of it.
     *
     * @param  list<string>  $uploads
     */
    public static function covers(object $send, string $text, array $uploads = [], mixed $reply = null, ?string $quote = null): bool
    {
        return $send->text_hash === self::hash(trim($text))
            && ($reply === null || (string) $send->reply_id === (string) $reply)
            && ($quote === null || $send->quote_hash === self::hash($quote))
            && array_diff(array_map(self::hash(...), $uploads), (array) json_decode((string) $send->upload_hashes, true)) === [];
    }

    private static function find(Model $participant, string $token): ?object
    {
        return self::table($participant)->useWritePdo()
            ->where('participant_id', $participant->getKey())->where('token', $token)->first();
    }

    private static function table(Model $participant): Builder
    {
        return $participant->getConnection()->table(Wirechat::formatTableName('send_tokens'));
    }

    private static function hash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
