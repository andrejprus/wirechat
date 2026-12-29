<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Actions\Chats\OpenPrivateChat;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ConversationPair;
use Wirechat\Wirechat\Services\MessageForwarder;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\ClientValues;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * Forwards chosen messages of one chat to the chats and people picked for them.
 * The messages are read with every guard of their chat; each target is checked
 * on its own, so that one refusing does not stop the others.
 */
class ForwardMessages
{
    /** The first guards of every forward. */
    public function mustBeOffered(Panel $panel, Model|Authenticatable|null $viewer): void
    {
        abort_unless($viewer !== null, 401);
        abort_unless($panel->hasMessageForwarding(), 404);
    }

    /**
     * The chosen messages with their captions, oldest first. Refuses unless the
     * viewer can see every one of them.
     *
     * @param  array<mixed>  $tokens  their keys, encrypted as their rows carry them
     * @return array{0: EloquentCollection<int, Message>, 1: array<int|string, list<int|string>>} the messages, and the files each caption stands under
     */
    public function sources(Panel $panel, Model $viewer, Conversation $conversation, array $tokens, bool $hideCaptions): array
    {
        abort_if($tokens === [] || count($tokens) > MessageForwarder::LIMIT, 422);
        $model = Wirechat::messageModel();
        $ids = array_map(static fn (mixed $token) => is_string($token) ? ClientValues::recordKey($token, $model) : abort(404), $tokens);

        return app(MessageForwarder::class)->sources($viewer, $conversation, $ids, $hideCaptions, $panel);
    }

    /**
     * Sends the copies. The same comment and choices under one name make the same
     * send, which stores nothing twice; changing one makes another.
     *
     * @param  Model&Authenticatable  $viewer
     * @param  array<mixed>  $tokens  as in sources()
     * @param  array<string, array{type: string, id: mixed, name: string}>  $targets  chosen among what the viewer was offered
     * @param  mixed  $comment  a text to send along, as the browser sent it
     * @param  string  $name  names this forward; empty when a repeat cannot be told
     * @return array{delivered: array<string, true>, copies: list<mixed>, failure: string|null} the targets that have the
     *                                                                                          messages, the keys of those in the chat they came from, and why files could not be sent on
     */
    public function handle(
        Panel $panel,
        Model $viewer,
        Conversation $conversation,
        array $tokens,
        array $targets,
        mixed $comment,
        bool $hideName,
        bool $hideCaptions,
        string $name,
    ): array {
        abort_unless(is_string($comment) && mb_strlen($comment) <= $panel->getMaxMessageLength(), 422);

        $forwarder = app(MessageForwarder::class);
        [$sources, $captions] = $this->sources($panel, $viewer, $conversation, $tokens, $hideCaptions);
        $delivered = [];
        $copies = [];
        // Why the files cannot be sent on, once one chat has found out.
        $failure = null;
        $token = $name === '' ? null
            : hash('sha256', serialize([$name, trim($comment), $hideName, $hideCaptions]));

        foreach ($targets as $key => $target) {
            // Stored by a request whose answer was lost: nothing may refuse it now.
            $done = $token === null ? null : $this->existingChat($viewer, $target);
            if ($done !== null && SendTokens::storedIn($done, $viewer, $token)) {
                $delivered[$key] = true;
                if ($done->is($conversation)) {
                    $copies = $this->latestOwnKeys($done, $viewer, $sources->count() + (trim($comment) === '' ? 0 : 1));
                }

                continue;
            }

            // It is the files that were refused, not the chat: no further chat would get them.
            if ($failure !== null) {
                continue;
            }

            try {
                $chat = $this->conversationFor($panel, $viewer, $target, $sources);
                $messages = $chat ? ($token === null ? $forwarder : $forwarder->once($token))
                    ->send($viewer, $chat, $panel, $sources, $captions, $hideName, $comment) : null;
                if ($messages !== null) {
                    $delivered[$key] = true;
                    if ($chat->is($conversation)) {
                        $copies = array_map(fn (Message $message) => $message->getKey(), $messages);
                    }
                }
            } catch (HttpException $refusal) {
                throw_unless(in_array($refusal->getStatusCode(), [403, 404], true), $refusal);
            } catch (ValidationException $refusal) {
                throw_unless(isset($refusal->errors()['forward']), $refusal);
                $failure = $refusal->errors()['forward'][0];
            }
        }

        return ['delivered' => $delivered, 'copies' => $copies, 'failure' => $failure];
    }

    /**
     * @param  Model&Authenticatable  $viewer
     * @param  array{type: string, id: mixed, name: string}  $target
     * @param  EloquentCollection<int, Message>  $sources
     */
    private function conversationFor(Panel $panel, Model $viewer, array $target, EloquentCollection $sources): ?Conversation
    {
        if ($target['type'] === 'self') {
            return Access::selfMessaging() ? $viewer->createConversationWith($viewer) : null;
        }

        if ($target['type'] === 'chat') {
            return Wirechat::conversationModelClass()::query()->find($target['id']);
        }

        $person = $this->person($target);

        // Refused before a chat is created for nothing.
        if (! $person || ! $viewer->canSendMessageTo($person) || ! app(MessageForwarder::class)->accepts($viewer, $person, $panel, $sources)) {
            return null;
        }

        // A chat opened for a person the copies may not go to is taken back again.
        return WriteTransaction::run(Wirechat::conversationModel(), function () use ($panel, $viewer, $person, $sources): ?Conversation {
            $conversation = app(OpenPrivateChat::class)->handle($viewer, $person, $panel);

            abort_unless($conversation === null || app(MessageForwarder::class)->allows($viewer, $conversation, $panel, $sources), 403);

            return $conversation;
        });
    }

    /** @param  array{type: string, id: mixed, name: string}  $target */
    private function person(array $target): ?Model
    {
        $class = Model::getActualClassNameForMorph($target['type']);

        return $class::query()->find($target['id']);
    }

    /**
     * The chat a target means, without creating one.
     *
     * @param  array{type: string, id: mixed, name: string}  $target
     */
    private function existingChat(Model $viewer, array $target): ?Conversation
    {
        if ($target['type'] === 'chat') {
            return Wirechat::conversationModelClass()::query()->find($target['id']);
        }

        $person = $target['type'] === 'self' ? $viewer : $this->person($target);
        if ($person === null) {
            return null;
        }

        return $person->is($viewer)
            ? ConversationPair::existingSelf($viewer->getMorphClass(), (string) $viewer->getKey())
            : ConversationPair::existingPrivate($viewer->getMorphClass(), (string) $viewer->getKey(), $person->getMorphClass(), (string) $person->getKey());
    }

    /** @return list<mixed> the keys of the viewer's newest messages in the chat, oldest first */
    private function latestOwnKeys(Conversation $conversation, Model $viewer, int $count): array
    {
        $participant = $conversation->participant($viewer);

        return $participant === null ? [] : $conversation->messages()->where('participant_id', $participant->getKey())
            ->latest('id')->limit($count)->pluck('id')->reverse()->values()->all();
    }
}
