<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Exceptions\AlreadySent;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\SendRetry;
use Wirechat\Wirechat\Support\SendTokens;

/** Voice and video messages, sent apart from the draft. */
trait SendsRecordings
{
    /**
     * Send the uploaded recording as a voice message. The typed draft and the
     * selected files stay as they are. The token identifies the recording, so
     * that a repeated request cannot send it twice.
     */
    public function sendVoiceMessage(mixed $duration = null, mixed $token = null): bool
    {
        return $this->sendRecording('voice', $duration, $token);
    }

    public function sendVideoMessage(mixed $duration = null, mixed $token = null): bool
    {
        return $this->sendRecording('video_message', $duration, $token);
    }

    private function sendRecording(string $kind, mixed $duration, mixed $token): bool
    {
        $stored = SendTokens::clean($token);

        // Before anything could refuse it: what is stored already was accepted.
        if ($stored !== null && $this->authParticipant && $this->canStillRead() && SendTokens::has($this->authParticipant, $stored)) {
            return $this->showStoredRecording();
        }

        $this->authorizeSend();

        $panel = $this->panel();
        abort_unless($kind === 'voice' ? $panel->hasVoiceMessages() : $panel->hasVideoMessages(), 403);

        if ($this->conversation->isPrivate() && $this->receiver instanceof Model && $this->auth instanceof Model
            && ! app(Privacy::class)->allows($this->receiver, $this->auth, PrivacySetting::VOICE_MESSAGES)) {
            return $this->rejectRecording(__('wirechat::privacy.voice_refused'));
        }
        abort_unless($stored !== null, 422);

        $maxDuration = $kind === 'voice' ? $panel->getVoiceMessageMaxDuration() : $panel->getVideoMessageMaxDuration();
        // Reported by the browser, so only used for display and kept within the limit.
        $seconds = is_numeric($duration) && $duration > 0 ? (int) min($maxDuration, max(1, round((float) $duration))) : null;

        $key = 'wirechat:send-retry:'.hash('sha256', serialize([
            'recording', $kind, $stored, $this->conversation->getKey(), $this->authParticipant->getKey(),
        ]));

        return (bool) app(SendRetry::class)->protect(
            $key,
            fn (?\Closure $remember = null) => $this->sendNewRecording($kind, $seconds, $stored, $remember),
            fn (): bool => $this->showStoredRecording(),
        );
    }

    private function showStoredRecording(): bool
    {
        $this->reloadLoadedWindow();
        $this->finishRecording();

        return true;
    }

    private function sendNewRecording(string $kind, ?int $duration, string $token, ?\Closure $rememberSend): bool
    {
        $this->rateLimit();
        $this->resetErrorBag('recording');

        $upload = $this->recording;
        $label = __($kind === 'voice' ? 'wirechat::chat.recording.voice_message' : 'wirechat::chat.recording.video_message');

        if (! $upload instanceof TemporaryUploadedFile || ! $upload->exists()) {
            return $this->rejectRecording(__('wirechat::chat.labels.upload_failed'));
        }

        $max = $kind === 'voice' ? $this->panel()->getVoiceMessageMaxUploadSize() : $this->panel()->getVideoMessageMaxUploadSize();

        if ($upload->getSize() > $max * 1024) {
            return $this->rejectRecording(__('wirechat::validation.max.file', ['attribute' => $label, 'max' => $max]));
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
            return $this->rejectRecording(__('wirechat::validation.mimes', [
                'attribute' => $label,
                'values' => implode(', ', array_unique(array_column($types, 1))),
            ]));
        }

        $request = $this->conversation->pendingRequestLimiting($this->auth, $this->panel());

        if ($request && ! $this->reservePendingSlots($request, 1)) {
            return false;
        }

        try {
            $this->persistSend([$upload], $rememberSend, [
                'kind' => $kind,
                'duration' => $duration,
                'mime' => $type[0],
                'extension' => $type[1],
                'name' => ($kind === 'voice' ? 'voice-message.' : 'video-message.').$type[1],
            ], claim: ['token' => $token]);
        } catch (AlreadySent) {
            $request?->releasePendingMessages(1);

            return $this->showStoredRecording();
        } catch (\Throwable $failure) {
            $this->handleSendFailure($failure, $request, 1);

            return false;
        }

        $this->finishRecording();

        return true;
    }

    private function rejectRecording(string $message): bool
    {
        $this->addError('recording', $message);
        $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $message);

        return false;
    }

    private function finishRecording(): void
    {
        $this->refreshConversationList(rowsOnly: true);
        $this->reset('recording');
        $this->resetErrorBag('recording');
        $this->dispatch('scroll-bottom');
        $this->removeReply();
    }
}
