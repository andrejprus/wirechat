<?php

namespace Wirechat\Wirechat\Actions\Messages;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Exceptions\MessageWriteCancelled;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\SendRetry;
use Wirechat\Wirechat\Support\SendTokens;

/**
 * Sends a voice or video message, apart from the draft. The token names the
 * recording, so that a repeated request cannot send it twice.
 * Posting::authorizeSend() comes before handle(), and before that the caller's
 * checks that the viewer may view the chat and that no PIN closes it.
 */
class SendRecording
{
    /**
     * Whether the recording of this token is stored already: it was accepted,
     * whatever would refuse it now.
     *
     * @param  Closure(): bool  $mayRead  whether the viewer may still read the chat
     */
    public function isStored(?Model $participant, mixed $token, Closure $mayRead): bool
    {
        $token = SendTokens::clean($token);

        return $token !== null && $participant && $mayRead() && SendTokens::has($participant, $token);
    }

    /**
     * @param  Model|Authenticatable  $account  the sender
     * @param  mixed  $receiver  the other person of a private chat
     * @param  Model  $participant  the sender's, as authorizeSend() read it
     * @param  'voice'|'video_message'  $kind
     * @param  mixed  $duration  seconds, as the browser says
     * @param  mixed  $upload  the recording as it was uploaded
     * @param  Composition  $composition  of which the recording takes the reply and its quote
     * @param  Closure(): void  $limit  counts one message against the account's minute
     * @param  Closure(Message): void  $announce  tells the others of a new message
     * @param  Closure(list<Message>): void  $stored  shows the message to its sender
     */
    public function handle(
        Panel $panel,
        Model|Authenticatable $account,
        Conversation $conversation,
        mixed $receiver,
        Model $participant,
        string $kind,
        mixed $duration,
        mixed $token,
        mixed $upload,
        Composition $composition,
        Closure $limit,
        Closure $announce,
        Closure $stored,
    ): Written {
        abort_unless($kind === 'voice' ? $panel->hasVoiceMessages() : $panel->hasVideoMessages(), 403);

        if ($conversation->isPrivate() && $receiver instanceof Model && $account instanceof Model
            && ! app(Privacy::class)->allows($receiver, $account, PrivacySetting::VOICE_MESSAGES)) {
            return $this->rejected(__('wirechat::privacy.voice_refused'));
        }

        $token = SendTokens::clean($token);
        abort_unless($token !== null, 422);

        $maxDuration = $kind === 'voice' ? $panel->getVoiceMessageMaxDuration() : $panel->getVideoMessageMaxDuration();
        // Reported by the browser, so only used for display and kept within the limit.
        $seconds = is_numeric($duration) && $duration > 0 ? (int) min($maxDuration, max(1, round((float) $duration))) : null;

        $key = 'wirechat:send-retry:'.hash('sha256', serialize([
            'recording', $kind, $token, $conversation->getKey(), $participant->getKey(),
        ]));

        return app(SendRetry::class)->protect(
            $key,
            fn (?Closure $remember = null): Written => $this->send(
                $panel, $account, $conversation, $participant, $kind, $seconds, $token, $upload, $composition, $limit, $announce, $stored, $remember,
            ),
            static fn (): Written => Written::repeated(),
        );
    }

    private function send(
        Panel $panel,
        Model|Authenticatable $account,
        Conversation $conversation,
        Model $participant,
        string $kind,
        ?int $duration,
        string $token,
        mixed $upload,
        Composition $composition,
        Closure $limit,
        Closure $announce,
        Closure $stored,
        ?Closure $remember,
    ): Written {
        $limit();

        $label = __($kind === 'voice' ? 'wirechat::chat.recording.voice_message' : 'wirechat::chat.recording.video_message');

        if (! $upload instanceof TemporaryUploadedFile || ! $upload->exists()) {
            return $this->rejected(__('wirechat::chat.labels.upload_failed'));
        }

        $max = $kind === 'voice' ? $panel->getVoiceMessageMaxUploadSize() : $panel->getVideoMessageMaxUploadSize();

        if ($upload->getSize() > $max * 1024) {
            return $this->rejected(__('wirechat::validation.max.file', ['attribute' => $label, 'max' => $max]));
        }

        // Judged by the file's contents. Browsers record audio into WebM and MP4
        // containers, which are detected as video.
        $types = $kind === 'voice' ? [
            'audio/webm' => ['audio/webm', 'webm'], 'video/webm' => ['audio/webm', 'webm'],
            'audio/mp4' => ['audio/mp4', 'm4a'], 'video/mp4' => ['audio/mp4', 'm4a'],
            'audio/x-m4a' => ['audio/mp4', 'm4a'], 'audio/m4a' => ['audio/mp4', 'm4a'],
            'audio/ogg' => ['audio/ogg', 'ogg'], 'application/ogg' => ['audio/ogg', 'ogg'],
            'audio/mpeg' => ['audio/mpeg', 'mp3'],
        ] : [
            'video/webm' => ['video/webm', 'webm'], 'video/x-matroska' => ['video/webm', 'webm'],
            'video/mp4' => ['video/mp4', 'mp4'], 'video/x-m4v' => ['video/mp4', 'mp4'],
            'video/quicktime' => ['video/quicktime', 'mov'], 'video/3gpp' => ['video/3gpp', '3gp'],
        ];

        if (($type = $types[$upload->getMimeType()] ?? null) === null) {
            return $this->rejected(__('wirechat::validation.mimes', [
                'attribute' => $label,
                'values' => implode(', ', array_unique(array_column($types, 1))),
            ]));
        }

        $request = $conversation->pendingRequestLimiting($account, $panel);

        if ($request && ($refusal = app(Posting::class)->reservePending($panel, $conversation, $request, 1)) !== null) {
            return Written::full($refusal);
        }

        try {
            app(StoreSend::class)->handle(
                $panel, $account, $conversation, $participant, $composition, [$upload],
                texts: [],
                claim: ['token' => $token],
                recorded: [
                    'kind' => $kind,
                    'duration' => $duration,
                    'mime' => $type[0],
                    'extension' => $type[1],
                    'name' => ($kind === 'voice' ? 'voice-message.' : 'video-message.').$type[1],
                ],
                remember: $remember,
                announce: $announce,
                stored: $stored,
            );
        } catch (AlreadySent) {
            $request?->releasePendingMessages(1);

            return Written::repeated();
        } catch (MessageWriteCancelled) {
            $request?->releasePendingMessages(1);

            return Written::incomplete();
        } catch (\Throwable $failure) {
            $request?->releasePendingMessages(1);

            throw $failure;
        }

        return Written::done();
    }

    private function rejected(string $message): Written
    {
        return Written::invalid(ValidationException::withMessages(['recording' => $message]));
    }
}
